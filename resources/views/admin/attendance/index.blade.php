@extends('layouts.app')
@section('title', 'Daftar Absensi Karyawan')

@section('content')
    @php
        $isViewer  = Auth::user()->role === 'viewer';
        $isManager = Auth::user()->role === 'manager';
        // Status yang boleh menampilkan jam & foto check-in/out (alpha/izin/sakit/cuti dll tidak).
        $photoStatuses = ['hadir', 'terlambat', 'lembur'];
    @endphp
    <div class="container-xxl flex-grow-1 container-p-y">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0">
                <span class="text-muted fw-light">Absensi /</span> Daftar Absensi
            </h4>

        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="avatar flex-shrink-0 me-3">
                                <span class="avatar-initial rounded bg-label-primary">
                                    <i class='bx bx-calendar-check bx-sm'></i>
                                </span>
                            </div>
                            <div>
                                <small class="text-muted d-block">Total Absensi</small>
                                <h4 class="mb-0">{{ $stats['total'] }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="avatar flex-shrink-0 me-3">
                                <span class="avatar-initial rounded bg-label-success">
                                    <i class='bx bx-check-circle bx-sm'></i>
                                </span>
                            </div>
                            <div>
                                <small class="text-muted d-block">Hadir</small>
                                <h4 class="mb-0">{{ $stats['hadir'] }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="avatar flex-shrink-0 me-3">
                                <span class="avatar-initial rounded bg-label-warning">
                                    <i class='bx bx-time bx-sm'></i>
                                </span>
                            </div>
                            <div>
                                <small class="text-muted d-block">Terlambat</small>
                                <h4 class="mb-0">{{ $stats['terlambat'] }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="avatar flex-shrink-0 me-3">
                                <span class="avatar-initial rounded bg-label-danger">
                                    <i class='bx bx-x-circle bx-sm'></i>
                                </span>
                            </div>
                            <div>
                                <small class="text-muted d-block">Alpha</small>
                                <h4 class="mb-0">{{ $stats['alpha'] }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Table Card -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Filter & Pencarian</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.attendance.index') }}" id="filterForm">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Tanggal Dari</label>
                            <input type="date" class="form-control" name="date_from"
                                value="{{ request('date_from', $dateFrom) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tanggal Sampai</label>
                            <input type="date" class="form-control" name="date_to"
                                value="{{ request('date_to', $dateTo) }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="">Semua Status</option>
                                <option value="hadir" {{ request('status') == 'hadir' ? 'selected' : '' }}>Hadir</option>
                                <option value="skorsing" {{ request('status') == 'skorsing' ? 'selected' : '' }}>Skorsing</option>
                                <option value="terlambat" {{ request('status') == 'terlambat' ? 'selected' : '' }}>Terlambat
                                </option>
                                <option value="lembur" {{ request('status') == 'lembur' ? 'selected' : '' }}>Lembur</option>
                                <option value="cuti_menikah" {{ request('status') == 'cuti_menikah' ? 'selected' : '' }}>Cuti Menikah</option>
                                <option value="cuti_duka" {{ request('status') == 'cuti_duka' ? 'selected' : '' }}>Cuti Duka</option>
                                <option value="cuti_hamil" {{ request('status') == 'cuti_hamil' ? 'selected' : '' }}>Cuti Hamil</option>
                                <option value="cuti_istri_melahirkan" {{ request('status') == 'cuti_istri_melahirkan' ? 'selected' : '' }}>Cuti Istri Melahirkan</option>
                                <option value="cuti_tahunan" {{ request('status') == 'cuti_tahunan' ? 'selected' : '' }}>Cuti Tahunan</option>
                                <option value="cuti_keguguran" {{ request('status') == 'cuti_keguguran' ? 'selected' : '' }}>Cuti Keguguran</option>
                                <option value="cuti_baptis_anak" {{ request('status') == 'cuti_baptis_anak' ? 'selected' : '' }}>Cuti Baptis Anak</option>
                                <option value="cuti_khitanan_anak" {{ request('status') == 'cuti_khitanan_anak' ? 'selected' : '' }}>Cuti Khitanan Anak</option>
                                <option value="cuti_menikahkan_anak" {{ request('status') == 'cuti_menikahkan_anak' ? 'selected' : '' }}>Cuti Menikahkan Anak</option>
                                <option value="cuti_nasional" {{ request('status') == 'cuti_nasional' ? 'selected' : '' }}>Cuti Nasional</option>
                                <option value="cuti" {{ request('status') == 'cuti' ? 'selected' : '' }}>Cuti</option>
                                <option value="cuti_tahunan" {{ request('status') == 'cuti_tahunan' ? 'selected' : '' }}>Cuti Tahunan</option>
                                <option value="cuti_khusus" {{ request('status') == 'cuti_khusus' ? 'selected' : '' }}>Cuti Khusus</option>
                                <option value="cuti_bersama" {{ request('status') == 'cuti_bersama' ? 'selected' : '' }}>Cuti Bersama</option>
                                <option value="izin" {{ request('status') == 'izin' ? 'selected' : '' }}>Izin</option>
                                <option value="sakit" {{ request('status') == 'sakit' ? 'selected' : '' }}>Sakit</option>
                                <option value="off" {{ request('status') == 'off' ? 'selected' : '' }}>Off</option>
                                <option value="libur" {{ request('status') == 'libur' ? 'selected' : '' }}>Libur</option>
                                <option value="alpha" {{ request('status') == 'alpha' ? 'selected' : '' }}>Alpha</option>
                                <option value="dinas_luar" {{ request('status') == 'dinas_luar' ? 'selected' : '' }}>Dinas Luar</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Cari</label>
                            <input type="text" class="form-control" name="search" placeholder="NIP atau Nama"
                                value="{{ request('search') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Departemen</label>
                            <select class="form-select" name="department" id="filterDepartment">
                                <option value="">Semua Departemen</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}"
                                        {{ request('department') == $dept->id ? 'selected' : '' }}>
                                        {{ $dept->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Sub Departemen</label>
                            <select class="form-select" name="sub_department" id="filterSubDepartment">
                                <option value="">Semua Sub Departemen</option>
                                @foreach ($subDepartments as $subDept)
                                    <option value="{{ $subDept->id }}"
                                        {{ request('sub_department') == $subDept->id ? 'selected' : '' }}>
                                        {{ $subDept->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class='bx bx-filter-alt me-1'></i> Filter
                            </button>
                            <a href="{{ route('admin.attendance.index') }}" class="btn btn-secondary">
                                <i class='bx bx-reset me-1'></i> Reset
                            </a>
                            <button type="button" class="btn btn-success" id="exportBtn">
                                <i class='bx bx-download me-1'></i> Export Excel
                            </button>
                            @if(!$isViewer)
                            <button type="button" class="btn btn-info text-white" data-bs-toggle="modal" data-bs-target="#bulkCheckoutModal">
                                <i class='bx bx-log-out-circle me-1'></i> Bulk Pulang
                            </button>
                            <button type="button" class="btn btn-danger" id="bulkAlphaNotifBtn">
                                <i class='bx bx-bell me-1'></i> Notifikasi Alpha
                            </button>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Attendance Table -->
        <div class="card mt-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="card-title mb-0">Daftar Absensi</h5>
                    @if(!$isViewer)
                    <button type="button" class="btn btn-sm btn-danger" id="bulkDeleteBtn" style="display: none;">
                        <i class='bx bx-trash me-1'></i> Hapus <span id="selectedCount">0</span> Data
                    </button>
                    @endif
                </div>
                <div class="d-flex align-items-center">
                    <label class="me-2 mb-0 text-muted small">Tampilkan:</label>
                    <select class="form-select form-select-sm" id="perPageSelect" style="width: auto; min-width: 80px;">
                        <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                        <option value="all" {{ request('per_page') == 'all' ? 'selected' : '' }}>Semua</option>
                    </select>
                </div>
            </div>
            <div class="card-body">
                <!-- Desktop Table View -->
                <div class="table-responsive d-none d-lg-block">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="40">
                                    <input type="checkbox" class="form-check-input" id="selectAll">
                                </th>
                                <th>No</th>
                                <th>NIP</th>
                                <th>Nama Karyawan</th>
                                <th>Departemen</th>
                                <th>Sub Departemen</th>
                                <th>Tanggal</th>
                                <th>Check In</th>
                                <th>Foto In</th>
                                <th>Check Out</th>
                                <th>Foto Out</th>
                                <th>Status</th>
                                <th>Terlambat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($attendances as $index => $attendance)
                                @if(isset($attendance->is_sunday_placeholder) && $attendance->is_sunday_placeholder)
                                    {{-- Weekend Placeholder Row --}}
                                    <tr class="table-secondary" style="background-color: #f8f9fa;">
                                        <td></td>
                                        <td>{{ $attendances->firstItem() + $index }}</td>
                                        <td><strong>{{ $attendance->employee->employee_code ?? '-' }}</strong></td>
                                        <td>{{ $attendance->employee->name ?? '-' }}</td>
                                        <td>{{ $attendance->employee->department->name ?? '-' }}</td>
                                        <td>{{ $attendance->employee->subDepartment->name ?? '-' }}</td>
                                        <td>
                                            <span class="text-muted">
                                                {{ \Carbon\Carbon::parse($attendance->attendance_date)->locale('id')->translatedFormat('l, d F Y') }}
                                            </span>
                                        </td>
                                        <td><span class="text-muted">-</span></td>
                                        <td><span class="text-muted">-</span></td>
                                        <td><span class="text-muted">-</span></td>
                                        <td><span class="text-muted">-</span></td>
                                        <td>
                                            <span class="badge bg-secondary">HARI {{ strtoupper($attendance->weekend_day ?? 'MINGGU') }}</span>
                                        </td>
                                        <td><span class="text-muted">-</span></td>
                                        <td><span class="text-muted">-</span></td>
                                        <td><span class="text-muted">-</span></td>
                                    </tr>
                                @else
                                    {{-- Normal Attendance Row --}}
                                    <tr>
                                    <td>
                                        <input type="checkbox" class="form-check-input attendance-checkbox" 
                                               value="{{ $attendance->id }}"
                                               data-name="{{ $attendance->employee->name }}"
                                               data-date="{{ \Carbon\Carbon::parse($attendance->attendance_date)->locale('id')->translatedFormat('d F Y') }}">
                                    </td>
                                    <td>{{ $attendances->firstItem() + $index }}</td>
                                    <td><strong>{{ $attendance->employee->employee_code }}</strong></td>
                                    <td>{{ $attendance->employee->name }}</td>
                                    <td>{{ $attendance->employee->department->name ?? '-' }}</td>
                                    <td>{{ $attendance->employee->subDepartment->name ?? '-' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($attendance->attendance_date)->locale('id')->translatedFormat('l, d F Y') }}
                                    </td>
                                    <td>
                                        @if (in_array($attendance->status, $photoStatuses, true) && $attendance->check_in)
                                            <span
                                                class="badge bg-label-success">{{ \Carbon\Carbon::parse($attendance->check_in)->format('H:i') }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if (in_array($attendance->status, $photoStatuses, true) && $attendance->photo_in)
                                            @php
                                                $photoInUrl = (str_starts_with($attendance->photo_in, 'http://') || str_starts_with($attendance->photo_in, 'https://')) 
                                                    ? $attendance->photo_in 
                                                    : Storage::url($attendance->photo_in);
                                            @endphp
                                            <a href="{{ $photoInUrl }}" target="_blank">
                                                <img src="{{ $photoInUrl }}"
                                                    alt="Foto Check In" class="rounded"
                                                    style="width: 40px; height: 40px; object-fit: cover; cursor: pointer;"
                                                    data-bs-toggle="tooltip" title="Klik untuk memperbesar">
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if (in_array($attendance->status, $photoStatuses, true) && $attendance->check_out)
                                            <span
                                                class="badge bg-label-warning">{{ \Carbon\Carbon::parse($attendance->check_out)->format('H:i') }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if (in_array($attendance->status, $photoStatuses, true) && $attendance->photo_out)
                                            @php
                                                $photoOutUrl = (str_starts_with($attendance->photo_out, 'http://') || str_starts_with($attendance->photo_out, 'https://')) 
                                                    ? $attendance->photo_out 
                                                    : Storage::url($attendance->photo_out);
                                            @endphp
                                            <a href="{{ $photoOutUrl }}" target="_blank">
                                                <img src="{{ $photoOutUrl }}"
                                                    alt="Foto Check Out" class="rounded"
                                                    style="width: 40px; height: 40px; object-fit: cover; cursor: pointer;"
                                                    data-bs-toggle="tooltip" title="Klik untuk memperbesar">
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($attendance->status == 'hadir')
                                            <span class="badge bg-success">HADIR</span>
                                        @elseif($attendance->status == 'terlambat')
                                            <span class="badge bg-warning">TERLAMBAT</span>
                                        @elseif($attendance->status == 'lembur')
                                            <span class="badge bg-info">LEMBUR</span>
                                        @elseif($attendance->status == 'cuti')
                                            <span class="badge bg-primary">CUTI</span>
                                        @elseif($attendance->status == 'cuti_umrah')
                                            <span class="badge bg-success">CUTI UMRAH</span>
                                        @elseif($attendance->status == 'cuti_hamil')
                                            <span class="badge bg-info">CUTI HAMIL</span>
                                        @elseif($attendance->status == 'cuti_tahunan')
                                            @php
                                                $annualLeaveDebtBadge = $attendance->employee?->join_date
                                                    && \Carbon\Carbon::parse($attendance->attendance_date)->lt(\Carbon\Carbon::parse($attendance->employee->join_date)->addYear());
                                            @endphp
                                            @if ($annualLeaveDebtBadge)
                                                <span class="badge bg-warning text-dark">HUTANG CUTI</span>
                                            @else
                                                <span class="badge bg-primary">CUTI TAHUNAN</span>
                                            @endif
                                        @elseif($attendance->status == 'cuti_khusus')
                                            <span class="badge bg-primary">CUTI KHUSUS</span>
                                        @elseif($attendance->status == 'cuti_bersama')
                                            <span class="badge bg-info">CUTI BERSAMA</span>
                                        @elseif($attendance->status == 'izin')
                                            <span class="badge bg-info">IZIN</span>
                                        @elseif($attendance->status == 'sakit')
                                            <span class="badge bg-secondary">SAKIT</span>
                                        @elseif($attendance->status == 'off')
                                            <span class="badge bg-secondary">OFF</span>
                                        @elseif($attendance->status == 'libur')
                                            <span class="badge bg-dark">LIBUR</span>
                                        @elseif($attendance->status == 'dinas_luar')
                                            <span class="badge bg-info">DINAS LUAR</span>
                                        @elseif($attendance->status == 'alpha')
                                            <span class="badge bg-danger">ALPHA</span>
                                        @else
                                            <span class="badge bg-dark">{{ strtoupper($attendance->status) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($attendance->status == 'terlambat' && $attendance->late_minutes > 0)
                                            <span class="badge bg-label-warning">{{ $attendance->late_minutes }}
                                                menit</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="dropdown">
                                            <button type="button" class="btn btn-sm btn-icon dropdown-toggle hide-arrow"
                                                data-bs-toggle="dropdown">
                                                <i class="bx bx-dots-vertical-rounded"></i>
                                            </button>
                                            <div class="dropdown-menu">
                                                <a class="dropdown-item detail-btn" href="javascript:void(0);"
                                                    data-id="{{ $attendance->id }}">
                                                    <i class="bx bx-detail me-1"></i> Detail
                                                </a>
                                                @if(!$isViewer)
                                                @if($isManager)
                                                <a class="dropdown-item edit-btn" href="javascript:void(0);"
                                                    data-id="{{ $attendance->id }}">
                                                    <i class="bx bx-edit me-1"></i> Edit Langsung
                                                </a>
                                                @else
                                                <a class="dropdown-item request-edit-btn" href="javascript:void(0);"
                                                    data-id="{{ $attendance->id }}">
                                                    <i class="bx bx-edit-alt me-1"></i> Request Edit
                                                </a>
                                                @endif
                                                <a class="dropdown-item text-danger delete-btn" href="javascript:void(0);"
                                                    data-id="{{ $attendance->id }}"
                                                    data-name="{{ $attendance->employee->name }}"
                                                    data-date="{{ \Carbon\Carbon::parse($attendance->attendance_date)->locale('id')->translatedFormat('d F Y') }}">
                                                    <i class="bx bx-trash me-1"></i> Hapus
                                                </a>
                                                @if($attendance->status == 'alpha')
                                                <div class="dropdown-divider"></div>
                                                <a class="dropdown-item text-warning send-alpha-notif-btn" href="javascript:void(0);"
                                                    data-id="{{ $attendance->id }}"
                                                    data-name="{{ $attendance->employee->name }}">
                                                    <i class="bx bx-bell me-1"></i> Kirim Notifikasi Alpha
                                                </a>
                                                @endif
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="14" class="text-center py-4">
                                        <i class='bx bx-info-circle bx-lg text-muted'></i>
                                        <p class="mt-2 mb-0 text-muted">Tidak ada data absensi</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="d-lg-none">
                    @forelse($attendances as $index => $attendance)
                        @if(isset($attendance->is_sunday_placeholder) && $attendance->is_sunday_placeholder)
                            {{-- Weekend Placeholder Card --}}
                            <div class="card mb-3 shadow-sm" style="background-color: #f8f9fa;">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h6 class="mb-1">{{ $attendance->employee->name ?? '-' }}</h6>
                                            <small class="text-muted">
                                                <i class='bx bx-id-card'></i> {{ $attendance->employee->employee_code ?? '-' }}
                                            </small>
                                        </div>
                                    </div>

                                    <div class="mb-2">
                                        <small class="text-muted d-block mb-1">
                                            <i class='bx bx-buildings'></i> {{ $attendance->employee->department->name ?? '-' }}
                                        </small>
                                        <small class="text-muted d-block mb-1">
                                            <i class='bx bx-briefcase'></i> {{ $attendance->employee->subDepartment->name ?? '-' }}
                                        </small>
                                        <small class="text-muted d-block">
                                            <i class='bx bx-calendar'></i>
                                            {{ \Carbon\Carbon::parse($attendance->attendance_date)->locale('id')->translatedFormat('l, d F Y') }}
                                        </small>
                                    </div>

                                    <div class="text-center py-3">
                                        <span class="badge bg-secondary" style="font-size: 1rem; padding: 0.5rem 1rem;">HARI {{ strtoupper($attendance->weekend_day ?? 'MINGGU') }}</span>
                                    </div>
                                </div>
                            </div>
                        @else
                            {{-- Normal Attendance Card --}}
                            <div class="card mb-3 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="d-flex align-items-start gap-2 flex-grow-1">
                                        @if(!$isViewer)
                                        <input type="checkbox" class="form-check-input attendance-checkbox mt-1" 
                                               value="{{ $attendance->id }}"
                                               data-name="{{ $attendance->employee->name }}"
                                               data-date="{{ \Carbon\Carbon::parse($attendance->attendance_date)->locale('id')->translatedFormat('d F Y') }}">
                                        @endif
                                        <div>
                                            <h6 class="mb-1">{{ $attendance->employee->name }}</h6>
                                            <small class="text-muted">
                                                <i class='bx bx-id-card'></i> {{ $attendance->employee->employee_code }}
                                            </small>
                                        </div>
                                    </div>
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-sm btn-icon dropdown-toggle hide-arrow"
                                            data-bs-toggle="dropdown">
                                            <i class="bx bx-dots-vertical-rounded"></i>
                                        </button>
                                        <div class="dropdown-menu">
                                            <a class="dropdown-item detail-btn" href="javascript:void(0);"
                                                data-id="{{ $attendance->id }}">
                                                <i class="bx bx-detail me-1"></i> Detail
                                            </a>
                                            @if(!$isViewer)
                                            @if($isManager)
                                            <a class="dropdown-item edit-btn" href="javascript:void(0);"
                                                data-id="{{ $attendance->id }}">
                                                <i class="bx bx-edit me-1"></i> Edit Langsung
                                            </a>
                                            @else
                                            <a class="dropdown-item request-edit-btn" href="javascript:void(0);"
                                                data-id="{{ $attendance->id }}">
                                                <i class="bx bx-edit-alt me-1"></i> Request Edit
                                            </a>
                                            @endif
                                            <a class="dropdown-item text-danger delete-btn" href="javascript:void(0);"
                                                data-id="{{ $attendance->id }}"
                                                data-name="{{ $attendance->employee->name }}"
                                                data-date="{{ \Carbon\Carbon::parse($attendance->attendance_date)->locale('id')->translatedFormat('d F Y') }}">
                                                <i class="bx bx-trash me-1"></i> Hapus
                                            </a>
                                            @if($attendance->status == 'alpha')
                                            <div class="dropdown-divider"></div>
                                            <a class="dropdown-item text-warning send-alpha-notif-btn" href="javascript:void(0);"
                                                data-id="{{ $attendance->id }}"
                                                data-name="{{ $attendance->employee->name }}">
                                                <i class="bx bx-bell me-1"></i> Kirim Notifikasi Alpha
                                            </a>
                                            @endif
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-2">
                                    <small class="text-muted d-block mb-1">
                                        <i class='bx bx-buildings'></i> {{ $attendance->employee->department->name ?? '-' }}
                                    </small>
                                    <small class="text-muted d-block mb-1">
                                        <i class='bx bx-briefcase'></i> {{ $attendance->employee->subDepartment->name ?? '-' }}
                                    </small>
                                    <small class="text-muted d-block">
                                        <i class='bx bx-calendar'></i>
                                        {{ \Carbon\Carbon::parse($attendance->attendance_date)->locale('id')->translatedFormat('d F Y') }}
                                    </small>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <div class="border rounded p-2 text-center">
                                            <small class="text-muted d-block">Check In</small>
                                            @if (in_array($attendance->status, $photoStatuses, true) && $attendance->check_in)
                                                <strong
                                                    class="text-success">{{ \Carbon\Carbon::parse($attendance->check_in)->format('H:i') }}</strong>
                                            @else
                                                <strong class="text-muted">-</strong>
                                            @endif
                                            <div class="mt-2">
                                                @if (in_array($attendance->status, $photoStatuses, true) && $attendance->photo_in)
                                                    @php
                                                        $photoInUrl = (str_starts_with($attendance->photo_in, 'http://') || str_starts_with($attendance->photo_in, 'https://')) 
                                                            ? $attendance->photo_in 
                                                            : Storage::url($attendance->photo_in);
                                                    @endphp
                                                    <a href="{{ $photoInUrl }}"
                                                        target="_blank">
                                                        <img src="{{ $photoInUrl }}"
                                                            alt="Foto In" class="rounded"
                                                            style="width: 50px; height: 50px; object-fit: cover;">
                                                    </a>
                                                @else
                                                    <i class='bx bx-image-alt text-muted' style="font-size: 24px;"></i>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="border rounded p-2 text-center">
                                            <small class="text-muted d-block">Check Out</small>
                                            @if (in_array($attendance->status, $photoStatuses, true) && $attendance->check_out)
                                                <strong
                                                    class="text-warning">{{ \Carbon\Carbon::parse($attendance->check_out)->format('H:i') }}</strong>
                                            @else
                                                <strong class="text-muted">-</strong>
                                            @endif
                                            <div class="mt-2">
                                                @if (in_array($attendance->status, $photoStatuses, true) && $attendance->photo_out)
                                                    @php
                                                        $photoOutUrl = (str_starts_with($attendance->photo_out, 'http://') || str_starts_with($attendance->photo_out, 'https://')) 
                                                            ? $attendance->photo_out 
                                                            : Storage::url($attendance->photo_out);
                                                    @endphp
                                                    <a href="{{ $photoOutUrl }}"
                                                        target="_blank">
                                                        <img src="{{ $photoOutUrl }}"
                                                            alt="Foto Out" class="rounded"
                                                            style="width: 50px; height: 50px; object-fit: cover;">
                                                    </a>
                                                @else
                                                    <i class='bx bx-image-alt text-muted' style="font-size: 24px;"></i>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        @if ($attendance->status == 'hadir')
                                            <span class="badge bg-success">HADIR</span>
                                        @elseif($attendance->status == 'terlambat')
                                            <span class="badge bg-warning">TERLAMBAT</span>
                                        @elseif($attendance->status == 'lembur')
                                            <span class="badge bg-info">LEMBUR</span>
                                        @elseif($attendance->status == 'cuti')
                                            <span class="badge bg-primary">CUTI</span>
                                        @elseif($attendance->status == 'cuti_umrah')
                                            <span class="badge bg-success">CUTI UMRAH</span>
                                        @elseif($attendance->status == 'cuti_hamil')
                                            <span class="badge bg-info">CUTI HAMIL</span>
                                        @elseif($attendance->status == 'cuti_tahunan')
                                            @php
                                                $annualLeaveDebtBadge = $attendance->employee?->join_date
                                                    && \Carbon\Carbon::parse($attendance->attendance_date)->lt(\Carbon\Carbon::parse($attendance->employee->join_date)->addYear());
                                            @endphp
                                            @if ($annualLeaveDebtBadge)
                                                <span class="badge bg-warning text-dark">HUTANG CUTI</span>
                                            @else
                                                <span class="badge bg-primary">CUTI TAHUNAN</span>
                                            @endif
                                        @elseif($attendance->status == 'cuti_khusus')
                                            <span class="badge bg-primary">CUTI KHUSUS</span>
                                        @elseif($attendance->status == 'cuti_bersama')
                                            <span class="badge bg-info">CUTI BERSAMA</span>
                                        @elseif($attendance->status == 'izin')
                                            <span class="badge bg-info">IZIN</span>
                                        @elseif($attendance->status == 'sakit')
                                            <span class="badge bg-secondary">SAKIT</span>
                                        @elseif($attendance->status == 'off')
                                            <span class="badge bg-secondary">OFF</span>
                                        @elseif($attendance->status == 'libur')
                                            <span class="badge bg-dark">LIBUR</span>
                                        @elseif($attendance->status == 'dinas_luar')
                                            <span class="badge bg-info">DINAS LUAR</span>
                                        @elseif($attendance->status == 'alpha')
                                            <span class="badge bg-danger">ALPHA</span>
                                        @else
                                            <span class="badge bg-dark">{{ strtoupper($attendance->status) }}</span>
                                        @endif
                                    </div>
                                    <div>
                                        @if ($attendance->status == 'terlambat' && $attendance->late_minutes > 0)
                                            <span class="badge bg-label-warning">
                                                <i class='bx bx-time'></i> {{ $attendance->late_minutes }} menit
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif
                    @empty
                        <div class="text-center py-5">
                            <i class='bx bx-info-circle' style="font-size: 48px; color: #ccc;"></i>
                            <p class="mt-2 mb-0 text-muted">Tidak ada data absensi</p>
                        </div>
                    @endforelse
                </div>

                <!-- Pagination -->
                <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap">
                    <div class="mb-2 mb-md-0">
                        <span class="text-muted">
                            Menampilkan {{ $attendances->firstItem() ?? 0 }} - {{ $attendances->lastItem() ?? 0 }}
                            dari {{ $attendances->total() }} data
                        </span>
                    </div>
                    <div>
                        {{ $attendances->onEachSide(1)->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bulk Check-Out Modal -->
    <div class="modal fade" id="bulkCheckoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class='bx bx-log-out-circle me-1 text-info'></i> Proses Pulang dari Fingerspot
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info shadow-none border mb-3">
                        <strong><i class='bx bx-info-circle'></i> Cara Kerja:</strong> 
                        <ul class="mb-0 mt-2">
                            <li>Mencari karyawan dengan status <strong>hadir/terlambat</strong> pada tanggal tertentu</li>
                            <li>Hanya karyawan yang <strong>jam pulangnya masih kosong</strong> yang diproses</li>
                            <li>Mengambil jam pulang dari <strong>fingerspot logs</strong> yang di-skip (scan >= 11:30)</li>
                            <li>Karyawan tanpa log fingerspot <strong>dilewati</strong> (tidak diubah)</li>
                        </ul>
                        <small class="text-muted">Berguna untuk hari setengah hari / pulang lebih awal atau reprocess ulang.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="bulk_checkout_date"
                            value="{{ date('Y-m-d') }}" required>
                        <small class="text-muted">Sistem akan cari fingerspot logs yang di-skip (scan >= 11:30) pada tanggal ini.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Filter Aktif</label>
                        <div id="bulk_checkout_filters" class="d-flex flex-wrap gap-1"></div>
                        <small class="text-muted">Hanya karyawan yang sesuai filter halaman (cari/status/departemen/sub departemen) yang diproses.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan <small class="text-muted">(opsional)</small></label>
                        <input type="text" class="form-control" id="bulk_checkout_notes"
                            placeholder="mis. Setengah hari - event kantor">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-info text-white" id="saveBulkCheckout">
                        <i class='bx bx-refresh me-1'></i> Proses dari Fingerspot
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Detail Modal -->
    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Absensi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="detailContent">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Absensi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form id="editForm"><div class="modal-body">
                <input type="hidden" id="edit_id" name="id">
                <div class="mb-3"><label class="form-label">Karyawan</label><input type="text" class="form-control" id="edit_employee_name" readonly></div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label">Tanggal Absensi <span class="text-danger">*</span></label><input type="date" class="form-control" id="edit_attendance_date" name="attendance_date" required></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="edit_status" name="status" required>
                            <option value="hadir">Hadir</option><option value="skorsing">Skorsing</option><option value="terlambat">Terlambat</option><option value="izin">Izin</option><option value="sakit">Sakit</option><option value="alpha">Alpha</option><option value="dinas_luar">Dinas Luar</option>
                            <option value="cuti">Cuti</option><option value="cuti_tahunan">Cuti Tahunan</option><option value="cuti_umrah">Cuti Umrah</option><option value="cuti_hamil">Cuti Hamil</option><option value="cuti_menikah">Cuti Menikah</option><option value="cuti_duka">Cuti Duka</option><option value="cuti_istri_melahirkan">Cuti Istri Melahirkan</option><option value="cuti_keguguran">Cuti Keguguran</option><option value="cuti_baptis_anak">Cuti Baptis Anak</option><option value="cuti_khitanan_anak">Cuti Khitanan Anak</option><option value="cuti_menikahkan_anak">Cuti Menikahkan Anak</option><option value="cuti_nasional">Cuti Nasional</option><option value="cuti_khusus">Cuti Khusus</option><option value="cuti_bersama">Cuti Bersama</option><option value="lembur">Lembur</option><option value="off">Off</option><option value="libur">Libur</option>
                        </select>
                    </div>
                </div>
                <div class="row" id="edit_time_section"><div class="col-md-6 mb-3"><label class="form-label">Check In</label><input type="time" class="form-control" id="edit_check_in" name="check_in"></div><div class="col-md-6 mb-3"><label class="form-label">Check Out</label><input type="time" class="form-control" id="edit_check_out" name="check_out"></div></div>
                <div class="mb-3" id="edit_late_minutes_section" style="display:none"><label class="form-label">Menit Terlambat</label><input type="number" class="form-control" id="edit_late_minutes" name="late_minutes" min="0" readonly></div>
                <div class="mb-3"><label class="form-label">Catatan</label><textarea class="form-control" id="edit_notes" name="notes" rows="3"></textarea></div>
            </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="saveEditBtn">Simpan Perubahan</button></div></form>
        </div></div>
    </div>

    <!-- Request Attendance Edit Modal -->
    <div class="modal fade" id="requestEditModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Ajukan Perubahan Absensi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form id="requestEditForm" method="POST">@csrf<div class="modal-body">
            <input type="hidden" id="req_attendance_id" name="attendance_id">
            <div class="mb-3"><label class="form-label">Karyawan</label><input type="text" class="form-control" id="req_employee_name" readonly></div>
            <div class="row"><div class="col-md-6 mb-3"><label class="form-label">Tanggal Absensi Baru <span class="text-danger">*</span></label><input type="date" class="form-control" id="req_attendance_date" name="new_attendance_date" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Status Baru <span class="text-danger">*</span></label><select class="form-select" id="req_status" name="new_status" required>
                <option value="hadir">Hadir</option><option value="skorsing">Skorsing</option><option value="terlambat">Terlambat</option><option value="izin">Izin</option><option value="sakit">Sakit</option><option value="alpha">Alpha</option><option value="dinas_luar">Dinas Luar</option><option value="cuti">Cuti</option><option value="cuti_tahunan">Cuti Tahunan</option><option value="cuti_umrah">Cuti Umrah</option><option value="cuti_hamil">Cuti Hamil</option><option value="cuti_menikah">Cuti Menikah</option><option value="cuti_duka">Cuti Duka</option><option value="cuti_istri_melahirkan">Cuti Istri Melahirkan</option><option value="cuti_keguguran">Cuti Keguguran</option><option value="cuti_baptis_anak">Cuti Baptis Anak</option><option value="cuti_khitanan_anak">Cuti Khitanan Anak</option><option value="cuti_menikahkan_anak">Cuti Menikahkan Anak</option><option value="cuti_nasional">Cuti Nasional</option><option value="cuti_khusus">Cuti Khusus</option><option value="cuti_bersama">Cuti Bersama</option><option value="lembur">Lembur</option><option value="off">Off</option><option value="libur">Libur</option>
            </select></div></div>
            <div class="row" id="req_time_section"><div class="col-md-6 mb-3"><label class="form-label">Check In Baru</label><input type="time" class="form-control" id="req_check_in" name="new_check_in"></div><div class="col-md-6 mb-3"><label class="form-label">Check Out Baru</label><input type="time" class="form-control" id="req_check_out" name="new_check_out"></div></div>
            <div class="mb-3" id="req_late_minutes_section" style="display:none"><label class="form-label">Menit Terlambat</label><input type="number" class="form-control" id="req_late_minutes" readonly></div>
            <div class="mb-3"><label class="form-label fw-semibold">Alasan Perubahan <span class="text-danger">*</span></label><textarea class="form-control" id="req_reason" name="reason" rows="3" required></textarea><small class="text-muted">Wajib diisi agar manager dapat mengevaluasi request ini.</small></div>
        </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-warning text-dark fw-semibold" id="saveRequestEditBtn">Kirim Request</button></div></form>
    </div></div></div>
    <!-- Bulk Alpha Notification Modal -->
    <div class="modal fade" id="bulkAlphaNotifModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class='bx bx-bell me-1'></i> Kirim Notifikasi Alpha via WhatsApp & Email
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning shadow-none border mb-3">
                        <strong><i class='bx bx-info-circle'></i> Informasi:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Mengirim notifikasi WhatsApp dan Email ke <strong>semua karyawan yang Alpha</strong> pada rentang tanggal yang dipilih</li>
                            <li>Karyawan akan menerima pesan berisi tanggal alpha dan total alpha bulan ini</li>
                            <li>Karyawan dapat segera menghubungi HRD jika terjadi kesalahan data</li>
                            <li class="text-danger"><strong>⚠️ Membutuhkan WhatsApp Gateway aktif untuk kanal WA</strong></li>
                        </ul>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal Dari <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="alpha_notif_date_from"
                                value="{{ request('date_from', $dateFrom) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal Sampai <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="alpha_notif_date_to"
                                value="{{ request('date_to', $dateTo) }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Departemen <small class="text-muted">(opsional, kosongkan untuk semua)</small></label>
                            <select class="form-select" id="alpha_notif_department">
                                <option value="">Semua Departemen</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ request('department') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="sendBulkAlphaNotifBtn">
                        <i class='bx bx-send me-1'></i> Kirim Notifikasi
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            /* Card Header */
            .card-header {
                background-color: #fff;
                border-bottom: 1px solid #d9dee3;
                padding: 1rem 1.5rem;
            }

            .card-header .card-title {
                font-size: 1.125rem;
                font-weight: 500;
                color: #566a7f;
            }

            /* Modal Positioning Fix */
            .modal {
                padding-right: 0 !important;
            }

            .modal-dialog {
                margin: 1.75rem auto;
            }

            .modal.fade .modal-dialog {
                transition: transform 0.3s ease-out;
            }

            .modal-backdrop {
                position: fixed;
                top: 0;
                left: 0;
                z-index: 1040;
                width: 100vw;
                height: 100vh;
            }

            /* Prevent body shift when modal opens */
            body.modal-open {
                overflow: hidden;
                padding-right: 0 !important;
            }

            /* Pagination Styles */
            .pagination {
                margin-bottom: 0;
                flex-wrap: wrap;
                gap: 0.25rem;
            }

            .pagination .page-item {
                margin: 0 2px;
            }

            .pagination .page-link {
                padding: 0.375rem 0.75rem;
                font-size: 0.875rem;
                border-radius: 0.375rem;
                min-width: 38px;
                text-align: center;
            }

            .pagination .page-item.active .page-link {
                z-index: 3;
                color: #fff;
                background-color: #696cff;
                border-color: #696cff;
            }

            .pagination .page-item.disabled .page-link {
                pointer-events: none;
                opacity: 0.5;
            }

            /* Per Page Selector */
            #perPageSelect {
                cursor: pointer;
                border-color: #d9dee3;
            }

            #perPageSelect:hover {
                border-color: #696cff;
            }

            #perPageSelect:focus {
                border-color: #696cff;
                box-shadow: 0 0 0 0.2rem rgba(105, 108, 255, 0.25);
            }

            /* Mobile Responsive */
            @media (max-width: 576px) {
                .card-header {
                    flex-direction: column;
                    align-items: flex-start !important;
                    gap: 0.75rem;
                }

                .card-header .card-title {
                    margin-bottom: 0.5rem;
                }

                .pagination .page-link {
                    padding: 0.25rem 0.5rem;
                    font-size: 0.75rem;
                    min-width: 32px;
                }

                .pagination {
                    gap: 0.1rem;
                }

                .pagination .page-item {
                    margin: 0 1px;
                }

                #perPageSelect {
                    font-size: 0.813rem;
                }
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            // Initialize tooltips
            $(document).ready(function() {
                var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl);
                });
            });

            // Dynamic Sub Department filter based on Department selection
            $('#filterDepartment').on('change', function() {
                const departmentId = $(this).val();
                const $subDeptSelect = $('#filterSubDepartment');
                
                // Reset sub department dropdown
                $subDeptSelect.html('<option value="">Semua Sub Departemen</option>');
                
                if (departmentId) {
                    // Fetch sub departments for selected department
                    $.ajax({
                        url: '/api/sub-departments/by-department/' + departmentId,
                        method: 'GET',
                        success: function(response) {
                            if (response.success && response.data) {
                                response.data.forEach(function(subDept) {
                                    $subDeptSelect.append(
                                        '<option value="' + subDept.id + '">' + subDept.name + '</option>'
                                    );
                                });
                            }
                        },
                        error: function() {
                            console.error('Gagal memuat data sub departemen');
                        }
                    });
                }
            });

            // Per page selector
            $('#perPageSelect').on('change', function() {
                const perPage = $(this).val();
                const url = new URL(window.location.href);

                // Update or add per_page parameter
                url.searchParams.set('per_page', perPage);

                // Reset to page 1 when changing per_page
                url.searchParams.delete('page');

                // Redirect to new URL
                window.location.href = url.toString();
            });

            // Export Excel
            $('#exportBtn').on('click', function() {
                const params = new URLSearchParams(window.location.search);
                window.location.href = '{{ route('admin.attendance.export') }}?' + params.toString();
            });

            // Detail attendance
            $('.detail-btn').on('click', function() {
                const id = $(this).data('id');
                const modal = new bootstrap.Modal(document.getElementById('detailModal'));

                $('#detailContent').html(`
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                `);

                modal.show();

                $.ajax({
                    url: `/api/admin/attendance/${id}/detail`,
                    method: 'GET',
                    success: function(response) {
                        const data = response.data;
                        const emp = data.employee;
                        const schedule = emp.work_schedule;

                        $('#detailContent').html(`
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="mb-3">Informasi Karyawan</h6>
                                    <table class="table table-sm">
                                        <tr>
                                            <th width="40%">NIP</th>
                                            <td>${emp.employee_code}</td>
                                        </tr>
                                        <tr>
                                            <th>Nama</th>
                                            <td>${emp.name}</td>
                                        </tr>
                                        <tr>
                                            <th>Departemen</th>
                                            <td>${emp.department.name}</td>
                                        </tr>
                                        <tr>
                                            <th>Jabatan</th>
                                            <td>${emp.position.name}</td>
                                        </tr>
                                        <tr>
                                            <th>Jenis Shift</th>
                                            <td>${schedule ? schedule.name : '-'}</td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="mb-3">Detail Absensi</h6>
                                    <table class="table table-sm">
                                        <tr>
                                            <th width="40%">Tanggal</th>
                                            <td>${new Date(data.attendance_date).toLocaleDateString('id-ID', {weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'})}</td>
                                        </tr>
                                        <tr>
                                            <th>Jam Masuk</th>
                                            <td>${schedule ? schedule.start_time : '-'}</td>
                                        </tr>
                                        <tr>
                                            <th>Jam Pulang</th>
                                            <td>${schedule ? schedule.end_time : '-'}</td>
                                        </tr>
                                        <tr>
                                            <th>Check In</th>
                                            <td><span class="badge bg-label-success">${data.check_in || '-'}</span></td>
                                        </tr>
                                        <tr>
                                            <th>Check Out</th>
                                            <td><span class="badge bg-label-warning">${data.check_out || '-'}</span></td>
                                        </tr>
                                        <tr>
                                            <th>Status</th>
                                            <td>
                                                ${data.status === 'hadir' ? '<span class="badge bg-success">HADIR</span>' : ''}
                                                ${data.status === 'terlambat' ? '<span class="badge bg-warning">TERLAMBAT</span>' : ''}
                                                ${data.status === 'lembur' ? '<span class="badge bg-info">LEMBUR</span>' : ''}
                                                ${data.status === 'cuti' ? '<span class="badge bg-primary">CUTI</span>' : ''}
                                                ${data.status === 'cuti_umrah' ? '<span class="badge bg-success">CUTI UMRAH</span>' : ''}
                                                ${data.status === 'cuti_hamil' ? '<span class="badge bg-info">CUTI HAMIL</span>' : ''}
                                                ${data.status === 'cuti_tahunan' ? '<span class="badge bg-primary">CUTI TAHUNAN</span>' : ''}
                                                ${data.status === 'cuti_khusus' ? '<span class="badge bg-primary">CUTI KHUSUS</span>' : ''}
                                                ${data.status === 'cuti_bersama' ? '<span class="badge bg-info">CUTI BERSAMA</span>' : ''}
                                                ${data.status === 'izin' ? '<span class="badge bg-info">IZIN</span>' : ''}
                                                ${data.status === 'sakit' ? '<span class="badge bg-secondary">SAKIT</span>' : ''}
                                                ${data.status === 'off' ? '<span class="badge bg-secondary">OFF</span>' : ''}
                                                ${data.status === 'libur' ? '<span class="badge bg-dark">LIBUR</span>' : ''}
                                                ${data.status === 'alpha' ? '<span class="badge bg-danger">ALPHA</span>' : ''}
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Terlambat</th>
                                            <td>${data.status === 'terlambat' && data.late_minutes > 0 ? data.late_minutes + ' menit' : '-'}</td>
                                        </tr>
                                    </table>
                                    ${data.notes ? `
                                                                                                                                                <div class="alert alert-info mt-3 mb-0">
                                                                                                                                                    <strong>Catatan:</strong><br>${data.notes}
                                                                                                                                                </div>
                                                                                                                                            ` : ''}
                                </div>
                            </div>

                            <hr class="my-4">

                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="mb-3">Foto Check In</h6>
                                    ${['hadir','terlambat','lembur'].includes(data.status) && data.photo_in ? (() => {
                                        const photoIn = String(data.photo_in);
                                        const isExternal = photoIn.startsWith('http://') || photoIn.startsWith('https://');
                                        const photoUrl = isExternal ? photoIn : STORAGE_BASE_URL + photoIn;
                                        return `
                                            <div class="text-center">
                                                <a href="${photoUrl}" target="_blank">
                                                    <img src="${photoUrl}"
                                                         alt="Foto Check In"
                                                         class="img-fluid rounded border"
                                                         style="max-height: 300px; cursor: pointer;"
                                                         referrerpolicy="no-referrer"
                                                         onerror="this.onerror=null; this.style.display='none'; this.parentElement.nextElementSibling.style.display='block';">
                                                </a>
                                                <div style="display:none;" class="text-muted mt-2">
                                                    <i class="bx bx-error-circle bx-lg"></i>
                                                    <p>Foto tidak dapat dimuat</p>
                                                    <small><a href="${photoUrl}" target="_blank">Buka di tab baru</a></small>
                                                </div>
                                                <p class="text-muted mt-2 mb-0">
                                                    <small><i class='bx bx-time-five'></i> ${data.check_in || '-'}</small>
                                                </p>
                                            </div>
                                        `;
                                    })() : `
                                        <div class="text-center py-4">
                                            <i class='bx bx-image-add bx-lg text-muted'></i>
                                            <p class="text-muted mt-2 mb-0">Tidak ada foto check in</p>
                                        </div>
                                    `}
                                </div>
                                <div class="col-md-6">
                                    <h6 class="mb-3">Foto Check Out</h6>
                                    ${['hadir','terlambat','lembur'].includes(data.status) && data.photo_out ? (() => {
                                        const photoOut = String(data.photo_out);
                                        const isExternal = photoOut.startsWith('http://') || photoOut.startsWith('https://');
                                        const photoUrl = isExternal ? photoOut : STORAGE_BASE_URL + photoOut;
                                        return `
                                            <div class="text-center">
                                                <a href="${photoUrl}" target="_blank">
                                                    <img src="${photoUrl}"
                                                         alt="Foto Check Out"
                                                         class="img-fluid rounded border"
                                                         style="max-height: 300px; cursor: pointer;"
                                                         referrerpolicy="no-referrer"
                                                         onerror="this.onerror=null; this.style.display='none'; this.parentElement.nextElementSibling.style.display='block';">
                                                </a>
                                                <div style="display:none;" class="text-muted mt-2">
                                                    <i class="bx bx-error-circle bx-lg"></i>
                                                    <p>Foto tidak dapat dimuat</p>
                                                    <small><a href="${photoUrl}" target="_blank">Buka di tab baru</a></small>
                                                </div>
                                                <p class="text-muted mt-2 mb-0">
                                                    <small><i class='bx bx-time-five'></i> ${data.check_out || '-'}</small>
                                                </p>
                                            </div>
                                        `;
                                    })() : `
                                        <div class="text-center py-4">
                                            <i class='bx bx-image-add bx-lg text-muted'></i>
                                            <p class="text-muted mt-2 mb-0">Tidak ada foto check out</p>
                                        </div>
                                    `}
                                </div>
                            </div>
                        `);
                    },
                    error: function() {
                        $('#detailContent').html(`
                            <div class="alert alert-danger">
                                Gagal memuat detail absensi
                            </div>
                        `);
                    }
                });
            });

            // Edit attendance
            $(document).on('click', '.edit-btn', function() {
                const id = $(this).data('id');
                const modal = new bootstrap.Modal(document.getElementById('editModal'));

                // Load attendance data
                $.ajax({
                    url: `/api/admin/attendance/${id}/detail`,
                    method: 'GET',
                    success: function(response) {
                        const data = response.data;
                        const emp = data.employee;

                        // Parse date - simple string extraction without Date object
                        let attendanceDate = '';
                        if (data.attendance_date) {
                            const dateStr = String(data.attendance_date);

                            // Method 1: Direct regex extraction (no timezone issues)
                            const match = dateStr.match(/(\d{4})-(\d{2})-(\d{2})/);
                            if (match) {
                                attendanceDate = `${match[1]}-${match[2]}-${match[3]}`;
                            } else {
                                // Method 2: Split by space or T and take first part
                                const datePart = dateStr.split(/[T\s]/)[0];
                                if (datePart && /^\d{4}-\d{2}-\d{2}$/.test(datePart)) {
                                    attendanceDate = datePart;
                                }
                            }
                        }

                        console.log('Original date:', data.attendance_date);
                        console.log('Parsed date:', attendanceDate);

                        // Fill form
                        $('#edit_id').val(data.id);
                        $('#editModal').data('schedule-start', String(emp.work_schedule?.start_time || '').substring(0, 5));
                        $('#edit_employee_name').val(`${emp.employee_code} - ${emp.name}`);
                        $('#edit_attendance_date').val(attendanceDate);
                        $('#edit_check_in').val(data.check_in ? data.check_in.substring(0, 5) : '');
                        $('#edit_check_out').val(data.check_out ? data.check_out.substring(0, 5) : '');
                        $('#edit_status').val(data.status);
                        $('#edit_late_minutes').val(data.late_minutes || 0);
                        $('#edit_notes').val(data.notes || '');

                        // Trigger status change to show/hide time fields
                        updateEditTimeFields(data.status);
                        calculateEditLateMinutes();

                        modal.show();
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: 'Gagal memuat data absensi',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            });

            // Update time fields visibility based on status
            function updateEditTimeFields(status) {
                $('#edit_late_minutes_section').toggle(status === 'terlambat');
                const timeSection = $('#edit_time_section');
                const checkInInput = $('#edit_check_in');
                const checkInRequired = $('#edit_check_in_required');
                
                // Jam absensi hanya berlaku untuk hadir dan terlambat.
                const statusesWithCheckIn = ['hadir', 'terlambat'];
                
                $('#edit_late_minutes_section').toggle(status === 'terlambat');
                if (statusesWithCheckIn.includes(status)) {
                    timeSection.show();
                    checkInInput.prop('required', true);
                    checkInRequired.show();
                } else {
                    timeSection.hide();
                    checkInInput.prop('required', false);
                    checkInRequired.hide();
                    $('#edit_check_in, #edit_check_out').val('');
                    $('#edit_late_minutes').val(0);
                }
            }

            // Status change handler for edit modal
            $('#edit_status').on('change', function() {
                updateEditTimeFields($(this).val());
                calculateEditLateMinutes();
            });
            $('#edit_check_in, #edit_attendance_date').on('change input', function() {
                calculateEditLateMinutes();
            });
            function calculateEditLateMinutes() {
                const start = String($('#editModal').data('schedule-start') || '').substring(0, 5);
                const checkIn = $('#edit_check_in').val();
                const date = $('#edit_attendance_date').val();
                if ($('#edit_status').val() !== 'terlambat' || !start || !checkIn || !date) {
                    $('#edit_late_minutes').val(0);
                    return;
                }
                const scheduled = new Date(`${date}T${start}`);
                const actual = new Date(`${date}T${checkIn}`);
                $('#edit_late_minutes').val(Math.max(0, Math.floor((actual - scheduled) / 60000)));
            }

            // Save edit form
            $('#editForm').on('submit', function(e) {
                e.preventDefault();

                const id = $('#edit_id').val();
                const status = $('#edit_status').val();
                const checkIn = $('#edit_check_in').val();
                
                // Validate check-in for specific statuses
                const statusesRequiringCheckIn = ['hadir', 'terlambat'];
                if (statusesRequiringCheckIn.includes(status) && !checkIn) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan',
                        text: 'Jam Check In wajib diisi untuk status ' + status.toUpperCase(),
                        confirmButtonText: 'OK'
                    });
                    return;
                }
                
                const keepsAttendanceTimes = ['hadir', 'terlambat'].includes(status);
                const formData = {
                    attendance_date: $('#edit_attendance_date').val(),
                    check_in: keepsAttendanceTimes ? (checkIn || null) : null,
                    check_out: keepsAttendanceTimes ? ($('#edit_check_out').val() || null) : null,
                    status: status,
                    late_minutes: $('#edit_late_minutes').val() || null,
                    notes: $('#edit_notes').val() || null
                };

                // Disable submit button
                $('#saveEditBtn').prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

                $.ajax({
                    url: `/api/admin/attendance/${id}`,
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    data: JSON.stringify(formData),
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message,
                            showConfirmButton: false,
                            timer: 2000
                        }).then(() => {
                            window.location.reload();
                        });
                    },
                    error: function(xhr) {
                        let errorMessage = 'Gagal mengupdate data absensi';

                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message;
                            }

                            // Show validation errors
                            if (xhr.responseJSON.errors) {
                                const errors = xhr.responseJSON.errors;
                                errorMessage += '<br><br><div class="text-start">';
                                for (const [field, messages] of Object.entries(errors)) {
                                    errorMessage += `<small>• ${messages.join(', ')}</small><br>`;
                                }
                                errorMessage += '</div>';
                            }
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            html: errorMessage,
                            confirmButtonText: 'OK'
                        });

                        // Re-enable submit button
                        $('#saveEditBtn').prop('disabled', false).html(
                            '<i class="bx bx-save me-1"></i> Simpan Perubahan');
                    }
                });
            });

            // ── Request Edit (Admin → mengirim ke approval Manager) ──
            $(document).on('click', '.request-edit-btn', function() {
                const id = $(this).data('id');

                $.ajax({
                    url: `/api/admin/attendance/${id}/detail`,
                    method: 'GET',
                    success: function(response) {
                        const data = response.data;
                        const emp  = data.employee;

                        // Parse date safely dari data absensi yang ada
                        let attendanceDate = '';
                        const dateStr = String(data.attendance_date || '');
                        const match   = dateStr.match(/(\d{4})-(\d{2})-(\d{2})/);
                        if (match) attendanceDate = `${match[1]}-${match[2]}-${match[3]}`;

                        // Fill form
                        $('#req_attendance_id').val(data.id);
                        $('#req_employee_name').val(`${emp.employee_code} - ${emp.name}`);
                        $('#requestEditModal').data('schedule-start', String(emp.work_schedule?.start_time || '').substring(0, 5));
                        $('#req_attendance_date').val(attendanceDate);
                        $('#req_check_in').val(data.check_in ? data.check_in.substring(0, 5) : '');
                        $('#req_check_out').val(data.check_out ? data.check_out.substring(0, 5) : '');
                        $('#req_status').val(data.status);
                        $('#req_reason').val('');
                        $('#req_late_minutes').val(data.late_minutes || 0);

                        // Show/hide time section
                        updateReqTimeFields(data.status);
                        calculateReqLateMinutes();

                        new bootstrap.Modal(document.getElementById('requestEditModal')).show();
                    },
                    error: function() {
                        Swal.fire('Gagal!', 'Gagal memuat data absensi', 'error');
                    }
                });
            });

            function updateReqTimeFields(status) {
                const hasTime = ['hadir', 'terlambat'];
                $('#req_late_minutes_section').toggle(status === 'terlambat');
                if (hasTime.includes(status)) {
                    $('#req_time_section').show();
                } else {
                    $('#req_time_section').hide();
                    $('#req_late_minutes').val(0);
                }
            }
            $('#req_status').on('change', function() { updateReqTimeFields($(this).val()); calculateReqLateMinutes(); });
            $('#req_check_in, #req_attendance_date').on('change input', calculateReqLateMinutes);
            function calculateReqLateMinutes() {
                const start = String($('#requestEditModal').data('schedule-start') || '').substring(0, 5);
                const checkIn = $('#req_check_in').val();
                const date = $('#req_attendance_date').val();
                if ($('#req_status').val() !== 'terlambat' || !start || !checkIn || !date) {
                    $('#req_late_minutes').val(0);
                    return;
                }
                $('#req_late_minutes').val(Math.max(0, Math.floor((new Date(`${date}T${checkIn}`) - new Date(`${date}T${start}`)) / 60000)));
            }

            // Submit request edit
            $('#requestEditForm').on('submit', function(e) {
                e.preventDefault();

                const formData = {
                    attendance_id:      $('#req_attendance_id').val(),
                    new_attendance_date: $('#req_attendance_date').val(),
                    new_check_in:       $('#req_check_in').val() || null,
                    new_check_out:      $('#req_check_out').val() || null,
                    new_status:         $('#req_status').val(),
                    reason:             $('#req_reason').val(),
                };

                $('#saveRequestEditBtn').prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span> Mengirim...');

                $.ajax({
                    url: '/api/admin/attendance-edit-requests',
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept':       'application/json',
                        'Content-Type': 'application/json',
                    },
                    data: JSON.stringify(formData),
                    success: function(res) {
                        bootstrap.Modal.getInstance(document.getElementById('requestEditModal'))?.hide();
                        Swal.fire({
                            icon:  'success',
                            title: 'Request Terkirim!',
                            html:  res.message + '<br><small class="text-muted">Manager akan mereview request Anda.</small>',
                            confirmButtonText: 'OK',
                        });
                    },
                    error: function(xhr) {
                        let msg = xhr.responseJSON?.message ?? 'Terjadi kesalahan';
                        if (xhr.responseJSON?.errors) {
                            msg += '<ul class="text-start mt-2">';
                            for (const [, msgs] of Object.entries(xhr.responseJSON.errors)) {
                                msg += `<li><small>${msgs.join(', ')}</small></li>`;
                            }
                            msg += '</ul>';
                        }
                        Swal.fire({ icon: 'error', title: 'Gagal!', html: msg });
                    },
                    complete: function() {
                        $('#saveRequestEditBtn').prop('disabled', false).html(
                            '<i class="bx bx-send me-1"></i> Kirim Request');
                    }
                });
            });

            // Delete attendance
            $('.delete-btn').on('click', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                const date = $(this).data('date');

                Swal.fire({
                    title: 'Hapus Data Absensi?',
                    html: `Apakah Anda yakin ingin menghapus data absensi:<br><strong>${name}</strong><br>Tanggal: <strong>${date}</strong>?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Show loading
                        Swal.fire({
                            title: 'Menghapus...',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        // Send delete request
                        $.ajax({
                            url: `/api/admin/attendance/${id}`,
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            success: function(response) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: response.message,
                                    showConfirmButton: false,
                                    timer: 2000
                                }).then(() => {
                                    // Reload page
                                    window.location.reload();
                                });
                            },
                            error: function(xhr) {
                                let errorMessage = 'Gagal menghapus data absensi';
                                if (xhr.responseJSON && xhr.responseJSON.message) {
                                    errorMessage = xhr.responseJSON.message;
                                }

                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal!',
                                    text: errorMessage,
                                    confirmButtonText: 'OK'
                                });
                            }
                        });
                    }
                });
            });

            // Select All Checkbox
            $('#selectAll').on('change', function() {
                const isChecked = $(this).prop('checked');
                $('.attendance-checkbox').prop('checked', isChecked);
                updateBulkDeleteButton();
            });

            // Individual Checkbox
            $(document).on('change', '.attendance-checkbox', function() {
                const totalCheckboxes = $('.attendance-checkbox').length;
                const checkedCheckboxes = $('.attendance-checkbox:checked').length;
                
                $('#selectAll').prop('checked', totalCheckboxes === checkedCheckboxes);
                updateBulkDeleteButton();
            });

            // Update Bulk Delete Button Visibility
            function updateBulkDeleteButton() {
                const checkedCount = $('.attendance-checkbox:checked').length;
                
                if (checkedCount > 0) {
                    $('#bulkDeleteBtn').show();
                    $('#selectedCount').text(checkedCount);
                } else {
                    $('#bulkDeleteBtn').hide();
                }
            }

            // Bulk Delete Handler
            $('#bulkDeleteBtn').on('click', function() {
                const selectedIds = [];
                const selectedItems = [];
                
                $('.attendance-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                    selectedItems.push({
                        name: $(this).data('name'),
                        date: $(this).data('date')
                    });
                });

                if (selectedIds.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan',
                        text: 'Pilih minimal 1 data untuk dihapus',
                        confirmButtonText: 'OK'
                    });
                    return;
                }

                // Build list of items for confirmation
                let itemsList = '<div class="text-start mt-3" style="max-height: 300px; overflow-y: auto;">';
                selectedItems.forEach((item, index) => {
                    itemsList += `<small>${index + 1}. ${item.name} - ${item.date}</small><br>`;
                });
                itemsList += '</div>';

                Swal.fire({
                    title: `Hapus ${selectedIds.length} Data Absensi?`,
                    html: `Apakah Anda yakin ingin menghapus ${selectedIds.length} data absensi berikut?${itemsList}`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, Hapus Semua!',
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Show loading
                        Swal.fire({
                            title: 'Menghapus...',
                            html: `Sedang menghapus ${selectedIds.length} data...`,
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        // Send bulk delete request
                        $.ajax({
                            url: '/api/admin/attendance/bulk-delete',
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            },
                            data: JSON.stringify({ ids: selectedIds }),
                            success: function(response) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: response.message,
                                    showConfirmButton: false,
                                    timer: 2000
                                }).then(() => {
                                    // Reload page
                                    window.location.reload();
                                });
                            },
                            error: function(xhr) {
                                let errorMessage = 'Gagal menghapus data absensi';
                                if (xhr.responseJSON && xhr.responseJSON.message) {
                                    errorMessage = xhr.responseJSON.message;
                                }

                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal!',
                                    text: errorMessage,
                                    confirmButtonText: 'OK'
                                });
                            }
                        });
                    }
                });
            });

            // Bulk Check-Out Handler
            const collectBulkFilters = () => {
                const filters = {};
                const form = document.getElementById('filterForm');
                if (form) {
                    new FormData(form).forEach((value, key) => {
                        if (value !== '' && !['date_from', 'date_to', 'per_page'].includes(key)) {
                            filters[key] = value;
                        }
                    });
                }
                return filters;
            };

            const renderBulkFilters = (filters) => {
                const labels = { search: 'Cari', status: 'Status', department: 'Departemen', sub_department: 'Sub Departemen' };
                const chips = Object.keys(filters).map(key =>
                    `<span class="badge bg-label-info">${labels[key] || key}: ${$('<i>').text(filters[key]).html()}</span>`
                );
                return chips.length ? chips.join(' ') : '<span class="badge bg-label-secondary">Semua karyawan hadir/terlambat</span>';
            };

            $('#bulkCheckoutModal').on('show.bs.modal', function() {
                $('#bulk_checkout_filters').html(renderBulkFilters(collectBulkFilters()));
            });

            $('#saveBulkCheckout').on('click', function() {
                const date  = $('#bulk_checkout_date').val();
                const notes = $('#bulk_checkout_notes').val();
                const filters = collectBulkFilters();

                if (!date) {
                    Swal.fire('Peringatan', 'Pilih tanggal terlebih dahulu.', 'warning');
                    return;
                }

                Swal.fire({
                    title: 'Proses dari Fingerspot?',
                    html: `Memproses jam pulang dari <strong>fingerspot logs yang di-skip</strong> pada tanggal <strong>${date}</strong>.<br>
                           Filter: ${renderBulkFilters(filters)}<br>
                           <small class="text-muted">Hanya karyawan dengan jam pulang kosong yang diproses; yang lain dilewati.</small>`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Proses',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#0dcaf0'
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    // Show processing indicator
                    Swal.fire({
                        title: 'Memproses...',
                        html: 'Menyiapkan proses data Fingerspot...',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $.ajax({
                        url: '/api/admin/attendance/bulk-checkout',
                        method: 'POST',
                        contentType: 'application/json',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        data: JSON.stringify({ date, notes: notes || null, ...filters }),
                        success: function(res) {
                            const pollStartedAt = Date.now();
                            const pollStatus = () => {
                                if (Date.now() - pollStartedAt > 600000) {
                                    Swal.fire('Masih diproses', 'Proses masih berjalan di server. Muat ulang halaman beberapa saat lagi untuk memeriksa hasil.', 'info');
                                    return;
                                }
                                $.get(`/api/admin/attendance/bulk-checkout/${res.job_id}/status`)
                                .done(function(status) {
                                    if (status.status === 'pending' || status.status === 'processing') {
                                        setTimeout(pollStatus, 2000);
                                        return;
                                    }

                                    if (status.status === 'done') {
                                        bootstrap.Modal.getInstance(document.getElementById('bulkCheckoutModal')).hide();
                                        Swal.fire({ icon: 'success', title: 'Berhasil!', html: status.result?.message ?? 'Proses selesai.', confirmButtonText: 'OK' })
                                            .then(() => window.location.reload());
                                        return;
                                    }

                                    Swal.fire('Gagal!', status.message || 'Proses bulk pulang gagal.', 'error');
                                })
                                .fail(function() { setTimeout(pollStatus, 5000); });
                            };

                            pollStatus();
                        },
                        error: function(xhr) {
                            let errorMsg = 'Terjadi kesalahan';
                            
                            if (xhr.responseJSON?.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                            
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                html: errorMsg,
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                });
            });

            // ========== ALPHA NOTIFICATION HANDLERS ==========

            // Single Alpha Notification
            $(document).on('click', '.send-alpha-notif-btn', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');

                Swal.fire({
                    title: 'Kirim Notifikasi Alpha?',
                    html: `Kirim notifikasi WhatsApp dan/atau Email ke <strong>${name}</strong> untuk menginformasikan status Alpha mereka?<br><br><small class="text-muted">Karyawan akan menerima pesan berisi tanggal alpha dan total alpha bulan ini.</small>`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: '<i class="bx bx-send"></i> Ya, Kirim',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#ff3e1d'
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    Swal.fire({
                        title: 'Mengirim...',
                        html: 'Sedang memproses notifikasi WhatsApp dan Email...',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => { Swal.showLoading(); }
                    });

                    $.ajax({
                        url: `/admin/attendance/${id}/send-alpha-notification`,
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        success: function(res) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: res.message,
                                confirmButtonText: 'OK'
                            });
                        },
                        error: function(xhr) {
                            let errorMsg = 'Gagal mengirim notifikasi';
                            if (xhr.responseJSON?.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: errorMsg,
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                });
            });

            // Bulk Alpha Notification - Open Modal
            $('#bulkAlphaNotifBtn').on('click', function() {
                const modal = new bootstrap.Modal(document.getElementById('bulkAlphaNotifModal'));
                modal.show();
            });

            // Bulk Alpha Notification - Send
            $('#sendBulkAlphaNotifBtn').on('click', function() {
                const dateFrom = $('#alpha_notif_date_from').val();
                const dateTo = $('#alpha_notif_date_to').val();
                const department = $('#alpha_notif_department').val();

                if (!dateFrom || !dateTo) {
                    Swal.fire('Peringatan', 'Pilih rentang tanggal terlebih dahulu.', 'warning');
                    return;
                }

                Swal.fire({
                    title: 'Kirim Notifikasi Alpha Massal?',
                    html: `Mengirim notifikasi WhatsApp dan Email ke <strong>semua karyawan yang Alpha</strong> pada periode <strong>${dateFrom}</strong> s/d <strong>${dateTo}</strong>.<br><br><small class="text-muted">Proses ini mungkin memakan waktu beberapa menit...</small>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: '<i class="bx bx-send"></i> Ya, Kirim Semua',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#ff3e1d'
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    // Close modal
                    bootstrap.Modal.getInstance(document.getElementById('bulkAlphaNotifModal')).hide();

                    Swal.fire({
                        title: 'Mengirim Notifikasi...',
                        html: 'Sedang memproses notifikasi WhatsApp dan Email untuk karyawan Alpha. Mohon tunggu...',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => { Swal.showLoading(); }
                    });

                    $.ajax({
                        url: '{{ route("admin.attendance.send-bulk-alpha-notifications") }}',
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        contentType: 'application/json',
                        data: JSON.stringify({
                            date_from: dateFrom,
                            date_to: dateTo,
                            department: department || null
                        }),
                        timeout: 600000, // 10 minutes
                        success: function(res) {
                            const data = res.data;
                            Swal.fire({
                                icon: 'success',
                                title: 'Selesai!',
                                html: `
                                    <div class="text-start">
                                        <table class="table table-sm mb-0">
                                            <tr>
                                                <td>Total Alpha</td>
                                                <td class="text-end"><strong>${data.total}</strong></td>
                                            </tr>
                                            <tr>
                                                <td>Berhasil Dikirim</td>
                                                <td class="text-end"><strong class="text-success">${data.sent}</strong></td>
                                            </tr>
                                            <tr>
                                                <td>Gagal</td>
                                                <td class="text-end"><strong class="text-danger">${data.failed}</strong></td>
                                            </tr>
                                            <tr>
                                                <td>Dilewati (no phone)</td>
                                                <td class="text-end"><strong class="text-warning">${data.skipped}</strong></td>
                                            </tr>
                                            <tr>
                                                <td>Email Dijadwalkan</td>
                                                <td class="text-end"><strong class="text-primary">${data.email_queued ?? 0}</strong></td>
                                            </tr>
                                            <tr>
                                                <td>Email Dilewati (no email)</td>
                                                <td class="text-end"><strong class="text-warning">${data.email_skipped ?? 0}</strong></td>
                                            </tr>
                                            <tr>
                                                <td>Email Gagal Dispatch</td>
                                                <td class="text-end"><strong class="text-danger">${data.email_failed ?? 0}</strong></td>
                                            </tr>
                                        </table>
                                    </div>
                                `,
                                confirmButtonText: 'OK'
                            });
                        },
                        error: function(xhr) {
                            let errorMsg = 'Gagal mengirim notifikasi';
                            if (xhr.responseJSON?.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: errorMsg,
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                });
            });
        </script>
    @endpush
@endsection
