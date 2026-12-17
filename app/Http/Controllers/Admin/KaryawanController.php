<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Karyawans;
use App\Models\OfficeSetting;
use App\Models\Department;
use App\Models\EmployeeCareer;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use App\Exports\KaryawanExport;
use App\Exports\KaryawanTemplateExport;
use App\Exports\BajuExport;
use App\Exports\BpjsExport;
use App\Exports\McuExport;
use App\Imports\KaryawanImport;
use App\Imports\KaryawanDataKosongImport;
use App\Imports\BajuImport;
use App\Imports\BpjsImport;
use App\Imports\McuImport;
use App\Exports\KaryawanDataKosongExport;
use App\Models\Attendance;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Carbon;

use App\Services\AnnualLeaveService;
use App\Services\IndonesianGeographicHelper;

class KaryawanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function dashboard()
    {
        return view('admin.karyawan.index');
    }

    public function updateSalaryBase(Request $request)
    {
        abort_unless(Auth::user()?->role === 'manager', 403);

        $validated = $request->validate([
            'salary_base' => ['required', 'numeric', 'min:0'],
        ]);

        $updated = Karyawans::query()->update(['salary_base' => $validated['salary_base']]);

        return redirect()->route('admin.karyawan.index')->with(
            'success',
            "Salary base {$updated} karyawan (semua jabatan) berhasil diperbarui."
        );
    }

    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $search = $request->get('search', '');
        $departmentId = $request->get('department_id');
        $subDepartmentId = $request->get('sub_department_id');
        $positionId = $request->get('position_id');
        $status = $request->get('status');
        $workScheduleId = $request->get('work_schedule_id');
        $profilePhoto = $request->get('profile_photo');
        $baju = $request->get('baju');

        $karyawans = Karyawans::with(['department', 'subDepartment', 'position', 'workSchedule'])
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('employee_code', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($departmentId, function ($query, $departmentId) {
                return $query->where('department_id', $departmentId);
            })
            ->when($subDepartmentId, function ($query, $subDepartmentId) {
                return $query->where('sub_department_id', $subDepartmentId);
            })
            ->when($positionId, function ($query, $positionId) {
                return $query->where('position_id', $positionId);
            })
            ->when($status, function ($query, $status) {
                return $query->where('status', $status);
            })
            ->when($workScheduleId, function ($query, $workScheduleId) {
                return $query->where('work_schedule_id', $workScheduleId);
            })
            ->when($profilePhoto === 'missing', function ($query) {
                return $query->where(function ($photoQuery) {
                    $photoQuery->whereNull('profile_photo')->orWhere('profile_photo', '');
                });
            })
            ->when($baju === 'ya', function ($query) {
                return $query->where('baju_dapat', true);
            })
            ->when($baju === 'tidak', function ($query) {
                return $query->where('baju_dapat', false);
            })
            ->orderBy('employee_code', 'asc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $karyawans
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_code' => 'required|string|max:20|unique:employees,employee_code',
            'nik' => 'nullable|string|max:20',
            'name' => 'required|string|max:100',
            'gender' => 'required|in:L,P',
            'birth_place' => 'required|string|max:50',
            'birth_date' => 'required|date',
            'marital_status' => 'required|in:Belum Menikah,Menikah,Duda,Janda',
            'tanggungan_anak' => 'nullable|integer|min:0',
            'agama' => 'nullable|string|max:50',
            'bangsa' => 'nullable|string|max:50',
            'status_kependudukan' => 'nullable|string|max:20',
            'nama_ibu_kandung' => 'nullable|string|max:100',
            'ktp' => 'nullable|string|max:20',
            'kartu_keluarga' => 'nullable|string|max:20',
            'department_id' => 'required|exists:departments,id',
            'sub_department_id' => 'nullable|exists:sub_departments,id',
            'position_id' => 'required|exists:positions,id',
            'lulusan_sekolah' => 'nullable|string|max:100',
            'join_date' => 'required|date',
            'employment_status' => 'required|in:Tetap,Kontrak,Probation,Mangkir,Gagal Probation',
            'serikat' => 'required|in:Serikat GARTEKS,Non Serikat',
            'work_schedule_id' => 'required|exists:work_schedules,id',
            'tanggal_resign' => 'nullable|date',
            'tanggal_phk' => 'nullable|date',
            'tanggal_mangkir' => 'nullable|date',
            'tanggal_gagal_probation' => 'nullable|date',
            'tanggal_pending' => 'nullable|date',
            'termination_recommendation' => 'nullable|in:can_rehire,considered,not_recommended,blacklist',
            'bank' => 'nullable|string|max:50',
            'nomor_rekening' => 'nullable|string|max:50',
            'salary_base' => 'nullable|numeric|min:0',
            'allowance_position' => 'nullable|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',

            'tax_npwp' => 'nullable|string|max:20',
            'bpjs_kesehatan' => 'nullable|string|max:20',
            'bpjs_ketenagakerjaan' => 'nullable|string|max:20',
            'bpjs_faskes' => 'nullable|string|max:100',
            'address' => 'required|string',
            'city' => 'required|string|max:50',
            'province' => 'required|string|max:50',
            'kabupaten' => 'nullable|string|max:100',
            'kecamatan' => 'nullable|string|max:100',
            'desa' => 'nullable|string|max:100',
            'postal_code' => 'required|string|max:10',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:100|unique:employees,email|unique:users,email',
            'emergency_contact_name' => 'required|string|max:100',
            'emergency_contact_phone' => 'required|string|max:20',
            'status' => 'required|in:active,inactive,resign,mangkir,gagal_probation,pending,phk',
        ], [
            'employee_code.required' => 'Kode karyawan wajib diisi',
            'employee_code.unique' => 'Kode karyawan sudah ada',
            'name.required' => 'Nama karyawan wajib diisi',
            'gender.required' => 'Jenis kelamin wajib dipilih',
            'birth_place.required' => 'Tempat lahir wajib diisi',
            'birth_date.required' => 'Tanggal lahir wajib diisi',
            'marital_status.required' => 'Status perkawinan wajib dipilih',
            'department_id.required' => 'Departemen wajib dipilih',
            'position_id.required' => 'Posisi wajib dipilih',
            'join_date.required' => 'Tanggal bergabung wajib diisi',
            'employment_status.required' => 'Status kerja wajib dipilih',
            'serikat.required' => 'Status serikat wajib dipilih',
            'work_schedule_id.required' => 'Jadwal kerja wajib dipilih',
            'work_schedule_id.exists' => 'Jadwal kerja tidak valid',
            'email.required' => 'Email wajib diisi',
            'email.unique' => 'Email sudah terdaftar',
            'phone.required' => 'Nomor HP wajib diisi',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Create user account
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make('password123'), // Default password
            ]);

            // Create employee
            $data = $request->all();
            $data['user_id'] = $user->id;

            // Data baju hanya diubah dari halaman Data Baju, MCU dari halaman Data MCU.
            unset($data['baju_dapat'], $data['baju_ukuran'], $data['baju_qty'], $data['mcu']);

            // Normalize geographic fields to UPPERCASE
            $data = $this->normalizeGeographicData($data);

            $karyawan = Karyawans::create($data);

            DB::commit();

            // Send WhatsApp welcome notification
            try {
                $waService = app(\App\Services\WhatsAppService::class);
                $waService->sendWelcomeNotification($karyawan, 'password123');
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Failed to send welcome WA: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Karyawan berhasil ditambahkan',
                'data' => $karyawan->load(['department', 'position', 'workSchedule'])
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan karyawan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get single karyawan
     */
    public function show($id)
    {
        $isHr = in_array(optional(Auth::user())->role, ['manager', 'admin', 'superadmin'], true);

        $relations = ['department', 'subDepartment', 'position', 'supervisor', 'workSchedule', 'warningLetters'];
        if ($isHr) {
            $relations[] = 'careerHistories.previousPosition';
            $relations[] = 'careerHistories.newPosition';
        }

        $karyawan = Karyawans::with($relations)->find($id);

        if (!$karyawan) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan'
            ], 404);
        }

        // Convert to array (dates are already Y-m-d strings since model doesn't cast)
        $data = $karyawan->toArray();

        $attendanceSummary = Attendance::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->where('employee_id', $karyawan->id)
            ->whereIn('status', ['hadir', 'alpha', 'sakit', 'izin'])
            ->groupBy('status')
            ->pluck('total', 'status');

        $data['attendance_summary'] = [
            'hadir' => (int) ($attendanceSummary['hadir'] ?? 0),
            'alpha' => (int) ($attendanceSummary['alpha'] ?? 0),
            'sakit' => (int) ($attendanceSummary['sakit'] ?? 0),
            'izin' => (int) ($attendanceSummary['izin'] ?? 0),
        ];

        $annualLeave = app(AnnualLeaveService::class)->summary($karyawan);
        $joinDate = $karyawan->join_date ? Carbon::parse($karyawan->join_date) : null;
        $firstEntitlementDate = $annualLeave['first_entitlement_date']
            ? Carbon::parse($annualLeave['first_entitlement_date'])
            : null;
        $leaveStart = $annualLeave['period_start'] ? Carbon::parse($annualLeave['period_start']) : null;
        $leaveEnd = $annualLeave['period_end'] ? Carbon::parse($annualLeave['period_end']) : null;

        // Hutang cuti = cuti tahunan yang diambil sebelum hak cuti aktif (sebelum 1 tahun masa kerja).
        $annualLeave['debt_dates'] = $joinDate && $firstEntitlementDate && $annualLeave['debt'] > 0
            ? Attendance::query()
                ->where('employee_id', $karyawan->id)
                ->where('status', 'cuti_tahunan')
                ->whereBetween('attendance_date', [$joinDate->toDateString(), $firstEntitlementDate->copy()->subDay()->toDateString()])
                ->orderBy('attendance_date')
                ->pluck('attendance_date')
                ->map(fn ($date) => Carbon::parse($date)->toDateString())
                ->all()
            : [];
        $annualLeave['used_dates'] = $leaveStart && $leaveEnd && $annualLeave['used'] > 0
            ? Attendance::query()
                ->where('employee_id', $karyawan->id)
                ->where('status', 'cuti_tahunan')
                ->whereBetween('attendance_date', [$leaveStart->toDateString(), $leaveEnd->toDateString()])
                ->orderBy('attendance_date')
                ->pluck('attendance_date')
                ->map(fn ($date) => Carbon::parse($date)->toDateString())
                ->all()
            : [];

        $data['annual_leave'] = $annualLeave;

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    /**
     * Update karyawan
     */
    public function update(Request $request, $id)
    {
        $karyawan = Karyawans::find($id);

        if (!$karyawan) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'employee_code' => 'required|string|max:20|unique:employees,employee_code,' . $id,
            'nik' => 'nullable|string|max:20',
            'name' => 'required|string|max:100',
            'gender' => 'required|in:L,P',
            'birth_place' => 'required|string|max:50',
            'birth_date' => 'required|date',
            'marital_status' => 'required|in:Belum Menikah,Menikah,Duda,Janda',
            'tanggungan_anak' => 'nullable|integer|min:0',
            'agama' => 'nullable|string|max:50',
            'bangsa' => 'nullable|string|max:50',
            'status_kependudukan' => 'nullable|string|max:20',
            'nama_ibu_kandung' => 'nullable|string|max:100',
            'ktp' => 'nullable|string|max:20',
            'kartu_keluarga' => 'nullable|string|max:20',
            'department_id' => 'required|exists:departments,id',
            'sub_department_id' => 'nullable|exists:sub_departments,id',
            'position_id' => 'required|exists:positions,id',
            'lulusan_sekolah' => 'nullable|string|max:100',
            'join_date' => 'required|date',
            'employment_status' => 'required|in:Tetap,Kontrak,Probation,Mangkir,Gagal Probation',
            'serikat' => 'required|in:Serikat GARTEKS,Non Serikat',
            'work_schedule_id' => 'required|exists:work_schedules,id',
            'tanggal_resign' => 'nullable|date',
            'tanggal_phk' => 'nullable|date',
            'tanggal_mangkir' => 'nullable|date',
            'tanggal_gagal_probation' => 'nullable|date',
            'salary_base' => 'nullable|numeric|min:0',
            'allowance_position' => 'nullable|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'tanggal_pending' => 'nullable|date',
            'termination_recommendation' => 'nullable|in:can_rehire,considered,not_recommended,blacklist',
            'bank' => 'nullable|string|max:50',
            'nomor_rekening' => 'nullable|string|max:50',
            'tax_npwp' => 'nullable|string|max:20',
            'bpjs_kesehatan' => 'nullable|string|max:20',
            'bpjs_ketenagakerjaan' => 'nullable|string|max:20',
            'bpjs_faskes' => 'nullable|string|max:100',
            'address' => 'required|string',
            'city' => 'required|string|max:50',
            'province' => 'required|string|max:50',
            'postal_code' => 'required|string|max:10',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:100|unique:employees,email,' . $id . '|unique:users,email,' . ($karyawan->user_id ?? 'NULL'),
            'emergency_contact_name' => 'required|string|max:100',
            'emergency_contact_phone' => 'required|string|max:20',
            'status' => 'required|in:active,inactive,resign,mangkir,gagal_probation,pending,phk',
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],

        ], [
            'employee_code.required' => 'Kode karyawan wajib diisi',
            'employee_code.unique' => 'Kode karyawan sudah ada',
            'name.required' => 'Nama karyawan wajib diisi',
            'gender.required' => 'Jenis kelamin wajib dipilih',
            'birth_place.required' => 'Tempat lahir wajib diisi',
            'birth_date.required' => 'Tanggal lahir wajib diisi',
            'marital_status.required' => 'Status perkawinan wajib dipilih',
            'department_id.required' => 'Departemen wajib dipilih',
            'position_id.required' => 'Posisi wajib dipilih',
            'join_date.required' => 'Tanggal bergabung wajib diisi',
            'employment_status.required' => 'Status kerja wajib dipilih',
            'serikat.required' => 'Status serikat wajib dipilih',
            'work_schedule_id.required' => 'Jadwal kerja wajib dipilih',
            'work_schedule_id.exists' => 'Jadwal kerja tidak valid',
            'email.required' => 'Email wajib diisi',
            'email.unique' => 'Email sudah terdaftar',
            'phone.required' => 'Nomor HP wajib diisi',
        ]);


        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $previousPositionId = $karyawan->position_id;
        $nextPositionId = (int) $request->position_id;

        DB::beginTransaction();
        try {
            // Normalize geographic fields to UPPERCASE before update
            $data = $this->normalizeGeographicData($request->all());
            unset(
                $data['profile_photo'],
                $data['baju_dapat'],
                $data['baju_ukuran'],
                $data['baju_qty'],
                $data['mcu'],
                // Data BPJS hanya diubah lewat menu Data BPJS (ada audit + guard fitur).
                $data['bpjs_kesehatan'],
                $data['bpjs_ketenagakerjaan'],
                $data['bpjs_faskes']
            );

            // Jabatan turun ke non-eligible: hapus data baju lama.
            if (!$this->isBajuEligiblePosition(Position::find($request->position_id))) {
                $data['baju_dapat'] = false;
                $data['baju_ukuran'] = null;
                $data['baju_qty'] = null;
            }

            if ($request->hasFile('profile_photo')) {
                $file = $request->file('profile_photo');
                $photoPath = 'profile_photos/profile_' . $karyawan->id . '_' . uniqid() . '.webp';
                $image = (new ImageManager(new Driver()))->read($file)->scale(width: 500, height: 500);

                if (!Storage::disk('r2')->put($photoPath, (string) $image->toWebp(quality: 85))) {
                    throw new \RuntimeException('Gagal menyimpan foto profil ke R2.');
                }

                $oldPhoto = $karyawan->profile_photo;
                $data['profile_photo'] = $photoPath;
            }

            $karyawan->update($data);

            if (!empty($oldPhoto) && !filter_var($oldPhoto, FILTER_VALIDATE_URL) && Storage::disk('r2')->exists($oldPhoto)) {
                Storage::disk('r2')->delete($oldPhoto);
            }

            // Update user if email changed
            if ($karyawan->user && $karyawan->user->email !== $request->email) {
                $karyawan->user->update([
                    'name' => $request->name,
                    'email' => $request->email,
                ]);
            }

            if ((int) $previousPositionId !== $nextPositionId) {
                $oldPosition = Position::find($previousPositionId);
                $newPosition = Position::find($nextPositionId);

                EmployeeCareer::create([
                    'employee_id' => $karyawan->id,
                    'previous_position_id' => $previousPositionId,
                    'new_position_id' => $nextPositionId,
                    'effective_date' => now()->toDateString(),
                    'movement_type' => $this->resolveMovementType($oldPosition, $newPosition),
                    'notes' => 'Perubahan posisi otomatis dari edit data karyawan.',
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Karyawan berhasil diperbarui',
                'data' => $karyawan->load(['department', 'position', 'workSchedule'])
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui karyawan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update one career history record (HR only)
     */
    public function updateCareerHistory(Request $request, $id, $careerId)
    {
        if (!in_array(optional(Auth::user())->role, ['manager', 'admin', 'superadmin'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya admin/manager yang dapat mengubah riwayat karir.'
            ], 403);
        }

        $karyawan = Karyawans::find($id);
        if (!$karyawan) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan'
            ], 404);
        }

        $career = EmployeeCareer::where('employee_id', $id)->find($careerId);
        if (!$career) {
            return response()->json([
                'success' => false,
                'message' => 'Riwayat karir tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'effective_date' => 'required|date',
            'movement_type' => 'required|in:promosi,mutasi,demosi',
            'previous_position_id' => 'nullable|exists:positions,id',
            'new_position_id' => 'nullable|exists:positions,id',
            'notes' => 'nullable|string|max:1000',
        ], [
            'effective_date.required' => 'Tanggal efektif wajib diisi',
            'movement_type.required' => 'Jenis perpindahan wajib dipilih',
            'movement_type.in' => 'Jenis perpindahan tidak valid',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $oldPosition = $request->previous_position_id ? Position::find($request->previous_position_id) : null;
        $newPosition = $request->new_position_id ? Position::find($request->new_position_id) : null;
        $resolvedMovementType = $this->resolveMovementType($oldPosition, $newPosition);

        $career->update([
            'effective_date' => $request->effective_date,
            'movement_type' => $resolvedMovementType,
            'previous_position_id' => $request->previous_position_id,
            'new_position_id' => $request->new_position_id,
            'notes' => $request->notes,
            'updated_by' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Riwayat karir berhasil diperbarui',
            'data' => $career->load(['previousPosition', 'newPosition'])->toArray()
        ]);
    }

    /**
     * Delete one career history record (admin/manager only)
     */
    public function destroyCareerHistory($id, $careerId)
    {
        if (!in_array(optional(Auth::user())->role, ['manager', 'admin', 'superadmin'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya admin/manager yang dapat menghapus riwayat karir.'
            ], 403);
        }

        $karyawan = Karyawans::find($id);
        if (!$karyawan) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan'
            ], 404);
        }

        $career = EmployeeCareer::where('employee_id', $id)->find($careerId);
        if (!$career) {
            return response()->json([
                'success' => false,
                'message' => 'Riwayat karir tidak ditemukan'
            ], 404);
        }

        $career->delete();

        return response()->json([
            'success' => true,
            'message' => 'Riwayat karir berhasil dihapus'
        ]);
    }

    public function downloadProfilePhoto($id)
    {
        $karyawan = Karyawans::findOrFail($id);
        $path = $karyawan->profile_photo;

        abort_unless($path, 404, 'Foto profil tidak ditemukan.');

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            abort(404, 'Foto profil tidak tersedia di penyimpanan R2.');
        }

        $disk = Storage::disk('r2');
        abort_unless($disk->exists($path), 404, 'File foto profil tidak ditemukan.');

        return $disk->download($path, 'foto-profil-' . $karyawan->employee_code . '.' . pathinfo($path, PATHINFO_EXTENSION));
    }

    public function updateProfilePhoto(Request $request, $id)
    {
        $request->validate([
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $karyawan = Karyawans::findOrFail($id);
        $file = $request->file('profile_photo');

        $path = 'profile_photos/profile_' . $karyawan->id . '_' . uniqid() . '.webp';
        $image = (new ImageManager(new Driver()))->read($file)->scale(width: 500, height: 500);

        if (!Storage::disk('r2')->put($path, (string) $image->toWebp(quality: 85))) {
            return response()->json(['success' => false, 'message' => 'Gagal menyimpan foto profil ke R2.'], 500);
        }

        $oldPhoto = $karyawan->profile_photo;
        $karyawan->update(['profile_photo' => $path]);

        if ($oldPhoto && !filter_var($oldPhoto, FILTER_VALIDATE_URL) && Storage::disk('r2')->exists($oldPhoto)) {
            Storage::disk('r2')->delete($oldPhoto);
        }

        return response()->json([
            'success' => true,
            'message' => 'Foto profil karyawan berhasil diperbarui.',
            'photo_url' => Storage::disk('r2')->url($path),
        ]);
    }

    /**
     * Delete karyawan
     */
    public function destroy($id)
    {
        $karyawan = Karyawans::find($id);

        if (!$karyawan) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan'
            ], 404);
        }

        DB::beginTransaction();
        try {
            // Delete user account
            if ($karyawan->user) {
                $karyawan->user->delete();
            }

            $karyawan->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Karyawan berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus karyawan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get master data for dropdowns
     */
    public function getMasterData()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'departments' => Department::orderBy('name')->get(),
                'positions' => Position::where('status', 'active')->orderBy('name')->orderByRaw('ISNULL(level) ASC')->orderBy('level')->get()->map(function ($p) {
                    return [
                        'id' => $p->id,
                        'code' => $p->code,
                        'name' => $p->name,
                        'level' => $p->level,
                        'display_name' => $p->display_name,
                    ];
                }),
                'work_schedules' => WorkSchedule::where('is_active', true)->orderBy('name')->get(),
                // Return all sub departments (filtering will be done on frontend)
                'sub_departments' => \App\Models\SubDepartment::with('department')->orderBy('name')->get(),
                'supervisors' => Karyawans::where('status', 'active')
                    ->orderBy('name')
                    ->get(['id', 'name', 'employee_code'])
            ]
        ]);
    }

    /**
     * Export karyawan to Excel
     */
    public function export(Request $request)
    {
        $search = $request->get('search');
        $departmentId = $request->get('department_id');
        $subDepartmentId = $request->get('sub_department_id');
        $positionId = $request->get('position_id');
        $status = $request->get('status');
        $workScheduleId = $request->get('work_schedule_id');
        $baju = $request->get('baju');

        $filters = [
            'search' => $search,
            'department_id' => $departmentId,
            'sub_department_id' => $subDepartmentId,
            'position_id' => $positionId,
            'status' => $status,
            'work_schedule_id' => $workScheduleId,
            'baju' => $baju,
        ];

        $filename = 'Data_Karyawan';
        if ($search || $departmentId || $subDepartmentId || $positionId || $status || $workScheduleId || $baju) {
            $filename .= '_Filtered';
        }
        $filename .= '_' . date('Y-m-d_His') . '.xlsx';

        return Excel::download(new KaryawanExport($filters), $filename);
    }

    /**
     * Import karyawan from Excel
     */
    public function import(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls|max:2048'
        ], [
            'file.required' => 'File Excel harus dipilih',
            'file.mimes' => 'File harus berformat Excel (.xlsx atau .xls)',
            'file.max' => 'Ukuran file maksimal 2MB'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        try {
            $import = new KaryawanImport();
            Excel::import($import, $request->file('file'));

            $failures = $import->failures();
            $errors = $import->errors();

            if (count($failures) > 0 || count($errors) > 0) {
                $errorMessages = [];

                foreach ($failures as $failure) {
                    $errorMessages[] = "Baris {$failure->row()}: " . implode(', ', $failure->errors());
                }

                foreach ($errors as $error) {
                    $errorMessages[] = $error->getMessage();
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Import selesai dengan error',
                    'errors' => $errorMessages
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data karyawan berhasil diimport'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat import: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download template Excel
     */
    public function downloadTemplate()
    {
        return Excel::download(new KaryawanTemplateExport, 'Template_Import_Karyawan.xlsx');
    }

    public function exportDataKosong()
    {
        return Excel::download(new KaryawanDataKosongExport, 'Data_Karyawan_Belum_Lengkap.xlsx');
    }

    public function importDataKosong(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:2048',
        ]);

        $import = new KaryawanDataKosongImport();
        Excel::import($import, $validated['file']);

        if ($import->failures()->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Sebagian baris gagal diperbarui. Periksa kode karyawan dan format data.',
                'errors' => $import->failures()->map(fn ($failure) => "Baris {$failure->row()}: " . implode(', ', $failure->errors()))->values(),
            ], 422);
        }

        return response()->json(['success' => true, 'message' => 'Data profil karyawan berhasil diperbarui.']);
    }

    /**
     * Display status karyawan report page (web)
     */
    public function statusReportPage()
    {
        return view('admin.karyawan.status-report');
    }

    /**
     * API: Get employee status data with filters
     */
    public function statusReport(Request $request)
    {
        $perPage    = $request->get('per_page', 25);
        $search     = $request->get('search', '');
        $status     = $request->get('status');
        $departmentId = $request->get('department_id');
        $joinFrom   = $request->get('join_from');
        $joinTo     = $request->get('join_to');

        $query = Karyawans::with(['department', 'subDepartment', 'position'])
            ->when($search, fn($q) => $q->where(function ($q2) use ($search) {
                $q2->where('name', 'like', "%{$search}%")
                   ->orWhere('employee_code', 'like', "%{$search}%")
                   ->orWhere('nik', 'like', "%{$search}%");
            }))
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($departmentId, fn($q) => $q->where('department_id', $departmentId))
            ->when($joinFrom, fn($q) => $q->whereDate('join_date', '>=', $joinFrom))
            ->when($joinTo, fn($q) => $q->whereDate('join_date', '<=', $joinTo));

        // Summary counts: 1 query groupBy (bukan 7 clone count terpisah)
        $statusCounts = (clone $summaryQuery)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $summary = [
            'total'           => $statusCounts->sum(),
            'active'          => (int) $statusCounts->get('active', 0),
            'inactive'        => (int) $statusCounts->get('inactive', 0),
            'resign'          => (int) $statusCounts->get('resign', 0),
            'mangkir'         => (int) $statusCounts->get('mangkir', 0),
            'gagal_probation' => (int) $statusCounts->get('gagal_probation', 0),
            'pending'         => (int) $statusCounts->get('pending', 0),
            'phk'             => (int) $statusCounts->get('phk', 0),
        ];

        if ($perPage === 'all') {
            $data = $query->orderBy('employee_code')->get();
            return response()->json([
                'success' => true,
                'summary' => $summary,
                'data'    => $data,
                'meta'    => ['total' => $data->count(), 'per_page' => 'all', 'current_page' => 1, 'last_page' => 1],
            ]);
        }

        $paginated = $query->orderBy('employee_code')->paginate((int) $perPage);

        return response()->json([
            'success' => true,
            'summary' => $summary,
            'data'    => $paginated->items(),
            'meta'    => [
                'total'        => $paginated->total(),
                'per_page'     => $paginated->perPage(),
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'from'         => $paginated->firstItem(),
                'to'           => $paginated->lastItem(),
            ],
        ]);
    }

    /**
     * Export status report to Excel
     */
    public function statusReportExport(Request $request)
    {
        $filters = [
            'search'      => $request->get('search'),
            'status'      => $request->get('status'),
            'exclude_active' => $request->boolean('exclude_active'),
            'department_id' => $request->get('department_id'),
            'join_from'   => $request->get('join_from'),
            'join_to'     => $request->get('join_to'),
        ];

        $filename = 'Status_Karyawan_' . date('Y-m-d_His') . '.xlsx';
        return Excel::download(new \App\Exports\StatusKaryawanExport($filters), $filename);
    }

    /**
     * Halaman evaluasi masa percobaan (web).
     */
    public function probationPage()
    {
        if ($this->probationLocked()) {
            return view('admin.karyawan.probation-lock');
        }

        return view('admin.karyawan.masa-percobaan');
    }

    /**
     * Halaman Data BPJS (web): pendataan no. BPJS + faskes karyawan.
     */
    public function bpjsPage()
    {
        return view('admin.karyawan.bpjs');
    }

    /**
     * API: daftar karyawan + status kelengkapan data BPJS.
     */
    public function bpjsList(Request $request)
    {
        $perPage      = $request->get('per_page', 25);
        $search       = trim((string) $request->get('search', ''));
        $departmentId = $request->get('department_id');
        $incomplete   = (bool) $request->get('incomplete', 1);
        $faskes       = trim((string) $request->get('faskes', ''));

        $base = Karyawans::query()
            ->when($search, fn ($q) => $q->where(function ($q2) use ($search) {
                $q2->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            }))
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
            ->where('status', 'active');

        // Distribusi faskes dihitung sebelum filter faskes agar opsi dropdown tidak menyusut.
        $faskesDistribution = (clone $base)
            ->whereNotNull('bpjs_faskes')->where('bpjs_faskes', '<>', '')
            ->selectRaw('bpjs_faskes, count(*) as total')
            ->groupBy('bpjs_faskes')->orderByDesc('total')
            ->get()->map(fn ($r) => ['nama' => $r->bpjs_faskes, 'total' => (int) $r->total])->values();

        if ($faskes !== '') {
            $base->where('bpjs_faskes', $faskes);
        }

        $summary = [
            'total'                 => (clone $base)->count(),
            'belum_lengkap'         => (clone $base)->bpjsIncomplete()->count(),
            'tanpa_kesehatan'       => (clone $base)->where(fn ($q) => $q->whereNull('bpjs_kesehatan')->orWhere('bpjs_kesehatan', ''))->count(),
            'tanpa_ketenagakerjaan' => (clone $base)->where(fn ($q) => $q->whereNull('bpjs_ketenagakerjaan')->orWhere('bpjs_ketenagakerjaan', ''))->count(),
            'tanpa_faskes'          => (clone $base)->where(fn ($q) => $q->whereNull('bpjs_faskes')->orWhere('bpjs_faskes', ''))->count(),
            'faskes_distribution'   => $faskesDistribution,
        ];

        $query = ($incomplete ? (clone $base)->bpjsIncomplete() : clone $base)
            ->with(['department', 'position', 'bpjsUpdater:id,name'])
            ->orderBy('employee_code');

        if ($perPage === 'all') {
            $items = $query->get();
            $payload = [
                'data' => $items->map(fn (Karyawans $e) => $this->bpjsRow($e)),
                'meta' => [
                    'current_page' => 1,
                    'last_page'    => 1,
                    'per_page'     => 'all',
                    'from'         => $items->count() ? 1 : 0,
                    'to'           => $items->count(),
                    'total'        => $items->count(),
                ],
            ];
        } else {
            $paginator = $query->paginate((int) $perPage);
            $payload = [
                'data' => collect($paginator->items())->map(fn (Karyawans $e) => $this->bpjsRow($e)),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page'    => $paginator->lastPage(),
                    'per_page'     => $paginator->perPage(),
                    'from'         => $paginator->firstItem(),
                    'to'           => $paginator->lastItem(),
                    'total'        => $paginator->total(),
                ],
            ];
        }

        return response()->json(['success' => true] + $payload + ['summary' => $summary]);
    }

    /**
     * API: update 3 field BPJS + audit timestamp.
     * Tanggal daftar hanya diisi saat field sebelumnya kosong.
     */
    public function bpjsUpdate(Request $request, $id)
    {
        $karyawan = Karyawans::find($id);

        if (!$karyawan) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'bpjs_kesehatan'       => 'nullable|string|max:20',
            'bpjs_ketenagakerjaan' => 'nullable|string|max:20',
            'bpjs_faskes'          => 'nullable|string|max:100',
        ], [
            'bpjs_kesehatan.max'       => 'Nomor BPJS Kesehatan maksimal 20 karakter',
            'bpjs_ketenagakerjaan.max' => 'Nomor BPJS Ketenagakerjaan maksimal 20 karakter',
            'bpjs_faskes.max'          => 'Nama faskes maksimal 100 karakter',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        $now  = now();
        $data = [];

        foreach (['bpjs_kesehatan', 'bpjs_ketenagakerjaan', 'bpjs_faskes'] as $field) {
            if (!$request->has($field)) {
                continue;
            }
            $value = trim((string) $request->input($field));
            $data[$field] = $value === '' ? null : $value;
        }

        if (!empty($data['bpjs_kesehatan']) && blank($karyawan->bpjs_kesehatan)) {
            $data['bpjs_kesehatan_registered_at'] = $now;
        }
        if (!empty($data['bpjs_ketenagakerjaan']) && blank($karyawan->bpjs_ketenagakerjaan)) {
            $data['bpjs_ketenagakerjaan_registered_at'] = $now;
        }

        $data['bpjs_updated_at'] = $now;
        $data['bpjs_updated_by'] = Auth::id();

        $karyawan->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Data BPJS berhasil diperbarui',
            'data'    => $this->bpjsRow($karyawan->fresh(['department', 'position', 'bpjsUpdater:id,name'])),
        ]);
    }

    /**
     * Baris data BPJS untuk response API / halaman Data BPJS.
     */
    private function bpjsRow(Karyawans $e): array
    {
        return [
            'id'                                 => $e->id,
            'employee_code'                      => $e->employee_code,
            'name'                               => $e->name,
            'nik'                                => $e->nik,
            'department'                         => $e->department->name ?? null,
            'position'                           => $e->position->name ?? null,
            'employment_status'                  => $e->employment_status,
            'bpjs_kesehatan'                     => $e->bpjs_kesehatan,
            'bpjs_ketenagakerjaan'               => $e->bpjs_ketenagakerjaan,
            'bpjs_faskes'                        => $e->bpjs_faskes,
            'bpjs_kesehatan_registered_at'       => optional($e->bpjs_kesehatan_registered_at)->toDateTimeString(),
            'bpjs_ketenagakerjaan_registered_at' => optional($e->bpjs_ketenagakerjaan_registered_at)->toDateTimeString(),
            'bpjs_updated_at'                    => optional($e->bpjs_updated_at)->toDateTimeString(),
            'bpjs_updated_by'                    => $e->bpjsUpdater->name ?? null,
        ];
    }

    /**
     * Query dasar Data BPJS: karyawan aktif + filter halaman.
     */
    private function bpjsBaseQuery(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $departmentId = $request->get('department_id');

        return Karyawans::query()
            ->where('status', 'active')
            ->when($search, fn ($q) => $q->where(function ($q2) use ($search) {
                $q2->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            }))
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId));
    }

    /**
     * Export data BPJS sesuai filter halaman Data BPJS.
     */
    public function bpjsExport(Request $request)
    {
        $incomplete = (bool) $request->get('incomplete', 1);

        $rows = ($incomplete
                ? (clone $this->bpjsBaseQuery($request))->bpjsIncomplete()
                : $this->bpjsBaseQuery($request))
            ->with(['department', 'subDepartment', 'position'])
            ->orderBy('employee_code')
            ->get();

        return Excel::download(
            new BpjsExport($rows),
            'Data_BPJS_' . date('Y-m-d_His') . '.xlsx'
        );
    }

    /**
     * Import data BPJS dari file Excel hasil export.
     * Kolom kosong di Excel tidak mengubah data lama.
     */
    public function bpjsImport(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:2048',
        ], [
            'file.required' => 'File Excel harus dipilih',
            'file.mimes' => 'File harus berformat Excel (.xlsx atau .xls)',
            'file.max' => 'Ukuran file maksimal 2MB',
        ]);

        try {
            $import = new BpjsImport();
            Excel::import($import, $validated['file']);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca file: ' . $e->getMessage(),
            ], 422);
        }

        if ($import->errors !== []) {
            return response()->json([
                'success' => false,
                'message' => "Import selesai: {$import->updated} berhasil, " . count($import->errors) . ' gagal.',
                'updated' => $import->updated,
                'errors' => $import->errors,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Data BPJS berhasil diimport ({$import->updated} karyawan).",
        ]);
    }

    /**
     * Halaman rekap Data Baju.
     */
    public function bajuPage()
    {
        return view('admin.karyawan.baju');
    }

    /**
     * API: rekap Data Baju karyawan aktif dengan posisi eligible.
     */
    public function bajuList(Request $request)
    {
        $perPage = $request->get('per_page', 25);
        $baju = $request->get('baju');

        $base = $this->bajuBaseQuery($request);

        $summary = [
            'total' => (clone $base)->count(),
            'sudah_dapat' => (clone $base)->where('baju_dapat', true)->count(),
            'belum_dapat' => (clone $base)->where('baju_dapat', false)->count(),
        ];

        $sizeTotals = (clone $base)
            ->where('baju_dapat', true)
            ->select('baju_ukuran', DB::raw('COUNT(*) as total_orang'), DB::raw('SUM(baju_qty) as total_qty'))
            ->groupBy('baju_ukuran')
            ->get()
            ->keyBy('baju_ukuran');

        $sizes = [];
        foreach (['S', 'M', 'L', 'XL', 'XXL', 'XXXL'] as $size) {
            $row = $sizeTotals->get($size);
            $sizes[$size] = [
                'orang' => (int) ($row->total_orang ?? 0),
                'qty' => (int) ($row->total_qty ?? 0),
            ];
        }

        $query = $base->with(['department', 'subDepartment', 'position'])
            ->when($baju === 'ya', fn ($q) => $q->where('baju_dapat', true))
            ->when($baju === 'tidak', fn ($q) => $q->where('baju_dapat', false))
            ->orderBy('employee_code');

        if ($perPage === 'all') {
            $rows = $query->get();
            $meta = [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 'all',
                'from' => $rows->isEmpty() ? 0 : 1,
                'to' => $rows->count(),
                'total' => $rows->count(),
            ];
        } else {
            $paginated = $query->paginate((int) $perPage);
            $rows = collect($paginated->items());
            $meta = [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'from' => $paginated->firstItem() ?? 0,
                'to' => $paginated->lastItem() ?? 0,
                'total' => $paginated->total(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $rows->map(fn (Karyawans $e) => $this->bajuRow($e)),
            'meta' => $meta,
            'summary' => $summary + ['sizes' => $sizes],
        ]);
    }

    /**
     * API: update data baju (flag, ukuran, qty) dari halaman Data Baju.
     */
    public function bajuUpdate(Request $request, $id)
    {
        $karyawan = Karyawans::with('position')->find($id);

        if (!$karyawan) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan'
            ], 404);
        }

        if (!$this->isBajuEligiblePosition($karyawan->position)) {
            return response()->json([
                'success' => false,
                'message' => 'Data baju hanya untuk jabatan pengawas ke atas'
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'baju_dapat' => 'required|boolean',
            'baju_ukuran' => 'required_if:baju_dapat,1|nullable|in:S,M,L,XL,XXL,XXXL',
            'baju_qty' => 'required_if:baju_dapat,1|nullable|integer|min:1|max:999',
        ], [
            'baju_dapat.required' => 'Status dapat baju wajib dipilih',
            'baju_ukuran.required_if' => 'Ukuran baju wajib diisi jika memilih Dapat Baju',
            'baju_ukuran.in' => 'Ukuran baju tidak valid',
            'baju_qty.required_if' => 'Qty baju wajib diisi jika memilih Dapat Baju',
            'baju_qty.min' => 'Qty baju minimal 1',
            'baju_qty.max' => 'Qty baju maksimal 999',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $this->normalizeBajuData(
            $request->only(['baju_dapat', 'baju_ukuran', 'baju_qty']),
            $karyawan->position
        );

        $karyawan->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Data baju berhasil diperbarui',
            'data' => $this->bajuRow($karyawan->fresh(['department', 'subDepartment', 'position'])),
        ]);
    }

    /**
     * Export data baju sesuai filter halaman Data Baju.
     */
    public function bajuExport(Request $request)
    {
        $baju = $request->get('baju');
        $rows = $this->bajuBaseQuery($request)
            ->with(['department', 'subDepartment', 'position'])
            ->when($baju === 'ya', fn ($q) => $q->where('baju_dapat', true))
            ->when($baju === 'tidak', fn ($q) => $q->where('baju_dapat', false))
            ->orderBy('employee_code')
            ->get();

        return Excel::download(
            new BajuExport($rows),
            'Data_Baju_' . date('Y-m-d_His') . '.xlsx'
        );
    }

    /**
     * Import data baju dari file Excel hasil export.
     */
    public function bajuImport(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:2048',
        ], [
            'file.required' => 'File Excel harus dipilih',
            'file.mimes' => 'File harus berformat Excel (.xlsx atau .xls)',
            'file.max' => 'Ukuran file maksimal 2MB',
        ]);

        try {
            $import = new BajuImport();
            Excel::import($import, $validated['file']);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca file: ' . $e->getMessage(),
            ], 422);
        }

        if ($import->errors !== []) {
            return response()->json([
                'success' => false,
                'message' => "Import selesai: {$import->updated} berhasil, " . count($import->errors) . ' gagal.',
                'updated' => $import->updated,
                'errors' => $import->errors,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Data baju berhasil diimport ({$import->updated} karyawan).",
        ]);
    }

    /**
     * Karyawan aktif dengan jabatan pengawas ke atas.
     */
    private function bajuEligibleQuery()
    {
        return Karyawans::query()
            ->where('status', 'active')
            ->whereHas('position', function ($q) {
                $q->where('name', 'like', '%PENGAWAS%')
                    ->orWhere('name', 'like', '%SUPERVISOR%')
                    ->orWhere('name', 'like', '%KABAG%')
                    ->orWhere('name', 'like', '%KEPALA BAGIAN%')
                    ->orWhere('name', 'like', '%ASSISTEN MANAGER%')
                    ->orWhere('name', 'like', '%ASISTEN MANAGER%')
                    ->orWhere('name', 'like', '%ASSISTANT MANAGER%')
                    ->orWhere('name', 'like', '%MANAGER%');
            });
    }

    /**
     * Query dasar Data Baju: karyawan aktif, jabatan eligible, dengan filter.
     */
    private function bajuBaseQuery(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $departmentId = $request->get('department_id');

        return $this->bajuEligibleQuery()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('employee_code', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%");
                });
            })
            ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId));
    }

    /**
     * Baris data baju untuk response API.
     */
    private function bajuRow(Karyawans $e): array
    {
        return [
            'id' => $e->id,
            'employee_code' => $e->employee_code,
            'name' => $e->name,
            'department' => $e->department->name ?? null,
            'sub_department' => $e->subDepartment->name ?? null,
            'position' => $e->position->name ?? null,
            'baju_dapat' => (bool) $e->baju_dapat,
            'baju_ukuran' => $e->baju_ukuran,
            'baju_qty' => $e->baju_qty,
        ];
    }

    /**
     * Halaman Data MCU.
     */
    public function mcuPage()
    {
        return view('admin.karyawan.mcu');
    }

    /**
     * API: daftar semua karyawan (semua status) beserta riwayat MCU.
     */
    public function mcuList(Request $request)
    {
        $perPage = $request->get('per_page', 25);

        $query = $this->mcuBaseQuery($request)
            ->with(['department', 'subDepartment', 'position'])
            ->orderBy('employee_code');

        if ($perPage === 'all') {
            $rows = $query->get();
            $meta = [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 'all',
                'from' => $rows->isEmpty() ? 0 : 1,
                'to' => $rows->count(),
                'total' => $rows->count(),
            ];
        } else {
            $paginated = $query->paginate((int) $perPage);
            $rows = collect($paginated->items());
            $meta = [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'from' => $paginated->firstItem() ?? 0,
                'to' => $paginated->lastItem() ?? 0,
                'total' => $paginated->total(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $rows->map(fn (Karyawans $e) => $this->mcuRow($e)),
            'meta' => $meta,
        ]);
    }

    /**
     * API: update riwayat MCU (maks 5 baris) dari halaman Data MCU.
     */
    public function mcuUpdate(Request $request, $id)
    {
        $karyawan = Karyawans::find($id);

        if (!$karyawan) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'mcu' => 'nullable|array|max:5',
            'mcu.*.tanggal' => 'nullable|date',
            'mcu.*.status' => 'nullable|in:fit,fit_with_note,fit_with_note_khusus,temporary_unfit',
            'mcu.*.klinik' => 'nullable|string|max:100',
        ], [
            'mcu.max' => 'Riwayat MCU maksimal 5 baris',
            'mcu.*.tanggal.date' => 'Tanggal MCU tidak valid',
            'mcu.*.status.in' => 'Status MCU tidak valid',
            'mcu.*.klinik.max' => 'Nama klinik maksimal 100 karakter',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $karyawan->update(['mcu' => $this->normalizeMcuRows($request->input('mcu', []))]);

        return response()->json([
            'success' => true,
            'message' => 'Data MCU berhasil diperbarui',
            'data' => $this->mcuRow($karyawan->fresh(['department', 'subDepartment', 'position'])),
        ]);
    }

    /**
     * Baris data MCU untuk response API.
     */
    private function mcuRow(Karyawans $e): array
    {
        return [
            'id' => $e->id,
            'employee_code' => $e->employee_code,
            'name' => $e->name,
            'status' => $e->status,
            'department' => $e->department->name ?? null,
            'sub_department' => $e->subDepartment->name ?? null,
            'position' => $e->position->name ?? null,
            'mcu' => $e->mcu ?? [],
        ];
    }

    /**
     * Query dasar Data MCU: semua status karyawan dengan filter.
     */
    private function mcuBaseQuery(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $departmentId = $request->get('department_id');

        return Karyawans::query()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('employee_code', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%");
                });
            })
            ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId));
    }

    /**
     * Export data MCU sesuai filter halaman Data MCU.
     */
    public function mcuExport(Request $request)
    {
        $rows = $this->mcuBaseQuery($request)
            ->with(['department', 'subDepartment', 'position'])
            ->orderBy('employee_code')
            ->get();

        return Excel::download(
            new McuExport($rows),
            'Data_MCU_' . date('Y-m-d_His') . '.xlsx'
        );
    }

    /**
     * Import data MCU dari file Excel hasil export.
     * Baris kosong di Excel diabaikan (data lama tetap).
     */
    public function mcuImport(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:2048',
        ], [
            'file.required' => 'File Excel harus dipilih',
            'file.mimes' => 'File harus berformat Excel (.xlsx atau .xls)',
            'file.max' => 'Ukuran file maksimal 2MB',
        ]);

        try {
            $import = new McuImport();
            Excel::import($import, $validated['file']);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca file: ' . $e->getMessage(),
            ], 422);
        }

        if ($import->errors !== []) {
            return response()->json([
                'success' => false,
                'message' => "Import selesai: {$import->updated} berhasil, " . count($import->errors) . ' gagal.',
                'updated' => $import->updated,
                'errors' => $import->errors,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Data MCU berhasil diimport ({$import->updated} karyawan).",
        ]);
    }

    /**
     * Cek apakah akses halaman masa percobaan masih terkunci.
     * PIN unlock berlaku 60 menit per session.
     */
    private function probationLocked(): bool
    {
        $at = session('probation_unlocked_at');

        return !$at || \Illuminate\Support\Carbon::parse($at)->lt(now()->subHour());
    }

    /**
     * Buka akses halaman masa percobaan dengan PIN.
     */
    public function probationUnlock(Request $request)
    {
        $request->validate(['pin' => 'required|string|max:20']);

        $pin = OfficeSetting::get()->probation_pin;

        if (!$pin) {
            return back()->withErrors(['pin' => 'PIN belum diatur. Hubungi administrator.']);
        }

        if (!Hash::check($request->pin, $pin)) {
            return back()->withErrors(['pin' => 'PIN salah.']);
        }

        session(['probation_unlocked_at' => now()]);

        return redirect()->route('admin.karyawan.probation');
    }

    /**
     * Kunci kembali akses halaman masa percobaan.
     */
    public function probationLock()
    {
        session()->forget('probation_unlocked_at');

        return redirect()->route('admin.karyawan.probation');
    }

    /**
     * Export daftar masa percobaan ke Excel (ikut filter aktif).
     */
    public function probationExport(Request $request)
    {
        abort_if($this->probationLocked(), 403, 'Akses masa percobaan terkunci. Masukkan PIN terlebih dahulu.');

        $filters = [
            'window'        => in_array($request->get('window'), ['due', 'overdue', 'all', 'history'], true)
                ? $request->get('window')
                : 'due',
            'search'        => $request->get('search'),
            'department_id' => $request->get('department_id'),
        ];

        $suffix = $filters['search'] || $filters['department_id'] ? '_Filtered' : '';
        $filename = 'Masa_Percobaan_' . ucfirst($filters['window']) . $suffix . '_' . date('Y-m-d_His') . '.xlsx';

        return Excel::download(new \App\Exports\ProbationExport($filters), $filename);
    }

    /**
     * API: daftar karyawan berstatus Probation beserta sisa masa percobaan.
     * Akhir probation = join_date + 3 bulan.
     */
    public function probationList(Request $request)
    {
        abort_if($this->probationLocked(), 403, 'Akses masa percobaan terkunci. Masukkan PIN terlebih dahulu.');

        $perPage      = $request->get('per_page', 25);
        $search       = $request->get('search', '');
        $departmentId = $request->get('department_id');
        $window       = in_array($request->get('window'), ['due', 'overdue', 'all', 'history'], true)
            ? $request->get('window')
            : 'due';

        $base = Karyawans::query()
            ->when($search, fn ($q) => $q->where(function ($q2) use ($search) {
                $q2->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            }))
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId));

        // Basis ringkasan (tanpa filter window)
        $probationBase = (clone $base)
            ->where('employment_status', 'Probation')
            ->where('status', 'active')
            ->whereNotNull('join_date');

        // Sumber aturan tunggal untuk daftar: Karyawans::scopeProbation()
        $query = Karyawans::query()->probation($window, $search, $departmentId);

        $items = $query->get()->map(function (Karyawans $e) {
            $end       = $e->join_date ? \Carbon\Carbon::parse($e->join_date)->addMonths(3) : null;
            $remaining = $end ? (int) today()->diffInDays($end, false) : null;

            return [
                'id'                  => $e->id,
                'employee_code'       => $e->employee_code,
                'name'                => $e->name,
                'department'          => $e->department->name ?? null,
                'position'            => $e->position->name ?? null,
                'join_date'           => $e->join_date,
                'end_date'            => $end?->toDateString(),
                'remaining_days'      => $remaining,
                'probation_decision'  => $e->probation_decision,
                'probation_decided_at'=> optional($e->probation_decided_at)->format('Y-m-d'),
                'probation_note'      => $e->probation_note,
                'probation_decided_by'=> $e->probationDecider->name ?? null,
                'employment_status'   => $e->employment_status,
            ];
        });

        $summary = $window === 'history'
            ? [
                'total'    => (clone $base)->whereNotNull('probation_decided_at')->count(),
                'critical' => (clone $base)->where('probation_decision', 'confirmed')->count(),
                'upcoming' => (clone $base)->where('probation_decision', 'auto_promoted')->count(),
                'overdue'  => (clone $base)->where('probation_decision', 'failed')->count(),
            ]
            : [
                'total'    => (clone $probationBase)->count(),
                'critical' => (clone $probationBase)
                    ->whereDate('join_date', '>=', today()->subMonths(3)->toDateString())
                    ->whereDate('join_date', '<=', today()->subMonths(3)->addDays(7)->toDateString())
                    ->count(),
                'upcoming' => (clone $probationBase)
                    ->whereDate('join_date', '>', today()->subMonths(3)->addDays(7)->toDateString())
                    ->whereDate('join_date', '<=', today()->subMonths(3)->addDays(30)->toDateString())
                    ->count(),
                'overdue'  => (clone $probationBase)
                    ->whereDate('join_date', '<', today()->subMonths(3)->toDateString())
                    ->whereDate('join_date', '>=', today()->subMonths(15)->toDateString())
                    ->count(),
            ];

        if ($perPage === 'all') {
            return response()->json([
                'success' => true,
                'summary' => $summary,
                'data'    => $items->values(),
                'meta'    => ['total' => $items->count(), 'per_page' => 'all', 'current_page' => 1, 'last_page' => 1],
            ]);
        }

        $page    = max(1, (int) $request->get('page', 1));
        $perPage = (int) $perPage;
        $slice   = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return response()->json([
            'success' => true,
            'summary' => $summary,
            'data'    => $slice,
            'meta'    => [
                'total'        => $items->count(),
                'per_page'     => $perPage,
                'current_page' => $page,
                'last_page'    => max(1, (int) ceil($items->count() / $perPage)),
                'from'         => $items->isEmpty() ? 0 : ($page - 1) * $perPage + 1,
                'to'           => ($page - 1) * $perPage + $slice->count(),
            ],
        ]);
    }

    /**
     * API: putuskan probation menjadi karyawan tetap.
     */
    public function probationConfirm(Request $request, $id)
    {
        return $this->probationDecide($request, $id, 'confirmed');
    }

    /**
     * API: tandai probation gagal.
     */
    public function probationFail(Request $request, $id)
    {
        return $this->probationDecide($request, $id, 'failed');
    }

    /**
     * Transisi keputusan probation. join_date tidak pernah diubah.
     */
    private function probationDecide(Request $request, $id, string $decision)
    {
        abort_if($this->probationLocked(), 403, 'Akses masa percobaan terkunci. Masukkan PIN terlebih dahulu.');

        $validator = Validator::make($request->all(), [
            'effective_date' => 'nullable|date',
            'note'           => ($decision === 'failed' ? 'required' : 'nullable') . '|string|max:500',
        ], [
            'note.required' => 'Alasan wajib diisi untuk Gagal Probation',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $karyawan = Karyawans::find($id);

        if (!$karyawan) {
            return response()->json(['success' => false, 'message' => 'Karyawan tidak ditemukan'], 404);
        }

        if ($karyawan->employment_status !== 'Probation' || $karyawan->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'Karyawan bukan probation aktif'], 422);
        }

        // Cegah keputusan ditimpa (data setengah jadi / keputusan ganda).
        if ($karyawan->probation_decided_at !== null) {
            return response()->json(['success' => false, 'message' => 'Keputusan probation sudah tercatat'], 422);
        }

        $effective = $request->filled('effective_date') ? $request->effective_date : today()->toDateString();

        $data = [
            'probation_decision'   => $decision,
            'probation_decided_at' => now(),
            'probation_note'       => $request->note,
            'probation_decided_by' => Auth::id(),
        ];

        if ($decision === 'confirmed') {
            $data['employment_status'] = 'Tetap';
        } else {
            $data['employment_status']       = 'Gagal Probation';
            $data['status']                  = 'gagal_probation';
            $data['tanggal_gagal_probation'] = $effective;
        }

        DB::transaction(fn () => $karyawan->update($data));

        return response()->json([
            'success' => true,
            'message' => $decision === 'confirmed'
                ? "{$karyawan->name} diangkat menjadi karyawan tetap"
                : "{$karyawan->name} ditandai gagal probation",
        ]);
    }

    /**
     * Parse address to extract geographic data
     * API endpoint: POST /api/admin/karyawan/parse-address
     */
    public function parseAddress(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'address' => 'required|string|max:500',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $parsed = $this->extractGeographicData(
                address: $request->input('address'),
                city: $request->input('city'),
                province: $request->input('province')
            );

            return response()->json([
                'success' => true,
                'data' => $parsed
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal parse alamat: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Extract geographic data from employee fields
     * Helper method used by parseAddress() and MigrateGeographicData command
     */
    public function extractGeographicData(string $address, ?string $city = null, ?string $province = null): array
    {
        $parsed = IndonesianGeographicHelper::parseFullAddress($address, $city, $province);

        return [
            'kabupaten' => $parsed['kabupaten'] ?? ($city ? strtoupper(trim($city)) : null),
            'kecamatan' => $parsed['kecamatan'],
            'desa' => $parsed['desa'],
        ];
    }

    /**
     * Parse address string to extract kecamatan and desa
     */
    private function parseAddressString(string $address): array
    {
        $parsed = IndonesianGeographicHelper::parseFullAddress($address);
        return [
            'desa' => $parsed['desa'],
            'kecamatan' => $parsed['kecamatan'],
        ];
    }

    /**
     * Buang baris MCU yang kosong, urutan tetap MCU 1..5.
     */
    private function normalizeMcuRows(array $rows): array
    {
        $clean = array_map(fn ($row) => array_filter([
            'tanggal' => $row['tanggal'] ?? null,
            'status' => $row['status'] ?? null,
            'klinik' => $row['klinik'] ?? null,
        ], fn ($value) => $value !== null && $value !== ''), $rows);

        return array_values(array_filter($clean));
    }

    /**
     * Normalize geographic fields to UPPERCASE and standard prefixes
     * Called before saving employee data to ensure consistency
     */
    private function normalizeGeographicData(array $data): array
    {
        $address = $data['address'] ?? '';
        $city = $data['city'] ?? null;
        $province = $data['province'] ?? null;

        $parsed = IndonesianGeographicHelper::parseFullAddress((string) $address, $city, $province);

        if (isset($data['province'])) {
            $data['province'] = IndonesianGeographicHelper::normalizeProvince($data['province'], (string) $address, $city);
        }
        if (isset($data['city'])) {
            $data['city'] = $data['city'] ? strtoupper(trim($data['city'])) : null;
        }
        if (!empty($data['kabupaten'])) {
            $data['kabupaten'] = IndonesianGeographicHelper::normalizeKabupatenKota($data['kabupaten'], (string) $address, $data['kecamatan'] ?? null);
        } elseif (!empty($parsed['kabupaten'])) {
            $data['kabupaten'] = $parsed['kabupaten'];
        }

        if (!empty($data['kecamatan'])) {
            $data['kecamatan'] = IndonesianGeographicHelper::cleanKecamatan($data['kecamatan']);
        } elseif (!empty($parsed['kecamatan'])) {
            $data['kecamatan'] = $parsed['kecamatan'];
        }

        if (!empty($data['desa'])) {
            $data['desa'] = IndonesianGeographicHelper::cleanDesa($data['desa']);
        } elseif (!empty($parsed['desa'])) {
            $data['desa'] = $parsed['desa'];
        }

        return $data;
    }

    /**
     * Resolve movement type from position level comparison.
     */
    private function resolveMovementType(?Position $oldPosition, ?Position $newPosition): string
    {
        if (!$oldPosition || !$newPosition) {
            return 'mutasi';
        }

        $oldRank = $this->getPositionRank($oldPosition);
        $newRank = $this->getPositionRank($newPosition);

        if ($oldRank !== null && $newRank !== null) {
            if ($newRank > $oldRank) {
                return 'promosi';
            }

            if ($newRank < $oldRank) {
                return 'demosi';
            }
        }

        return 'mutasi';
    }

    /**
     * Resolve position rank from numeric level or fixed hierarchy name fallback.
     * Hierarchy: Operator -> Staff/Pengawas -> Supervisor -> Kabag -> Assisten Manager -> Manager
     */
    private function getPositionRank(?Position $position): ?int
    {
        if (!$position) {
            return null;
        }

        $name = strtolower(trim((string) $position->name));
        $name = preg_replace('/\s+/', ' ', $name);

        if (preg_match('/\boperator\b/', $name)) {
            return 1;
        }

        if (preg_match('/\bstaff\b/', $name) || preg_match('/\bpengawas\b/', $name)) {
            return 2;
        }

        if (preg_match('/\bsupervisor\b/', $name)) {
            return 3;
        }

        if (preg_match('/\bkabag\b/', $name) || str_contains($name, 'kepala bagian')) {
            return 4;
        }

        if (str_contains($name, 'assisten manager') || str_contains($name, 'asisten manager') || str_contains($name, 'assistant manager')) {
            return 5;
        }

        if (preg_match('/\bmanager\b/', $name)) {
            return 6;
        }

        // Fallback to numeric level when position name does not match custom hierarchy.
        if (is_numeric($position->level)) {
            return (int) $position->level;
        }

        return null;
    }

    /**
     * Data baju hanya untuk jabatan pengawas ke atas:
     * Pengawas, Supervisor, Kabag, Assisten Manager, Manager.
     */
    private function isBajuEligiblePosition(?Position $position): bool
    {
        return (bool) $position?->isBajuEligible();
    }

    /**
     * Paksa data baju konsisten dengan aturan eligibility posisi.
     */
    private function normalizeBajuData(array $data, ?Position $position): array
    {
        $dapat = $this->isBajuEligiblePosition($position)
            && filter_var($data['baju_dapat'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $data['baju_dapat'] = $dapat;

        if (!$dapat) {
            $data['baju_ukuran'] = null;
            $data['baju_qty'] = null;
        }

        return $data;
    }
}

