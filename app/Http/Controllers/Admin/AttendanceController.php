<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendAlphaNotificationEmailJob;
use App\Jobs\ProcessBulkCheckOut;
use App\Models\Attendance;
use App\Models\ExportFile;
use App\Models\Holiday;
use App\Models\Karyawans;
use App\Models\WhatsAppSetting;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class AttendanceController extends Controller
{
    /**
     * Display attendance dashboard
     */
    public function index(Request $request)
    {
        // Get filter parameters
        $search        = $request->get('search');
        $dateFrom      = $request->get('date_from', now()->format('Y-m-d'));
        $dateTo        = $request->get('date_to', now()->format('Y-m-d'));
        $status        = $request->get('status');
        $department    = $request->get('department');
        $subDepartment = $request->get('sub_department');
        $perPage       = $request->get('per_page', 10);

        // Build base query
        $query = Attendance::with(['employee.department', 'employee.subDepartment', 'employee.position', 'employee.workSchedule']);

        // Apply filters
        if ($search) {
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($department) {
            $query->whereHas('employee', function ($q) use ($department) {
                $q->where('department_id', $department);
            });
        }

        if ($subDepartment) {
            $query->whereHas('employee', function ($q) use ($subDepartment) {
                $q->where('sub_department_id', $subDepartment);
            });
        }

        $query->whereBetween('attendance_date', [$dateFrom, $dateTo]);

        // Jika ada search spesifik (1 karyawan), gunakan mode placeholder Sabtu/Minggu
        if ($search) {
            $allAttendances = $query->orderBy('attendance_date', 'desc')
                ->orderBy('check_in', 'desc')
                ->get();

            $sundayPlaceholders = $this->generateSundayPlaceholders($dateFrom, $dateTo, $allAttendances, $search);
            $allAttendances     = $allAttendances->concat($sundayPlaceholders)->sortByDesc('attendance_date')->values();

            if ($perPage === 'all') {
                $attendances = new \Illuminate\Pagination\LengthAwarePaginator(
                    $allAttendances,
                    $allAttendances->count(),
                    $allAttendances->count(),
                    1,
                    ['path' => $request->url(), 'query' => $request->query()]
                );
            } else {
                $currentPage     = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
                $perPageInt      = (int) $perPage;
                $currentPageData = $allAttendances->slice(($currentPage - 1) * $perPageInt, $perPageInt)->values();

                $attendances = new \Illuminate\Pagination\LengthAwarePaginator(
                    $currentPageData,
                    $allAttendances->count(),
                    $perPageInt,
                    $currentPage,
                    ['path' => $request->url(), 'query' => $request->query()]
                );
            }
        } else {
            // Kasus umum (tanpa search): paginate langsung dari DB — tidak load semua record ke memory
            $orderedQuery = $query->orderBy('attendance_date', 'desc')->orderBy('check_in', 'desc');

            if ($perPage === 'all') {
                // [FIX 2026-08-08] Hard cap 5000 record untuk mencegah memory exhausted.
                // Tanpa batas ini, admin bisa select range 3 bulan × 500 karyawan = 45.000+ rows ke memory.
                $allData     = $orderedQuery->limit(5000)->get();
                $attendances = new \Illuminate\Pagination\LengthAwarePaginator(
                    $allData,
                    $allData->count(),
                    $allData->count(),
                    1,
                    ['path' => $request->url(), 'query' => $request->query()]
                );
            } else {
                $attendances = $orderedQuery->paginate((int) $perPage)->withQueryString();
            }
        }

        // Statistik: 1 query groupBy menggantikan 5 count query terpisah
        $statusCounts = Attendance::whereBetween('attendance_date', [$dateFrom, $dateTo])
            ->select('status', \Illuminate\Support\Facades\DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [
            'total'     => $statusCounts->sum(),
            'hadir'     => (int) ($statusCounts->get('hadir', 0)),
            'terlambat' => (int) ($statusCounts->get('terlambat', 0)),
            'izin'      => (int) ($statusCounts->get('izin', 0)),
            'alpha'     => (int) ($statusCounts->get('alpha', 0)),
        ];

        // Get departments for filter
        $departments = \App\Models\Department::orderBy('name')->get();

        // Get sub departments for filter
        $subDepartments = \App\Models\SubDepartment::where('is_active', true)
            ->when($department, function ($q) use ($department) {
                return $q->where('department_id', $department);
            })
            ->orderBy('name')->get();

        return view('admin.attendance.index', compact('attendances', 'stats', 'departments', 'subDepartments', 'dateFrom', 'dateTo'));
    }

    /**
     * Generate weekend (Saturday & Sunday) placeholders for dates without attendance
     */
    private function generateSundayPlaceholders($dateFrom, $dateTo, $existingAttendances, $search)
    {
        $placeholders = collect();

        // Get unique employees from existing attendances
        $employees = $existingAttendances->pluck('employee')->unique('id');

        // If no employees found, try to get from search
        if ($employees->isEmpty() && $search) {
            $employees = Karyawans::with(['department', 'subDepartment', 'position', 'workSchedule'])
                ->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('employee_code', 'like', "%{$search}%");
                })
                ->get();
        }

        // Generate dates between dateFrom and dateTo
        $start = Carbon::parse($dateFrom);
        $end = Carbon::parse($dateTo);

        // Get all existing attendance dates per employee
        $existingDates = $existingAttendances->groupBy('employee_id')->map(function ($items) {
            return $items->pluck('attendance_date')->map(function ($date) {
                return Carbon::parse($date)->format('Y-m-d');
            });
        });

        // For each employee, generate weekend placeholders
        foreach ($employees as $employee) {
            $current = $start->copy();

            while ($current->lte($end)) {
                // Check if it's Saturday (6) or Sunday (0)
                if ($current->dayOfWeek === 6 || $current->dayOfWeek === 0) {
                    $dateStr = $current->format('Y-m-d');

                    // Check if there's no attendance for this employee on this date
                    $hasAttendance = isset($existingDates[$employee->id]) &&
                                    $existingDates[$employee->id]->contains($dateStr);

                    if (!$hasAttendance) {
                        // Create placeholder object
                        $placeholder = new \stdClass();
                        $placeholder->id = null;
                        $placeholder->employee_id = $employee->id;
                        $placeholder->employee = $employee;
                        $placeholder->attendance_date = $current->copy();
                        $placeholder->check_in = null;
                        $placeholder->check_out = null;
                        $placeholder->status = null;
                        $placeholder->late_minutes = 0;
                        $placeholder->overtime_minutes = 0;
                        $placeholder->photo_in = null;
                        $placeholder->photo_out = null;
                        $placeholder->location_in = null;
                        $placeholder->location_out = null;
                        $placeholder->notes = null;
                        $placeholder->is_sunday_placeholder = true;
                        $placeholder->weekend_day = $current->dayOfWeek === 6 ? 'Sabtu' : 'Minggu';

                        $placeholders->push($placeholder);
                    }
                }

                $current->addDay();
            }
        }

        return $placeholders;
    }

    /**
     * Get attendance list with filters
     */
    public function list(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $search = $request->get('search', '');
        $dateFrom = $request->get('date_from', now()->toDateString());
        $dateTo = $request->get('date_to', now()->toDateString());
        $status = $request->get('status', '');

        $attendances = Attendance::with(['employee.department', 'employee.position'])
            ->when($search, function ($query, $search) {
                return $query->whereHas('employee', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('employee_code', 'like', "%{$search}%");
                });
            })
            ->when($status, function ($query, $status) {
                return $query->where('status', $status);
            })
            ->whereBetween('attendance_date', [$dateFrom, $dateTo])
            ->orderBy('attendance_date', 'desc')
            ->orderBy('check_in', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $attendances
        ]);
    }

    /**
     * Get today's attendance for specific employee
     */
    public function getTodayAttendance($employeeId)
    {
        $attendance = Attendance::where('employee_id', $employeeId)
            ->whereDate('attendance_date', today())
            ->first();

        return response()->json([
            'success' => true,
            'data' => $attendance
        ]);
    }

    /**
     * Get attendance by date for specific employee
     */
    public function getAttendanceByDate($employeeId, Request $request)
    {
        $date = $request->query('date', today()->format('Y-m-d'));

        $attendance = Attendance::where('employee_id', $employeeId)
            ->whereDate('attendance_date', $date)
            ->first();

        return response()->json([
            'success' => true,
            'data' => $attendance,
            'date' => $date
        ]);
    }

    /**
     * Check in with face detection
     */
    public function checkIn(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'date' => 'nullable|date',
            'check_in_time' => 'nullable|date_format:H:i',
            'status' => 'nullable|in:hadir,skorsing,terlambat,izin,sakit,alpha,cuti,libur,cuti_bersama,lembur,off,cuti_khusus,cuti_tahunan,cuti_umrah,cuti_hamil,cuti_menikah,cuti_duka,cuti_istri_melahirkan,cuti_keguguran,cuti_baptis_anak,cuti_khitanan_anak,cuti_menikahkan_anak,cuti_nasional,dinas_luar',
            'photo' => 'nullable|string', // Base64 image
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Use provided date or today
            $attendanceDate = $request->date ? Carbon::parse($request->date)->startOfDay() : today();
            $dateString = $attendanceDate->toDateString(); // Get Y-m-d format

            // Check if already checked in on this date
            $existingAttendance = Attendance::where('employee_id', $request->employee_id)
                ->whereDate('attendance_date', $dateString)
                ->first();

            if ($existingAttendance && $existingAttendance->check_in) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sudah melakukan check-in pada tanggal ini'
                ], 400);
            }

            // Get employee
            $employee = Karyawans::findOrFail($request->employee_id);

            // Get work schedule to check if late
            // For status like alpha, cuti, sakit, izin - check_in_time is optional
            if ($request->check_in_time) {
                // Clean up the time string (remove any whitespace)
                $timeString = trim($request->check_in_time);
                $combinedDateTime = $dateString . ' ' . $timeString;

                try {
                    $checkInTime = Carbon::createFromFormat('Y-m-d H:i', $combinedDateTime);
                } catch (\Exception $e) {
                    \Log::error('Check-in time parsing error:', [
                        'dateString' => $dateString,
                        'timeString' => $timeString,
                        'combined' => $combinedDateTime,
                        'error' => $e->getMessage()
                    ]);
                    throw new \Exception('Format waktu check-in tidak valid: ' . $e->getMessage());
                }
            } else {
                // If no time provided, use null (for alpha, cuti, sakit, izin)
                $checkInTime = null;
            }

            $schedule = $employee->workSchedule;

            $lateMinutes = 0;

            // Use status from request if provided, otherwise calculate automatically
            if ($request->status) {
                $status = $request->status;

                // Only calculate late minutes for 'hadir' and 'terlambat' status (and if checkInTime exists)
                if (in_array($status, ['hadir', 'terlambat']) && $schedule && $checkInTime) {
                    try {
                        // WorkSchedule casts start_time to Carbon; use its time, not its serialized date.
                        $startTime = $schedule->start_time->format('H:i');
                        $scheduledTime = Carbon::createFromFormat('Y-m-d H:i', $dateString . ' ' . $startTime);

                        if ($checkInTime->gt($scheduledTime)) {
                            $lateMinutes = $scheduledTime->diffInMinutes($checkInTime, false);
                        }
                    } catch (\Exception $e) {
                        \Log::error('Schedule time parsing error:', [
                            'dateString' => $dateString,
                            'start_time' => $schedule->start_time,
                            'startTime' => $startTime ?? null,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            } else {
                // Auto-calculate status based on schedule (only if checkInTime exists)
                $status = 'hadir';

                if ($schedule && $checkInTime) {
                    try {
                        // WorkSchedule casts start_time to Carbon; use its time, not its serialized date.
                        $startTime = $schedule->start_time->format('H:i');
                        $scheduledTime = Carbon::createFromFormat('Y-m-d H:i', $dateString . ' ' . $startTime);

                        if ($checkInTime->gt($scheduledTime)) {
                            $lateMinutes = $scheduledTime->diffInMinutes($checkInTime, false);
                            $status = 'terlambat';
                        }
                    } catch (\Exception $e) {
                        \Log::error('Schedule time parsing error:', [
                            'dateString' => $dateString,
                            'start_time' => $schedule->start_time,
                            'startTime' => $startTime ?? null,
                            'error' => $e->getMessage()
                        ]);
                        // Continue without late calculation if schedule parsing fails
                    }
                }
            }

            // Hari pertama kerja selalu hadir, meskipun check-in terlambat.
            if ($employee->join_date && Carbon::parse($employee->join_date)->isSameDay(Carbon::parse($dateString))) {
                $status = 'hadir';
                $lateMinutes = 0;
            }

            // Create or update attendance
            $attendance = Attendance::updateOrCreate(
                [
                    'employee_id' => $request->employee_id,
                    'attendance_date' => $dateString
                ],
                [
                    'check_in' => $checkInTime ? $checkInTime->format('H:i:s') : null,
                    'photo_in' => null, // Always null for manual input
                    'location_in' => null, // Always null for manual input
                    'status' => $status,
                    'late_minutes' => $lateMinutes,
                    'notes' => $request->notes,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Check-in berhasil dicatat',
                'data' => [
                    'attendance' => $attendance,
                    'late_minutes' => $lateMinutes,
                    'status' => $status
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal melakukan check-in: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check out with face detection
     */
    public function checkOut(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'date' => 'nullable|date',
            'check_out_time' => 'nullable|date_format:H:i',
            'photo' => 'nullable|string', // Base64 image
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Use provided date or today
            $attendanceDate = $request->date ? Carbon::parse($request->date)->startOfDay() : today();
            $dateString = $attendanceDate->toDateString(); // Get Y-m-d format

            // Check if checked in on this date
            $attendance = Attendance::where('employee_id', $request->employee_id)
                ->whereDate('attendance_date', $dateString)
                ->first();

            if (!$attendance || !$attendance->check_in) {
                return response()->json([
                    'success' => false,
                    'message' => 'Belum melakukan check-in pada tanggal ini'
                ], 400);
            }

            if ($attendance->check_out) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sudah melakukan check-out pada tanggal ini'
                ], 400);
            }

            // Use provided time or current time
            if ($request->check_out_time) {
                // Clean up the time string (remove any whitespace)
                $timeString = trim($request->check_out_time);
                $combinedDateTime = $dateString . ' ' . $timeString;

                try {
                    $checkOutTime = Carbon::createFromFormat('Y-m-d H:i', $combinedDateTime);
                } catch (\Exception $e) {
                    \Log::error('Check-out time parsing error:', [
                        'dateString' => $dateString,
                        'timeString' => $timeString,
                        'combined' => $combinedDateTime,
                        'error' => $e->getMessage()
                    ]);
                    throw new \Exception('Format waktu check-out tidak valid: ' . $e->getMessage());
                }
            } else {
                $checkOutTime = now();
            }

            $schedule = $attendance->employee->workSchedule;
            $overtimeMinutes = 0;
            $overtimeCategory = null;
            if ($schedule && $attendance->check_in) {
                $checkInTime = Carbon::parse($dateString . ' ' . $attendance->check_in);
                $weekStart = $attendanceDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
                $weekEnd = $attendanceDate->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
                $weeklyUsedMinutes = (int) Attendance::query()
                    ->where('employee_id', $attendance->employee_id)
                    ->whereBetween('attendance_date', [$weekStart, $weekEnd])
                    ->where('id', '!=', $attendance->id)
                    ->whereNotNull('check_out')
                    ->whereIn('status', ['hadir', 'terlambat'])
                    ->sum('overtime_minutes');
                $calculator = app(\App\Services\OvertimeCalculator::class);
                $overtimeMinutes = $calculator->calculate(
                    $attendance,
                    $attendanceDate,
                    $checkInTime,
                    $checkOutTime,
                    $schedule,
                    $attendance->employee->isEligibleForWeekdayOvertime(),
                    $weeklyUsedMinutes
                );
                $overtimeCategory = $calculator->categoryForMinutes($overtimeMinutes);
            }

            $attendance->update([
                'check_out' => $checkOutTime->format('H:i:s'),
                'overtime_minutes' => $overtimeMinutes,
                'overtime_category' => $overtimeCategory,
                'photo_out' => null, // Always null for manual input
                'location_out' => null, // Always null for manual input
                'notes' => $attendance->notes ? $attendance->notes . ' | ' . $request->notes : $request->notes,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Check-out berhasil dicatat',
                'data' => $attendance
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal melakukan check-out: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get attendance summary
     */
    public function summary(Request $request)
    {
        $employeeId = $request->get('employee_id');
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        $query = Attendance::query();

        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }

        $query->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month);

        // [FIX 2026-08-06] Redis Cache: simpan hasil summary 5 menit
        // Key unik per employee+bulan+tahun agar tidak tabrakan antar user
        $cacheKey = "attendance_summary:{$employeeId}:{$year}:{$month}";

        $summary = \Illuminate\Support\Facades\Cache::remember($cacheKey, 300, function () use ($query) {
            $statusCounts = $query->clone()
                ->select('status', \DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status');

            return [
                'total'     => $statusCounts->sum(),
                'hadir'     => (int) $statusCounts->get('hadir', 0),
                'terlambat' => (int) $statusCounts->get('terlambat', 0),
                'izin'      => (int) $statusCounts->get('izin', 0),
                'sakit'     => (int) $statusCounts->get('sakit', 0),
                'alpha'     => (int) $statusCounts->get('alpha', 0),
                'cuti'      => (int) $statusCounts->get('cuti', 0),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $summary
        ]);
    }

    /**
     * Check existing attendance by date
     */
    public function checkExistingByDate(Request $request)
    {
        $date = $request->get('date');
        
        if (!$date) {
            return response()->json([
                'success' => false,
                'message' => 'Date parameter required',
                'count' => 0
            ]);
        }

        $count = Attendance::whereDate('attendance_date', $date)->count();

        return response()->json([
            'success' => true,
            'count' => $count,
            'date' => $date
        ]);
    }

    /**
     * Verify employee face (compare with profile photo)
     */
    public function verifyFace(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'photo' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $employee = Karyawans::findOrFail($request->employee_id);

            // Here you would implement actual face recognition
            // For now, we'll just check if employee exists and has a profile photo

            if (!$employee->photo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Karyawan belum memiliki foto profil. Silakan upload foto profil terlebih dahulu.',
                    'verified' => false
                ], 400);
            }

            // In production, integrate with face recognition API like:
            // - AWS Rekognition
            // - Azure Face API
            // - Face-API.js (client-side)
            // - Python face_recognition library

            // For now, return success (you need to implement actual face comparison)
            return response()->json([
                'success' => true,
                'message' => 'Verifikasi wajah berhasil',
                'verified' => true,
                'employee' => [
                    'id' => $employee->id,
                    'name' => $employee->name,
                    'employee_code' => $employee->employee_code,
                    'department' => $employee->department->name,
                    'position' => $employee->position->name,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memverifikasi wajah: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Save base64 image to storage
     */
    private function saveBase64Image($base64String, $path)
    {
        // Remove data:image/png;base64, or data:image/jpeg;base64,
        $image = str_replace('data:image/png;base64,', '', $base64String);
        $image = str_replace('data:image/jpeg;base64,', '', $image);
        $image = str_replace('data:image/jpg;base64,', '', $image);
        $image = str_replace(' ', '+', $image);

        $imageName = uniqid() . '_' . time() . '.png';
        $imagePath = $path . '/' . $imageName;

        Storage::disk()->put($imagePath, base64_decode($image));

        return $imagePath;
    }

    /**
     * Manual attendance entry (for admin)
     */
    public function manualEntry(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'attendance_date' => 'required|date',
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i',
            'status' => 'required|in:hadir,skorsing,terlambat,izin,sakit,alpha,cuti,libur,cuti_bersama,lembur,off,cuti_khusus,cuti_tahunan,cuti_umrah,cuti_hamil,cuti_menikah,cuti_duka,cuti_istri_melahirkan,cuti_keguguran,cuti_baptis_anak,cuti_khitanan_anak,cuti_menikahkan_anak,cuti_nasional,dinas_luar',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $attendance = Attendance::updateOrCreate(
                [
                    'employee_id' => $request->employee_id,
                    'attendance_date' => $request->attendance_date
                ],
                [
                    'check_in' => $request->check_in,
                    'check_out' => $request->check_out,
                    'status' => $request->status,
                    'notes' => $request->notes,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Data absensi berhasil disimpan',
                'data' => $attendance
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan data absensi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Simpan satu status absensi untuk rentang tanggal (mis. cuti hamil 3 bulan).
     */
    public function bulkStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'required|in:hadir,skorsing,terlambat,izin,sakit,alpha,cuti,libur,cuti_bersama,lembur,off,cuti_khusus,cuti_tahunan,cuti_umrah,cuti_hamil,cuti_menikah,cuti_duka,cuti_istri_melahirkan,cuti_keguguran,cuti_baptis_anak,cuti_khitanan_anak,cuti_menikahkan_anak,cuti_nasional,dinas_luar',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // Status ini butuh jam, jadi hanya masuk akal diinput per hari.
        if (in_array($request->status, ['hadir', 'terlambat', 'lembur'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Status ' . $request->status . ' butuh jam, input per hari.'
            ], 422);
        }

        $start = Carbon::parse($request->start_date)->startOfDay();
        $end = Carbon::parse($request->end_date)->startOfDay();

        if ($start->diffInDays($end) > 365) {
            return response()->json([
                'success' => false,
                'message' => 'Rentang maksimal 366 hari.'
            ], 422);
        }

        $employee = Karyawans::with('workSchedule')->findOrFail($request->employee_id);

        if (!$employee->workSchedule) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan belum punya jadwal kerja.'
            ], 422);
        }

        $joinDate = $employee->join_date ? Carbon::parse($employee->join_date)->startOfDay() : null;

        $holidays = Holiday::getHolidaysInRange($start->toDateString(), $end->toDateString())
            ->mapWithKeys(fn ($holiday) => [Carbon::parse($holiday->date)->toDateString() => true])
            ->all();

        $existing = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy(fn ($attendance) => $attendance->attendance_date->toDateString());

        $created = 0;
        $updated = 0;
        $skipped = 0;

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $dateString = $date->toDateString();

            if ($date->isWeekend() || isset($holidays[$dateString]) || ($joinDate && $date->lt($joinDate))) {
                $skipped++;
                continue;
            }

            $attendance = $existing->get($dateString);

            if ($attendance) {
                // Hanya alpha yang ditimpa; hadir/libur/cuti lain dibiarkan.
                if ($attendance->status !== 'alpha') {
                    $skipped++;
                    continue;
                }

                $attendance->update([
                    'status' => $request->status,
                    // Catatan lama (mis. auto-generated alpha) dipertahankan bila notes kosong.
                    'notes' => $request->notes ?: $attendance->notes,
                ]);
                $updated++;
                continue;
            }

            Attendance::create([
                'employee_id' => $employee->id,
                'attendance_date' => $dateString,
                'check_in' => null,
                'check_out' => null,
                'status' => $request->status,
                'late_minutes' => 0,
                'notes' => $request->notes,
            ]);
            $created++;
        }

        return response()->json([
            'success' => true,
            'message' => "Absensi {$request->status} disimpan: {$created} dibuat, {$updated} diperbarui, {$skipped} dilewati.",
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
        ]);
    }

    /**
     * Display face detection page
     */
    public function faceDetection()
    {
        return view('admin.attendance.face-detection');
    }

    /**
     * Display report and analytics page
     */
    public function report(Request $request)
    {
        $year = $request->get('year', now()->year);
        $month = $request->get('month', now()->month);
        $department = $request->get('department');

        // Get date range for selected month
        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth();

        // Base query
        $query = Attendance::whereBetween('attendance_date', [$startDate, $endDate]);

        if ($department) {
            $query->whereHas('employee', function ($q) use ($department) {
                $q->where('department_id', $department);
            });
        }

        // [FIX 2026-08-06] Ganti 5 query count() terpisah → 1 query GROUP BY
        // Sebelumnya: 5 round-trips ke MySQL untuk 1 halaman report
        // Sekarang: 1 query saja, pivot ke variabel PHP
        $statusCounts = (clone $query)
            ->select('status', \DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalAttendance = $statusCounts->sum();
        $hadirCount      = (int) $statusCounts->get('hadir', 0);
        $terlambatCount  = (int) $statusCounts->get('terlambat', 0);
        $izinCount       = (int) $statusCounts->get('izin', 0);
        $alphaCount      = (int) $statusCounts->get('alpha', 0);

        // Get daily statistics for chart
        $dailyStats = Attendance::selectRaw('DATE(attendance_date) as date, status, COUNT(*) as count')
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->when($department, function ($q) use ($department) {
                return $q->whereHas('employee', function ($subQ) use ($department) {
                    $subQ->where('department_id', $department);
                });
            })
            ->groupBy('date', 'status')
            ->orderBy('date')
            ->get();

        // Get department statistics
        $departmentStats = Attendance::selectRaw('departments.name as department, attendances.status, COUNT(*) as count')
            ->join('employees', 'attendances.employee_id', '=', 'employees.id')
            ->join('departments', 'employees.department_id', '=', 'departments.id')
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->when($department, function ($q) use ($department) {
                return $q->where('departments.id', $department);
            })
            ->groupBy('departments.name', 'attendances.status')
            ->get();

        // Get top late employees
        $topLateEmployees = Attendance::selectRaw('employees.name, employees.employee_code, SUM(attendances.late_minutes) as total_late, COUNT(*) as late_count')
            ->join('employees', 'attendances.employee_id', '=', 'employees.id')
            ->where('attendances.status', 'terlambat')
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->when($department, function ($q) use ($department) {
                return $q->where('employees.department_id', $department);
            })
            ->groupBy('employees.id', 'employees.name', 'employees.employee_code')
            ->orderBy('total_late', 'desc')
            ->limit(10)
            ->get();

        // Get departments for filter
        $departments = \App\Models\Department::orderBy('name')->get();

        // Prepare chart data
        $chartData = $this->prepareChartData($dailyStats, $startDate, $endDate);

        return view('admin.attendance.report', compact(
            'totalAttendance',
            'hadirCount',
            'terlambatCount',
            'izinCount',
            'alphaCount',
            'dailyStats',
            'departmentStats',
            'topLateEmployees',
            'departments',
            'chartData',
            'year',
            'month',
            'department'
        ));
    }

    /**
     * Prepare data for charts
     */
    private function prepareChartData($dailyStats, $startDate, $endDate)
    {
        $dates = [];
        $hadir = [];
        $terlambat = [];
        $izin = [];
        $alpha = [];

        $current = $startDate->copy();
        while ($current <= $endDate) {
            $dateStr = $current->format('Y-m-d');
            $dates[] = $current->format('d/m');

            $dayStats = $dailyStats->where('date', $dateStr);

            $hadir[] = $dayStats->where('status', 'hadir')->sum('count');
            $terlambat[] = $dayStats->where('status', 'terlambat')->sum('count');
            $izin[] = $dayStats->where('status', 'izin')->sum('count');
            $alpha[] = $dayStats->where('status', 'alpha')->sum('count');

            $current->addDay();
        }

        return [
            'dates' => $dates,
            'hadir' => $hadir,
            'terlambat' => $terlambat,
            'izin' => $izin,
            'alpha' => $alpha,
        ];
    }

    /**
     * Get attendance detail
     */
    public function detail($id)
    {
        $attendance = Attendance::with(['employee.department', 'employee.subDepartment', 'employee.position', 'employee.workSchedule'])
            ->findOrFail($id);

        // Format attendance_date to Y-m-d string to avoid timezone issues
        $attendanceData = $attendance->toArray();
        if (isset($attendanceData['attendance_date'])) {
            $attendanceData['attendance_date'] = Carbon::parse($attendance->attendance_date)->format('Y-m-d');
        }

        return response()->json([
            'success' => true,
            'data' => $attendanceData
        ]);
    }

    /**
     * Update attendance record
     */
    public function update(Request $request, $id)
    {
        try {
            $attendance = Attendance::with('employee.workSchedule')->findOrFail($id);

            // Validation
            $validator = Validator::make($request->all(), [
                'attendance_date' => 'required|date',
                'check_in' => 'nullable|date_format:H:i',
                'check_out' => 'nullable|date_format:H:i',
                'status' => 'required|in:hadir,skorsing,terlambat,izin,sakit,cuti,alpha,libur,cuti_bersama,lembur,off,cuti_khusus,cuti_tahunan,cuti_umrah,cuti_hamil,cuti_menikah,cuti_duka,cuti_istri_melahirkan,cuti_keguguran,cuti_baptis_anak,cuti_khitanan_anak,cuti_menikahkan_anak,cuti_nasional,dinas_luar',
                'late_minutes' => 'nullable|integer|min:0',
                'notes' => 'nullable|string|max:500'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Validate check_in for specific statuses
            $statusesRequiringCheckIn = ['hadir', 'terlambat', 'lembur'];
            if (in_array($request->status, $statusesRequiringCheckIn) && !$request->check_in) {
                return response()->json([
                    'success' => false,
                    'message' => 'Jam Check In wajib diisi untuk status ' . strtoupper($request->status)
                ], 422);
            }

            // Late minutes apply only to terlambat and are derived from schedule, never browser input.
            $lateMinutes = 0;
            $schedule = $attendance->employee->workSchedule;

            if ($request->status === 'terlambat' && !$schedule) {
                return response()->json([
                    'success' => false,
                    'message' => 'Status TERLAMBAT memerlukan jadwal kerja karyawan.',
                ], 422);
            }

            if ($request->status === 'terlambat' && $schedule && $request->check_in) {
                try {
                    // Parse check-in time
                    $checkInTime = Carbon::createFromFormat('Y-m-d H:i', $request->attendance_date . ' ' . $request->check_in);

                    // Parse schedule start time whether model cast returns Carbon or string.
                    $startTime = $schedule->start_time instanceof Carbon
                        ? $schedule->start_time->format('H:i')
                        : substr((string) $schedule->start_time, 0, 5);
                    $scheduledTime = Carbon::createFromFormat('Y-m-d H:i', $request->attendance_date . ' ' . $startTime);

                    if ($checkInTime->gt($scheduledTime)) {
                        $lateMinutes = (int) $scheduledTime->diffInMinutes($checkInTime);
                    }
                } catch (\Exception $e) {
                    $lateMinutes = 0;
                }
            }

            // Update attendance data (overtime dihitung via batch cron, bukan real-time)
            $keepsAttendanceTimes = in_array($request->status, ['hadir', 'terlambat', 'lembur'], true);
            $attendance->attendance_date = $request->attendance_date;
            // Status non-kehadiran: jam di DB dibiarkan (hanya disembunyikan di form) supaya
            // kembali ke hadir/terlambat/lembur tidak perlu isi ulang jam.
            if ($keepsAttendanceTimes) {
                $attendance->check_in = $request->check_in;
                $attendance->check_out = $request->check_out;
            }
            $attendance->status = $request->status;
            $attendance->late_minutes = $lateMinutes;
            $attendance->notes = $request->notes;

            if ($attendance->isDirty('check_out')) {
                $attendance->overtime_minutes = 0;
                $attendance->overtime_category = null;
            }

            $attendance->save();

            return response()->json([
                'success' => true,
                'message' => 'Data absensi berhasil diupdate',
                'data' => $attendance->load(['employee.department', 'employee.position'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate data absensi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete attendance record
     */
    public function destroy($id)
    {
        try {
            $attendance = Attendance::findOrFail($id);

            // Store info for response
            $employeeName = $attendance->employee->name;
            $attendanceDate = Carbon::parse($attendance->attendance_date)->locale('id')->translatedFormat('d F Y');

            // Delete photos if exist
            if ($attendance->photo_in) {
                Storage::disk()->delete($attendance->photo_in);
            }
            if ($attendance->photo_out) {
                Storage::disk()->delete($attendance->photo_out);
            }

            // Delete attendance record
            $attendance->delete();

            return response()->json([
                'success' => true,
                'message' => "Data absensi {$employeeName} tanggal {$attendanceDate} berhasil dihapus"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data absensi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk check-out: Process skipped fingerspot logs for early checkout
     * OPTIMIZED: Batch query to prevent timeout
     */
    public function bulkCheckOut(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date'            => 'required|date',
            'notes'           => 'nullable|string|max:500',
            'search'          => 'nullable|string|max:100',
            'status'          => 'nullable|string|max:50',
            'department'      => 'nullable|integer',
            'sub_department'  => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        try {
            // Hanya karyawan yang cocok filter aktif halaman yang diproses.
            $filters = array_filter(
                $request->only(['search', 'status', 'department', 'sub_department']),
                fn ($value) => $value !== null && $value !== ''
            );
            $filename = self::bulkCheckoutKey($request->date, $filters);

            // Basi > 10 menit (worker mati / job nyangkut) dianggap gagal agar user bisa retry.
            ExportFile::where('user_id', auth()->id())
                ->where('type', 'bulk_checkout')
                ->whereIn('status', ['pending', 'processing'])
                ->where('created_at', '<', now()->subMinutes(10))
                ->update(['status' => 'failed', 'error' => 'Job basi: tidak diproses worker dalam 10 menit.']);

            $existing = ExportFile::where('user_id', auth()->id())
                ->where('type', 'bulk_checkout')
                ->where('filename', $filename)
                ->whereIn('status', ['pending', 'processing'])
                ->latest()
                ->first();

            if ($existing) {
                return response()->json(['success' => true, 'job_id' => $existing->id, 'status' => $existing->status]);
            }

            $job = ExportFile::create([
                'user_id' => auth()->id(),
                'type' => 'bulk_checkout',
                'filename' => $filename,
                'status' => 'pending',
            ]);

            ProcessBulkCheckOut::dispatch($job->id, $request->date, $request->notes, $filters);

            return response()->json(['success' => true, 'job_id' => $job->id, 'status' => 'pending'], 202);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Gagal memulai bulk check-out: ' . $e->getMessage()], 500);
        }
    }

    public function bulkCheckOutStatus(ExportFile $exportFile)
    {
        abort_unless((int) $exportFile->user_id === (int) auth()->id() && $exportFile->type === 'bulk_checkout', 404);

        // Job hilang dari Redis / worker mati: jangan biarkan UI polling sampai timeout.
        if (in_array($exportFile->status, ['pending', 'processing'], true)
            && $exportFile->created_at < now()->subMinutes(10)) {
            $exportFile->update([
                'status' => 'failed',
                'error'  => 'Job basi: tidak diproses worker dalam 10 menit.',
            ]);
        }

        return response()->json([
            'status' => $exportFile->status,
            'message' => $exportFile->error,
            'result' => $exportFile->result,
        ]);
    }

    /**
     * Kunci job bulk pulang: tanggal + fingerprint filter aktif.
     * Tanpa filter hasilnya sama seperti sebelumnya ('bulk-checkout-YYYY-MM-DD').
     */
    public static function bulkCheckoutKey(string $date, array $filters): string
    {
        return 'bulk-checkout-' . $date . ($filters ? '-' . substr(md5(json_encode($filters)), 0, 8) : '');
    }

    public function processBulkCheckOut(string $date, ?string $notes, array $filters = []): array
    {
        // Normalisasi agar range scan_time selalu format 'Y-m-d H:i:s'.
        $date = Carbon::parse($date)->toDateString();

        // Status di luar hadir/terlambat tidak relevan untuk proses pulang.
        if (!empty($filters['status']) && !in_array($filters['status'], ['hadir', 'terlambat'], true)) {
            throw new \RuntimeException(
                'Filter status "' . $filters['status'] . '" tidak bisa diproses bulk pulang (hanya hadir/terlambat).'
            );
        }

        // Get all attendances on specified date
        $attendances = Attendance::with(['employee.workSchedule', 'employee.position'])
                // whereDate() membungkus kolom dengan DATE() sehingga index att_date_idx tidak terpakai
                ->where('attendance_date', $date)
                ->whereIn('status', ['hadir', 'terlambat'])
                // Hanya jam pulang kosong. NULL & '' dianggap kosong; '00:00:00' dianggap sudah terisi.
                ->where(function ($q) {
                    $q->whereNull('check_out')->orWhere('check_out', '');
                })
                ->when(!empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
                ->when(!empty($filters['search']), fn ($q) => $q->whereHas('employee', fn ($e) => $e
                    ->where('name', 'like', "%{$filters['search']}%")
                    ->orWhere('employee_code', 'like', "%{$filters['search']}%")))
                ->when(!empty($filters['department']), fn ($q) => $q->whereHas(
                    'employee',
                    fn ($e) => $e->where('department_id', $filters['department'])
                ))
                ->when(!empty($filters['sub_department']), fn ($q) => $q->whereHas(
                    'employee',
                    fn ($e) => $e->where('sub_department_id', $filters['sub_department'])
                ))
                ->get();

            if ($attendances->isEmpty()) {
                return [
                    'message' => 'Tidak ada karyawan hadir/terlambat dengan jam pulang kosong pada tanggal/filter tersebut.',
                    'updated' => 0,
                    'no_logs' => 0,
                ];
            }

            // OPTIMIZATION: Get all employee IDs
            $employeeIds = $attendances->pluck('employee.id')->filter()->unique()->toArray();
            
            // OPTIMIZATION: Batch query - get all fingerspot logs at once.
            // Wajib pakai range scan_time (bukan whereDate/whereTime) agar index fl_scan_time_idx terpakai;
            // whereDate(DATE(scan_time)) mematikan index dan memindai jutaan baris (6,4 juta log = >8 menit).
            $fingerspotLogs = \App\Models\FingerspotLog::whereIn('employee_id', $employeeIds)
                ->whereBetween('scan_time', [$date . ' 11:30:00', $date . ' 23:59:59'])
                ->where('process_status', 'skipped')
                ->where(function($q) {
                    $q->where('process_message', 'like', '%work hours%')
                      ->orWhere('process_message', 'like', '%not valid for check-out%');
                })
                ->orderBy('employee_id')
                ->orderBy('scan_time', 'desc')
                ->get()
                ->groupBy('employee_id')
                ->map(function($logs) {
                    return $logs->first(); // Get latest log per employee
                });

            $updated = 0;
            $noLogs  = 0;
            $logIdsToUpdate      = [];
            $attendanceUpdates   = []; // [id => [field => value]] untuk batch update
            $attendanceDate = Carbon::parse($date);
            $weekStart = $attendanceDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
            $weekEnd = $attendanceDate->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
            $weeklyUsage = [];
            $weeklyTotals = Attendance::query()
                ->whereIn('employee_id', $employeeIds)
                ->whereBetween('attendance_date', [$weekStart, $weekEnd])
                ->whereNotNull('check_out')
                ->whereIn('status', ['hadir', 'terlambat'])
                ->selectRaw('employee_id, SUM(overtime_minutes) as total_minutes')
                ->groupBy('employee_id')
                ->pluck('total_minutes', 'employee_id');
            foreach ($attendances as $attendance) {
                $weeklyUsage[$attendance->employee_id . '|' . $weekStart] = (int) ($weeklyTotals[$attendance->employee_id] ?? 0);
            }
            $calculator = app(\App\Services\OvertimeCalculator::class);

            foreach ($attendances as $attendance) {
                $employee = $attendance->employee;
                
                // Get log from batch query result
                $log = $fingerspotLogs->get($employee->id);

                if (!$log) {
                    $noLogs++;
                    continue;
                }

                $checkOutTime = \Carbon\Carbon::parse($log->scan_time)->format('H:i:s');
                $attendanceNotes = $attendance->notes;
                if ($notes) {
                    $attendanceNotes = ($attendanceNotes ? $attendanceNotes . ' | ' : '') . $notes;
                }

                $overtimeMinutes = 0;
                if ($employee->workSchedule && $attendance->check_in) {
                    $weekKey = $employee->id . '|' . $attendanceDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
                    // check_out di query ini pasti kosong, jadi lembur tanggal ini belum pernah dihitung.
                    $weeklyUsedMinutes = (int) ($weeklyUsage[$weekKey] ?? 0);
                    $checkInTime = Carbon::parse($date . ' ' . $attendance->check_in);
                    $checkOutDateTime = Carbon::parse($date . ' ' . $checkOutTime);
                    $overtimeMinutes = $calculator->calculate(
                        $attendance,
                        $attendanceDate,
                        $checkInTime,
                        $checkOutDateTime,
                        $employee->workSchedule,
                        $employee->isEligibleForWeekdayOvertime(),
                        $weeklyUsedMinutes
                    );
                    $weeklyUsage[$weekKey] = $weeklyUsedMinutes + $overtimeMinutes;
                }

                // [FIX 2026-08-06] Kumpulkan data untuk batch update
                // Hindari $attendance->save() per-loop agar AttendanceObserver
                // tidak fire N×2 queries ke attendance_monthly_summaries saat peak checkout
                $attendanceUpdates[$attendance->id] = [
                    'check_out'        => $checkOutTime,
                    'photo_out'        => $log->photo_url,
                    'overtime_minutes' => $overtimeMinutes,
                    'overtime_category' => $calculator->categoryForMinutes($overtimeMinutes),
                    'notes'            => $attendanceNotes,
                ];

                $logIdsToUpdate[] = $log->id;
                $updated++;
            }

            // [FIX 2026-08-08] Ganti N UPDATE terpisah (1 per karyawan) → 1 UPDATE batch via DB::statement.
            // Juga tambahkan invalidasi cache monthly summary karena withoutObservers() melewati observer.
            // Sebelumnya: N closure + N UPDATE query (misal 300 karyawan = 300 queries UPDATE).
            // Sesudah: 1 query UPDATE tunggal dengan CASE/WHEN untuk semua attendance sekaligus.
            if (!empty($attendanceUpdates)) {
                $updatedIds    = array_keys($attendanceUpdates);

                // Chunk per 500 id supaya jumlah binding & lock baris tidak meledak saat karyawan banyak.
                foreach (array_chunk($attendanceUpdates, 500, true) as $chunk) {
                    $ids           = array_keys($chunk);
                    $cases = [
                        'check_out' => 'CASE id',
                        'photo_out' => 'CASE id',
                        'overtime_minutes' => 'CASE id',
                        'overtime_category' => 'CASE id',
                        'notes' => 'CASE id',
                    ];
                    $bindings = [];

                    foreach ($cases as $field => &$case) {
                        foreach ($chunk as $attId => $fields) {
                            $case .= ' WHEN ? THEN ?';
                            $bindings[] = $attId;
                            $bindings[] = $fields[$field];
                        }
                        $case .= ' END';
                    }
                    unset($case);

                    $placeholders = implode(',', array_fill(0, count($ids), '?'));

                    \Illuminate\Support\Facades\DB::statement(
                        "UPDATE attendances
                         SET check_out = {$cases['check_out']},
                             photo_out = {$cases['photo_out']},
                             overtime_minutes = {$cases['overtime_minutes']},
                             overtime_category = {$cases['overtime_category']},
                             notes = {$cases['notes']}
                         WHERE id IN ({$placeholders})",
                        array_merge($bindings, $ids)
                    );
                }

                // Karena kita melewati Observer, invalidasi cache monthly summary secara manual
                // agar dashboard Rekapitulasi tidak menampilkan data stale.
                $checkoutDate = \Carbon\Carbon::parse($date);
                $affectedEmpIds = $attendances
                    ->whereIn('id', $updatedIds)
                    ->pluck('employee_id')
                    ->unique();

                foreach ($affectedEmpIds as $empId) {
                    \Illuminate\Support\Facades\Cache::forget(
                        "attendance_summary:{$empId}:{$checkoutDate->year}:{$checkoutDate->month}"
                    );
                }
            }

            // OPTIMIZATION: Batch update fingerspot logs
            if (!empty($logIdsToUpdate)) {
                \App\Models\FingerspotLog::whereIn('id', $logIdsToUpdate)
                    ->update([
                        'process_status' => 'success',
                        'process_message' => 'Processed via bulk checkout'
                    ]);
            }

            if ($updated === 0) {
                return [
                    'message' => "Tidak ada data yang diproses. {$noLogs} karyawan tidak punya log fingerspot yang di-skip setelah jam 11:30 (dilewati).",
                    'updated' => 0,
                    'no_logs' => $noLogs,
                ];
            }

            return [
                'message' => "Berhasil memproses {$updated} karyawan dari fingerspot logs." .
                    ($noLogs > 0 ? " {$noLogs} karyawan dilewati karena tidak ada log fingerspot." : ''),
                'updated' => $updated,
                'no_logs' => $noLogs,
            ];
    }

    /**
     * Bulk delete attendances
     */
    public function bulkDelete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:attendances,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $ids = $request->ids;
            $deletedCount = 0;

            // Get all attendances to be deleted
            $attendances = Attendance::whereIn('id', $ids)->get();

            foreach ($attendances as $attendance) {
                // Delete photos if exist
                if ($attendance->photo_in) {
                    Storage::disk()->delete($attendance->photo_in);
                }
                if ($attendance->photo_out) {
                    Storage::disk()->delete($attendance->photo_out);
                }

                // Delete attendance record
                $attendance->delete();
                $deletedCount++;
            }

            return response()->json([
                'success' => true,
                'message' => "Berhasil menghapus {$deletedCount} data absensi"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data absensi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export attendance to Excel
     */
    public function export(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        $status = $request->get('status');
        $department = $request->get('department');
        $subDepartment = $request->get('sub_department');
        $search = $request->get('search');

        ini_set('memory_limit', '512M');
        set_time_limit(300);

        try {
            return Excel::download(
                new \App\Exports\AttendanceExport($dateFrom, $dateTo, $status, $department, $search, $subDepartment),
                'absensi_' . $dateFrom . '_' . $dateTo . '.xlsx'
            );
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->back()
                ->with('error', 'Gagal export data absensi. Coba perkecil rentang tanggal atau hubungi admin.');
        }
    }

    /**
     * Recalculate overtime for attendance records
     */
    public function recalculateOvertime(Request $request)
    {
        try {
            $from = $request->get('from');
            $to = $request->get('to');

            // Build query
            $query = Attendance::with(['employee.workSchedule', 'employee.position'])
                ->whereNotNull('check_out')
                ->whereIn('status', ['hadir', 'terlambat']);

            // Apply filters
            if ($from) {
                $query->whereDate('attendance_date', '>=', $from);
            }

            if ($to) {
                $query->whereDate('attendance_date', '<=', $to);
            }

            $attendances = $query->orderBy('employee_id')->orderBy('attendance_date')->orderBy('id')->get();
            $total = $attendances->count();

            if ($total === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada data attendance yang perlu dihitung ulang'
                ]);
            }

            $processed = 0;
            $updated = 0;
            $skipped = 0;

            $weeklyUsage = [];
            foreach ($attendances as $attendance) {
                $processed++;

                // Skip if no work schedule
                if (!$attendance->employee || !$attendance->employee->workSchedule) {
                    $skipped++;
                    continue;
                }

                // Skip already-approved or rejected records (protect manual approval)
                if (in_array($attendance->overtime_approval_status ?? '', ['approved', 'rejected'])) {
                    $skipped++;
                    continue;
                }

                $schedule = $attendance->employee->workSchedule;

                try {
                    $attendanceDate = Carbon::parse($attendance->attendance_date);
                    $weekKey = $attendance->employee_id . '|' . $attendanceDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
                    $currentWeeklyUsed = $weeklyUsage[$weekKey] ?? 0;

                    // Parse check-out time
                    $checkOutTimeStr = $attendance->check_out;

                    if ($checkOutTimeStr instanceof \Carbon\Carbon) {
                        $checkOutTime = Carbon::parse($attendanceDate->format('Y-m-d') . ' ' . $checkOutTimeStr->format('H:i:s'));
                    } else {
                        $checkOutTime = Carbon::parse($attendanceDate->format('Y-m-d') . ' ' . $checkOutTimeStr);
                    }

                    $checkInTime = Carbon::parse($attendanceDate->format('Y-m-d') . ' ' . ($attendance->check_in instanceof Carbon ? $attendance->check_in->format('H:i:s') : $attendance->check_in));
                    $calculator = app(\App\Services\OvertimeCalculator::class);
                    $overtimeMinutes = $calculator->calculate(
                        $attendance,
                        $attendanceDate,
                        $checkInTime,
                        $checkOutTime,
                        $schedule,
                        $attendance->employee->isEligibleForWeekdayOvertime(),
                        $currentWeeklyUsed
                    );
                    $overtimeCategory = $calculator->categoryForMinutes($overtimeMinutes);

                    // Update if different from current value
                    if ($attendance->overtime_minutes != $overtimeMinutes || $attendance->overtime_category !== $overtimeCategory) {
                        $attendance->overtime_minutes = $overtimeMinutes;
                        $attendance->overtime_category = $overtimeCategory;
                        $attendance->save();
                        $updated++;
                        $weeklyUsage[$weekKey] = $currentWeeklyUsed + $overtimeMinutes;
                    } else {
                        $weeklyUsage[$weekKey] = $currentWeeklyUsed + $overtimeMinutes;
                    }
                } catch (\Exception $e) {
                    $skipped++;
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Berhasil menghitung ulang lembur',
                'data' => [
                    'total_processed' => $processed,
                    'updated' => $updated,
                    'skipped' => $skipped,
                    'no_changes' => $processed - $updated - $skipped
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghitung ulang lembur: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send alpha notification to a single employee
     */
    public function sendAlphaNotification($id)
    {
        try {
            $attendance = Attendance::with(['employee.department'])->findOrFail($id);

            if ($attendance->status !== 'alpha') {
                return response()->json([
                    'success' => false,
                    'message' => 'Status absensi bukan Alpha'
                ], 400);
            }

            $whatsappService = new \App\Services\WhatsAppService();
            $waSent = $whatsappService->sendAlphaNotification($attendance);

            $emailQueued = false;
            $setting = WhatsAppSetting::first();
            $isAlphaEmailEnabled = $setting ? (bool) ($setting->notify_alpha_email ?? true) : true;
            $emailAddress = trim((string) ($attendance->employee->email ?? ''));

            if ($isAlphaEmailEnabled && !empty($emailAddress)) {
                SendAlphaNotificationEmailJob::dispatch((int) $attendance->id);
                $emailQueued = true;
            }

            if ($waSent || $emailQueued) {
                $channels = [];
                if ($waSent) {
                    $channels[] = 'WhatsApp';
                }
                if ($emailQueued) {
                    $channels[] = 'Email';
                }

                $channelText = implode(' + ', $channels);

                return response()->json([
                    'success' => true,
                    'message' => 'Notifikasi Alpha berhasil diproses via ' . $channelText . ' untuk ' . $attendance->employee->name,
                    'data' => [
                        'wa_sent' => (bool) $waSent,
                        'email_queued' => (bool) $emailQueued,
                    ],
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim notifikasi. Pastikan WhatsApp aktif/nomor terdaftar atau email karyawan tersedia.'
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send bulk alpha notifications
     */
    public function sendBulkAlphaNotifications(Request $request)
    {
        try {
            $dateFrom = $request->get('date_from', now()->format('Y-m-d'));
            $dateTo = $request->get('date_to', now()->format('Y-m-d'));
            $department = $request->get('department');

            $whatsappService = new \App\Services\WhatsAppService();
            $result = $whatsappService->sendBulkAlphaNotifications($dateFrom, $dateTo, $department);

            $setting = WhatsAppSetting::first();
            $isAlphaEmailEnabled = $setting ? (bool) ($setting->notify_alpha_email ?? true) : true;

            if (!$isAlphaEmailEnabled) {
                $result['email_queued'] = 0;
                $result['email_skipped'] = 0;
                $result['email_failed'] = 0;

                return response()->json([
                    'success' => true,
                    'message' => "Notifikasi Alpha diproses. WhatsApp terkirim: {$result['sent']}, WA gagal: {$result['failed']}, WA dilewati: {$result['skipped']}. Email alpha dinonaktifkan di pengaturan.",
                    'data' => $result
                ]);
            }

            $emailQuery = Attendance::with(['employee.department'])
                ->where('status', 'alpha')
                ->whereBetween('attendance_date', [$dateFrom, $dateTo]);

            if (!empty($department)) {
                $emailQuery->whereHas('employee', function ($q) use ($department) {
                    $q->where('department_id', $department);
                });
            }

            $emailAttendances = $emailQuery->get();

            $emailQueued = 0;
            $emailSkipped = 0;
            $emailFailed = 0;
            $emailIndex = 0;

            foreach ($emailAttendances as $attendance) {
                $emailAddress = trim((string) ($attendance->employee->email ?? ''));

                if (empty($emailAddress)) {
                    $emailSkipped++;
                    continue;
                }

                try {
                    SendAlphaNotificationEmailJob::dispatch((int) $attendance->id)
                        ->delay(now()->addSeconds($emailIndex * 2));
                    $emailQueued++;
                    $emailIndex++;
                } catch (\Throwable $dispatchError) {
                    $emailFailed++;
                    Log::warning('Failed to dispatch alpha email notification job', [
                        'attendance_id' => $attendance->id,
                        'employee_id' => $attendance->employee_id,
                        'error' => $dispatchError->getMessage(),
                    ]);
                }
            }

            $result['email_queued'] = $emailQueued;
            $result['email_skipped'] = $emailSkipped;
            $result['email_failed'] = $emailFailed;

            return response()->json([
                'success' => true,
                'message' => "Notifikasi Alpha diproses. WhatsApp terkirim: {$result['sent']}, WA gagal: {$result['failed']}, WA dilewati: {$result['skipped']}. Email dijadwalkan: {$emailQueued}, Email dilewati: {$emailSkipped}.",
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim notifikasi: ' . $e->getMessage()
            ], 500);
        }
    }
}
