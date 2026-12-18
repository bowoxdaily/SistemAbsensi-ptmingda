<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
        <a href="{{ route('dashboard') }}" class="app-brand-link">
            <span class="app-brand-logo demo">
                <img src="{{ asset('sneat-1.0.0/assets/img/logo.png') }}" alt="Logo"
                    style="max-height: 40px; width: auto;">
            </span>
            <span class="app-brand-text demo menu-text fw-bolder ms-2"
                style="text-transform: uppercase; letter-spacing: 1px; font-size: 1.1rem;">PT. MIF</span>
        </a>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
            <i class="bx bx-chevron-left bx-sm align-middle"></i>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
        <!-- Dashboard -->
        <li class="menu-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <a href="{{ route('dashboard') }}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-home-circle"></i>
                <div data-i18n="Dashboard">Dashboard</div>
            </a>
        </li>


        @if (Auth::user()->role == 'admin' || Auth::user()->role == 'manager' || Auth::user()->role == 'superadmin')
            <!-- Menu untuk Admin, Manager & Superadmin -->
            <!-- Menu Header - Master Data -->
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Master Data</span>
            </li>

            <!-- Karyawan -->
            <li class="menu-item {{ request()->routeIs('admin.karyawan.index') ? 'active' : '' }}">
                <a href="{{ route('admin.karyawan.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-user"></i>
                    <div data-i18n="Karyawan">Karyawan</div>
                </a>
            </li>

            <!-- Organisasi (Dropdown) -->
            <li
                class="menu-item {{ request()->is('admin/department*') || request()->is('admin/sub-departments*') || request()->routeIs('admin.positions.*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-buildings"></i>
                    <div data-i18n="Organisasi">Organisasi</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item {{ request()->is('admin/department*') ? 'active' : '' }}">
                        <a href="{{ route('admin.department.index') }}" class="menu-link">
                            <div data-i18n="Departemen">Departemen</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->is('admin/sub-departments*') ? 'active' : '' }}">
                        <a href="{{ route('admin.sub-departments.index') }}" class="menu-link">
                            <div data-i18n="Sub Departemen">Sub Departemen</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('admin.positions.*') ? 'active' : '' }}">
                        <a href="{{ route('admin.positions.index') }}" class="menu-link">
                            <div data-i18n="Jabatan">Jabatan</div>
                        </a>
                    </li>
                </ul>
            </li>

            <!-- Menu Header - Absensi -->
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Absensi</span>
            </li>

            <!-- Absensi (Dropdown) -->
            <li
                class="menu-item {{ request()->routeIs('admin.attendance.*') || request()->routeIs('admin.leave.*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-calendar-check"></i>
                    <div data-i18n="Absensi">Absensi & Cuti</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('admin.attendance.index') ? 'active' : '' }}">
                        <a href="{{ route('admin.attendance.index') }}" class="menu-link">
                            <div data-i18n="Daftar Absensi">Daftar Absensi</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('admin.overtime.index') ? 'active' : '' }}">
                        <a href="{{ route('admin.overtime.index') }}" class="menu-link">
                            <div data-i18n="Overtime">Overtime</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('admin.attendance.manual') ? 'active' : '' }}">
                        <a href="{{ route('admin.attendance.manual') }}" class="menu-link">
                            <div data-i18n="Absensi Manual">Absensi Manual</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('admin.attendance.report') ? 'active' : '' }}">
                        <a href="{{ route('admin.attendance.report') }}" class="menu-link">
                            <div data-i18n="Rekap">Rekap & Laporan</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('admin.leave.*') ? 'active' : '' }}">
                        <a href="{{ route('admin.leave.index') }}" class="menu-link">
                            <div data-i18n="Leave">Cuti & Izin</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('admin.attendance.edit-requests', 'admin.attendance.clarifications') ? 'active' : '' }}">
                        <a href="{{ route('admin.attendance.edit-requests') }}" class="menu-link">
                            @if(in_array(Auth::user()->role, ['admin', 'superadmin']))
                                <div data-i18n="Edit & Clarification">Request Edit & Klarifikasi</div>
                                @php
                                    $pendingEditCount = \App\Models\AttendanceEditRequest::where('status','pending')->count();
                                    $pendingClarifyCount = \App\Models\AttendanceClarification::where('status','pending')->count();
                                    $totalPending = $pendingEditCount + $pendingClarifyCount;
                                @endphp
                                @if($totalPending > 0)
                                    <span class="badge bg-danger badge-notifications ms-auto">{{ $totalPending }}</span>
                                @endif
                            @else
                                <div data-i18n="Edit Request">Request Edit Absensi</div>
                                @php
                                    $pendingEditCount = \App\Models\AttendanceEditRequest::where('status','pending')->count();
                                @endphp
                                @if($pendingEditCount > 0)
                                    <span class="badge bg-danger badge-notifications ms-auto">{{ $pendingEditCount }}</span>
                                @endif
                            @endif
                        </a>
                    </li>
                </ul>
            </li>

            <!-- Menu Header - Rekrutmen -->
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Rekrutmen & Komunikasi</span>
            </li>

            <!-- Interview -->
            <li class="menu-item {{ request()->routeIs('admin.interviews.*') ? 'active' : '' }}">
                <a href="{{ route('admin.interviews.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-chat"></i>
                    <div data-i18n="Interview">Interview Kandidat</div>
                </a>
            </li>

            <!-- Panggilan Join -->
            <li class="menu-item {{ request()->routeIs('admin.join_calls.*') ? 'active' : '' }}">
                <a href="{{ route('admin.join_calls.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-user-plus"></i>
                    <div data-i18n="Panggilan Join">Panggilan Join</div>
                </a>
            </li>

            <!-- Broadcast -->
            <li class="menu-item {{ request()->routeIs('admin.broadcast.*') ? 'active' : '' }}">
                <a href="{{ route('admin.broadcast.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-broadcast"></i>
                    <div data-i18n="Broadcast">Broadcast Pesan</div>
                </a>
            </li>

            <!-- One Point Lesson (OPL) -->
            <li class="menu-item {{ request()->routeIs('admin.opls.*') ? 'active' : '' }}">
                <a href="{{ route('admin.opls.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-book-open"></i>
                    <div data-i18n="OPL">One Point Lesson</div>
                </a>
            </li>

            <!-- Pengumuman In-App -->
            <li class="menu-item {{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}">
                <a href="{{ route('admin.announcements.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-bell"></i>
                    <div data-i18n="Pengumuman">Pengumuman Karyawan</div>
                    @php
                        $activeAnnouncementCount = \App\Models\Announcement::active()->count();
                    @endphp
                    @if($activeAnnouncementCount > 0)
                        <span class="badge bg-primary badge-notifications ms-auto">{{ $activeAnnouncementCount }}</span>
                    @endif
                </a>
            </li>

            @if (Auth::user()->hasSdmAccess())
                <!-- Menu Header - SDM & Disiplin -->
                <li class="menu-header small text-uppercase">
                    <span class="menu-header-text">SDM & Disiplin</span>
                </li>

                <li class="menu-item {{ request()->routeIs('admin.call-letters.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.call-letters.index') }}" class="menu-link"><i class="menu-icon tf-icons bx bx-envelope"></i><div>Surat Panggilan</div></a>
                </li>

                <!-- Surat Peringatan -->
                <li class="menu-item {{ request()->routeIs('admin.warning-letters.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.warning-letters.index') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-error-circle"></i>
                        <div data-i18n="WarningLetter">Surat Peringatan</div>
                        @php
                            $activeSpCount = \App\Models\WarningLetter::where('status', 'aktif')
                                ->where(fn ($query) => $query->whereNull('completion_date')->orWhereDate('completion_date', '>', today()))
                                ->count();
                        @endphp
                        @if($activeSpCount > 0)
                            <span class="badge bg-danger badge-notifications ms-auto">{{ $activeSpCount }}</span>
                        @endif
                    </a>
                </li>
            @endif

            <!-- Menu Header - Laporan -->
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Laporan</span>
            </li>

            <!-- Rekapitulasi Absensi -->
            <li class="menu-item {{ request()->routeIs('admin.rekapitulasi.index', 'admin.rekapitulasi.show', 'admin.rekapitulasi.export', 'admin.rekapitulasi.pdf') ? 'active' : '' }}">
                <a href="{{ route('admin.rekapitulasi.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-pie-chart-alt-2"></i>
                    <div data-i18n="Rekapitulasi">Rekapitulasi Absensi</div>
                </a>
            </li>

            <!-- Rekap Karyawan Berdasarkan Wilayah -->
            <li class="menu-item {{ request()->routeIs('admin.rekapitulasi.geographic') ? 'active' : '' }}">
                <a href="{{ route('admin.rekapitulasi.geographic') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-map-pin"></i>
                    <div data-i18n="Rekap Wilayah">Rekap Karyawan - Wilayah</div>
                </a>
            </li>

            <!-- Status Karyawan -->
            <li class="menu-item {{ request()->routeIs('admin.karyawan.status-report') ? 'active' : '' }}">
                <a href="{{ route('admin.karyawan.status-report') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-id-card"></i>
                    <div data-i18n="Status Karyawan">Status Karyawan</div>
                </a>
            </li>

            <!-- Masa Percobaan -->
            <li class="menu-item {{ request()->routeIs('admin.karyawan.probation') ? 'active' : '' }}">
                <a href="{{ route('admin.karyawan.probation') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-time-five"></i>
                    <div data-i18n="Masa Percobaan">Masa Percobaan</div>
                </a>
            </li>

            <!-- Data BPJS -->
            @if (Auth::user()->hasBpjsAccess())
                <li class="menu-item {{ request()->routeIs('admin.karyawan.bpjs') ? 'active' : '' }}">
                    <a href="{{ route('admin.karyawan.bpjs') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-health"></i>
                        <div data-i18n="Data BPJS">Data BPJS</div>
                    </a>
                </li>
            @endif

            <!-- Data Baju -->
            @if (Auth::user()->hasBajuAccess())
                <li class="menu-item {{ request()->routeIs('admin.karyawan.baju') ? 'active' : '' }}">
                    <a href="{{ route('admin.karyawan.baju') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-closet"></i>
                        <div data-i18n="Data Baju">Data Baju</div>
                    </a>
                </li>
            @endif

            <!-- Data MCU -->
            @if (Auth::user()->hasMcuAccess())
                <li class="menu-item {{ request()->routeIs('admin.karyawan.mcu') ? 'active' : '' }}">
                    <a href="{{ route('admin.karyawan.mcu') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-health"></i>
                        <div data-i18n="Data MCU">Data MCU</div>
                    </a>
                </li>
            @endif

            <!-- Kalender Ulang Tahun -->
            <li class="menu-item {{ request()->routeIs('admin.calendar.index') ? 'active' : '' }}">
                <a href="{{ route('admin.calendar.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-calendar-star"></i>
                    <div data-i18n="Kalender">Kalender Ulang Tahun</div>
                </a>
            </li>

            <!-- Menu Header - Keuangan -->
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Keuangan</span>
            </li>

            <!-- Payroll (Manager & Superadmin) -->
            @if (Auth::user()->role == 'manager' || Auth::user()->role == 'superadmin')
                <li class="menu-item {{ request()->routeIs('admin.payroll.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.payroll.index') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-money"></i>
                        <div data-i18n="Payroll">Payroll Karyawan</div>
                    </a>
                </li>
            @endif


            <!-- Menu Header - Pengaturan -->
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Pengaturan</span>
            </li>

            <!-- Galeri Landing Page -->
            <li class="menu-item {{ request()->routeIs('admin.landing-gallery.*') ? 'active' : '' }}">
                <a href="{{ route('admin.landing-gallery.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-images"></i>
                    <div data-i18n="Galeri Landing">Galeri Landing Page</div>
                </a>
            </li>

            <!-- Pengaturan Sistem (Dropdown) -->
            <li class="menu-item {{ request()->routeIs('admin.settings.*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-cog"></i>
                    <div data-i18n="Pengaturan">Pengaturan Sistem</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('admin.settings.office*') ? 'active' : '' }}">
                        <a href="{{ route('admin.settings.office') }}" class="menu-link">
                            <div data-i18n="Lokasi Kantor">Lokasi Kantor</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('admin.settings.work-schedule*') ? 'active' : '' }}">
                        <a href="{{ route('admin.settings.work-schedule') }}" class="menu-link">
                            <div data-i18n="Jadwal Kerja">Jadwal Kerja</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('admin.settings.cronjob*') ? 'active' : '' }}">
                        <a href="{{ route('admin.settings.cronjob') }}" class="menu-link">
                            <div data-i18n="Cron Job">Cron Job</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('admin.settings.whatsapp*') ? 'active' : '' }}">
                        <a href="{{ route('admin.settings.whatsapp') }}" class="menu-link">
                            <div data-i18n="WhatsApp">WhatsApp</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('admin.settings.fingerspot*') ? 'active' : '' }}">
                        <a href="{{ route('admin.settings.fingerspot') }}" class="menu-link">
                            <div data-i18n="Fingerspot">Fingerspot</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('admin.settings.email-smtp*') ? 'active' : '' }}">
                        <a href="{{ route('admin.settings.email-smtp') }}" class="menu-link">
                            <div data-i18n="SMTP Email">SMTP Email</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('admin.settings.email-logs*') ? 'active' : '' }}">
                        <a href="{{ route('admin.settings.email-logs') }}" class="menu-link">
                            <div data-i18n="Log Brevo">Log Brevo</div>
                        </a>
                    </li>
                </ul>
            </li>

            <!-- Menu Header - Akun Admin -->
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Akun</span>
            </li>

            <!-- Profil Admin -->
            <li class="menu-item {{ request()->routeIs('admin.profile.*') ? 'active' : '' }}">
                <a href="{{ route('admin.profile.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-user"></i>
                    <div data-i18n="Profile">Profil Saya</div>
                </a>
            </li>

            <!-- Management Akun (Superadmin Only) -->
            @if (Auth::user()->role == 'superadmin')
                <li class="menu-item {{ request()->routeIs('admin.account-management.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.account-management.index') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-lock-alt"></i>
                        <div data-i18n="AccountMgmt">Management Akun</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('admin.feature-access.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.feature-access.index') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-key"></i>
                        <div data-i18n="FeatureAccess">Akses Fitur</div>
                    </a>
                </li>
            @endif

        @elseif (Auth::user()->role == 'viewer')
            <!-- Menu untuk Viewer (Read-Only) -->
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Absensi</span>
            </li>

            <!-- Daftar Absensi -->
            <li class="menu-item {{ request()->routeIs('admin.attendance.index') ? 'active' : '' }}">
                <a href="{{ route('admin.attendance.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-calendar-check"></i>
                    <div data-i18n="Daftar Absensi">Daftar Absensi</div>
                </a>
            </li>

            <!-- Rekap & Laporan -->
            <li class="menu-item {{ request()->routeIs('admin.attendance.report') ? 'active' : '' }}">
                <a href="{{ route('admin.attendance.report') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-bar-chart-alt-2"></i>
                    <div data-i18n="Rekap">Rekap & Laporan</div>
                </a>
            </li>

            <!-- Request Edit & Klarifikasi (read-only) -->
            <li class="menu-item {{ request()->routeIs('admin.attendance.edit-requests', 'admin.attendance.clarifications') ? 'active' : '' }}">
                <a href="{{ route('admin.attendance.edit-requests') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-list-check"></i>
                    <div data-i18n="Edit & Clarification">Request Edit & Klarifikasi</div>
                </a>
            </li>

            <!-- Rekapitulasi Absensi -->
            <li class="menu-item {{ request()->routeIs('admin.rekapitulasi.index', 'admin.rekapitulasi.show', 'admin.rekapitulasi.export', 'admin.rekapitulasi.pdf') ? 'active' : '' }}">
                <a href="{{ route('admin.rekapitulasi.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-pie-chart-alt-2"></i>
                    <div data-i18n="Rekapitulasi">Rekapitulasi Absensi</div>
                </a>
            </li>

            <!-- Rekap Karyawan Berdasarkan Wilayah -->
            <li class="menu-item {{ request()->routeIs('admin.rekapitulasi.geographic') ? 'active' : '' }}">
                <a href="{{ route('admin.rekapitulasi.geographic') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-map-pin"></i>
                    <div data-i18n="Rekap Wilayah">Rekap Karyawan - Wilayah</div>
                </a>
            </li>

            <!-- Kalender Ulang Tahun -->
            <li class="menu-item {{ request()->routeIs('admin.calendar.index') ? 'active' : '' }}">
                <a href="{{ route('admin.calendar.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-calendar-star"></i>
                    <div data-i18n="Kalender">Kalender Ulang Tahun</div>
                </a>
            </li>

            @if (Auth::user()->hasSdmAccess())
                <li class="menu-header small text-uppercase">
                    <span class="menu-header-text">SDM & Disiplin</span>
                </li>

                <li class="menu-item {{ request()->routeIs('admin.call-letters.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.call-letters.index') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-envelope"></i>
                        <div>Surat Panggilan</div>
                    </a>
                </li>

                <!-- Surat Peringatan -->
                <li class="menu-item {{ request()->routeIs('admin.warning-letters.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.warning-letters.index') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-error-circle"></i>
                        <div data-i18n="WarningLetter">Surat Peringatan</div>
                        @php
                            $activeSpCount = \App\Models\WarningLetter::where('status', 'aktif')
                                ->where(fn ($query) => $query->whereNull('completion_date')->orWhereDate('completion_date', '>', today()))
                                ->count();
                        @endphp
                        @if($activeSpCount > 0)
                            <span class="badge bg-danger badge-notifications ms-auto">{{ $activeSpCount }}</span>
                        @endif
                    </a>
                </li>
            @endif

            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Master Data</span>
            </li>

            <!-- Data Karyawan (Read Only) -->
            <li class="menu-item {{ request()->routeIs('admin.karyawan.index') ? 'active' : '' }}">
                <a href="{{ route('admin.karyawan.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-user"></i>
                    <div data-i18n="Karyawan">Data Karyawan</div>
                </a>
            </li>

            <!-- Masa Percobaan (Read Only) -->
            <li class="menu-item {{ request()->routeIs('admin.karyawan.probation') ? 'active' : '' }}">
                <a href="{{ route('admin.karyawan.probation') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-time-five"></i>
                    <div data-i18n="Masa Percobaan">Masa Percobaan</div>
                </a>
            </li>

            <!-- Data BPJS (Read Only) -->
            @if (Auth::user()->hasBpjsAccess())
                <li class="menu-item {{ request()->routeIs('admin.karyawan.bpjs') ? 'active' : '' }}">
                    <a href="{{ route('admin.karyawan.bpjs') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-health"></i>
                        <div data-i18n="Data BPJS">Data BPJS</div>
                    </a>
                </li>
            @endif

            <!-- Data Baju (Read Only) -->
            @if (Auth::user()->hasBajuAccess())
                <li class="menu-item {{ request()->routeIs('admin.karyawan.baju') ? 'active' : '' }}">
                    <a href="{{ route('admin.karyawan.baju') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-closet"></i>
                        <div data-i18n="Data Baju">Data Baju</div>
                    </a>
                </li>
            @endif

            <!-- Data MCU (Read Only) -->
            @if (Auth::user()->hasMcuAccess())
                <li class="menu-item {{ request()->routeIs('admin.karyawan.mcu') ? 'active' : '' }}">
                    <a href="{{ route('admin.karyawan.mcu') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-health"></i>
                        <div data-i18n="Data MCU">Data MCU</div>
                    </a>
                </li>
            @endif

            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Akun</span>
            </li>

            <!-- Profil -->
            <li class="menu-item {{ request()->routeIs('admin.profile.*') ? 'active' : '' }}">
                <a href="{{ route('admin.profile.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-user"></i>
                    <div data-i18n="Profile">Profil Saya</div>
                </a>
            </li>

        @elseif (Auth::user()->role == 'security')
            <!-- Menu untuk Security -->
            <!-- Menu Header - Security -->
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Security</span>
            </li>

            <!-- QR Scanner -->
            <li class="menu-item {{ request()->routeIs('security.scanner') ? 'active' : '' }}">
                <a href="{{ route('security.scanner') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-qr-scan"></i>
                    <div data-i18n="Scanner">QR Scanner Check-in</div>
                </a>
            </li>

            <!-- Menu Header - Akun -->
            <li class="menu-header small text-uppercase mt-3">
                <span class="menu-header-text">Akun</span>
            </li>

            <!-- Profile -->
            <li class="menu-item {{ request()->routeIs('employee.profile.*') ? 'active' : '' }}">
                <a href="{{ route('employee.profile.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-user"></i>
                    <div data-i18n="Profile">Profil Saya</div>
                </a>
            </li>

        @elseif (Auth::user()->role == 'guest')
            <!-- Menu untuk Guest Monitoring -->
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Monitoring</span>
            </li>

            <li class="menu-item {{ request()->routeIs('guest.dashboard') ? 'active' : '' }}">
                <a href="{{ route('guest.dashboard') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-tachometer"></i>
                    <div data-i18n="Dashboard">Dashboard</div>
                </a>
            </li>

            <li class="menu-item {{ request()->routeIs('guest.karyawan') ? 'active' : '' }}">
                <a href="{{ route('guest.karyawan') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-group"></i>
                    <div data-i18n="Karyawan">Data Karyawan</div>
                </a>
            </li>

            <li class="menu-item {{ request()->routeIs('guest.absensi') ? 'active' : '' }}">
                <a href="{{ route('guest.absensi') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-calendar-check"></i>
                    <div data-i18n="Absensi">Absensi</div>
                </a>
            </li>

            <li class="menu-item {{ request()->routeIs('guest.interview') ? 'active' : '' }}">
                <a href="{{ route('guest.interview') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-chat"></i>
                    <div data-i18n="Interview">Interview</div>
                </a>
            </li>

        @else
            <!-- Menu untuk Karyawan -->
            <!-- Menu Header - Absensi Saya -->
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Absensi</span>
            </li>

            <!-- Absen Hari Ini -->
            <li class="menu-item {{ request()->routeIs('employee.attendance.index') ? 'active' : '' }}">
                <a href="{{ route('employee.attendance.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-fingerprint"></i>
                    <div data-i18n="MyAttendance">Absen Saya</div>
                </a>
            </li>

            <!-- Riwayat Absensi -->
            <li class="menu-item {{ request()->routeIs('employee.attendance.history') ? 'active' : '' }}">
                <a href="{{ route('employee.attendance.history') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-history"></i>
                    <div data-i18n="Rekap">Riwayat Absensi</div>
                </a>
            </li>

            <!-- Cuti & Izin -->
            <li class="menu-item {{ request()->routeIs('employee.leave.*') ? 'active' : '' }}">
                <a href="{{ route('employee.leave.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-calendar-event"></i>
                    <div data-i18n="Leave">Cuti & Izin</div>
                </a>
            </li>

            <!-- Pengajuan & Klarifikasi Absensi -->
            <li class="menu-item {{ request()->routeIs('employee.attendance.edit-requests', 'employee.attendance.clarifications') ? 'active' : '' }}">
                <a href="{{ route('employee.attendance.edit-requests') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-check-double"></i>
                    <div data-i18n="EditReqs">Pengajuan & Klarifikasi Absensi</div>
                    @php
                        $empForKlarBadge = Auth::user()->employee ?? null;
                        $unreadKlarifikasi = $empForKlarBadge
                            ? \App\Models\AttendanceClarification::where('employee_id', $empForKlarBadge->id)
                                ->whereIn('status', ['approved', 'rejected'])
                                ->where('is_read_by_employee', false)
                                ->count()
                            : 0;
                    @endphp
                    @if($unreadKlarifikasi > 0)
                        <span class="badge bg-danger badge-notifications ms-auto">{{ $unreadKlarifikasi }}</span>
                    @endif
                </a>
            </li>

            <!-- Surat Peringatan -->
            <li class="menu-item {{ request()->routeIs('employee.warning-letters.*') ? 'active' : '' }}">
                <a href="{{ route('employee.warning-letters.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-error-circle"></i>
                    <div data-i18n="MySP">Surat Peringatan</div>
                    @php
                        $employee = Auth::user()->employee ?? null;
                        $myActiveSp = $employee ? \App\Models\WarningLetter::where('employee_id', $employee->id)
                            ->where('status', 'aktif')
                            ->where(fn ($query) => $query->whereNull('completion_date')->orWhereDate('completion_date', '>', today()))
                            ->count() : 0;
                    @endphp
                    @if($myActiveSp > 0)
                        <span class="badge bg-danger badge-notifications ms-auto">{{ $myActiveSp }}</span>
                    @endif
                </a>
            </li>

            <!-- Riwayat Payroll -->
            <li class="menu-item {{ request()->routeIs('employee.payroll.*') ? 'active' : '' }}">
                <a href="{{ route('employee.payroll.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-money"></i>
                    <div data-i18n="Payroll">Riwayat Payroll</div>
                </a>
            </li>

            <!-- Menu Header - Profile & Settings -->
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Akun</span>
            </li>

            <!-- Profile -->
            <li class="menu-item {{ request()->routeIs('employee.opls.*') ? 'active' : '' }}">
                @if (Auth::user()->role == 'admin' || Auth::user()->role == 'superadmin')
                    <a href="{{ route('admin.profile.index') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-user"></i>
                        <div data-i18n="Profile">Profil Saya</div>
                    </a>
                @else
                    <a href="{{ route('employee.opls.index') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-book-open"></i>
                        <div data-i18n="OPL">One Point Lesson</div>
                    </a>
                @endif
            </li>

            @if (Auth::user()->role != 'admin' && Auth::user()->role != 'superadmin')
            <li class="menu-item {{ request()->routeIs('employee.profile.*') ? 'active' : '' }}">
                <a href="{{ route('employee.profile.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-user"></i>
                    <div data-i18n="Profile">Profil Saya</div>
                </a>
            </li>
            @endif

        @endif
    </ul>
</aside>
