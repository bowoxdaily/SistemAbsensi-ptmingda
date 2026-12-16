@extends('layouts.app')

@section('title', 'Daftar Karyawan')


@section('styles')
    <style>
        /* Modal Scroll Optimization */
        #karyawanModal .modal-body {
            -webkit-overflow-scrolling: touch;
            scroll-behavior: smooth;
        }

        /* Mobile Modal Adjustments */
        @media (max-width: 767px) {
            #karyawanModal .modal-dialog {
                margin: 0.5rem;
                max-width: calc(100% - 1rem);
            }

            #karyawanModal .modal-body {
                max-height: 65vh !important;
                padding: 1rem 0.75rem;
            }

            #karyawanModal .tab-content {
                margin-top: 0.75rem !important;
            }
        }

        /* Desktop Modal */
        @media (min-width: 768px) {
            #karyawanModal .modal-body {
                max-height: 75vh !important;
            }
        }

        /* Select2 dalam Modal */
        .select2-container {
            z-index: 9999;
        }

        .select2-dropdown {
            z-index: 10000;
        }

        /* Select2 di dalam modal Bootstrap */
        .modal .select2-container--default .select2-selection--single {
            height: calc(1.5em + 0.5rem + 2px);
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }

        .modal .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: calc(1.5em + 0.5rem);
            padding-left: 0;
        }

        .modal .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: calc(1.5em + 0.5rem);
        }

        /* Mobile card fix */
        .min-w-0 { min-width: 0; }

        /* Responsive Warning Letters (SP) Styling */
        #warningLettersContainer .table {
            font-size: 0.875rem;
        }

        /* Mobile: Card view for SP table */
        @media (max-width: 575px) {
            #warningLettersContainer {
                display: none !important;
            }

            #warningLettersCardView {
                display: block !important;
            }

            #warningLettersCardView .sp-card {
                border: 1px solid #dee2e6;
                border-radius: 0.375rem;
                padding: 1rem;
                margin-bottom: 0.75rem;
                background-color: #f8f9fa;
            }

            #warningLettersCardView .sp-card-header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 0.75rem;
                padding-bottom: 0.75rem;
                border-bottom: 2px solid #dee2e6;
            }

            #warningLettersCardView .sp-card-title {
                font-weight: 600;
                font-size: 0.95rem;
                word-break: break-word;
                flex: 1;
            }

            #warningLettersCardView .sp-card-status {
                margin-left: 0.5rem;
                flex-shrink: 0;
            }

            #warningLettersCardView .sp-card-body {
                font-size: 0.85rem;
            }

            #warningLettersCardView .sp-card-row {
                display: flex;
                justify-content: space-between;
                padding: 0.5rem 0;
                border-bottom: 1px solid #e9ecef;
            }

            #warningLettersCardView .sp-card-row:last-child {
                border-bottom: none;
            }

            #warningLettersCardView .sp-card-label {
                font-weight: 500;
                color: #6c757d;
                min-width: 100px;
            }

            #warningLettersCardView .sp-card-value {
                text-align: right;
                word-break: break-word;
                margin-left: 0.5rem;
            }
        }

        /* Desktop: Table view for SP */
        @media (min-width: 576px) {
            #warningLettersCardView {
                display: none !important;
            }

            #warningLettersContainer {
                display: block !important;
            }
        }

        /* Mobile: No SP message */
        #noWarningLettersMessage {
            padding: 1rem;
            text-align: center;
            border: 1px dashed #dee2e6;
            border-radius: 0.375rem;
            background-color: #f8f9fa;
        }

        @media (max-width: 575px) {
            #noWarningLettersMessage {
                padding: 1.5rem 1rem;
            }
        }

        /* Career history styles */
        #careerHistoryContainer .table {
            font-size: 0.875rem;
        }

        @media (max-width: 575px) {
            #careerHistoryContainer {
                display: none !important;
            }

            #careerHistoryCardView {
                display: block !important;
            }

            #careerHistoryCardView .career-card {
                border: 1px solid #dee2e6;
                border-radius: 0.375rem;
                padding: 0.9rem;
                margin-bottom: 0.75rem;
                background-color: #fff;
            }

            #careerHistoryCardView .career-card-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 0.6rem;
                padding-bottom: 0.6rem;
                border-bottom: 1px solid #e9ecef;
            }

            #careerHistoryCardView .career-card-row {
                display: flex;
                justify-content: space-between;
                gap: 0.5rem;
                padding: 0.35rem 0;
                font-size: 0.85rem;
            }

            #careerHistoryCardView .career-card-label {
                color: #6c757d;
                font-weight: 500;
                min-width: 92px;
            }

            #careerHistoryCardView .career-card-value {
                text-align: right;
                word-break: break-word;
            }
        }

        @media (min-width: 576px) {
            #careerHistoryCardView {
                display: none !important;
            }

            #careerHistoryContainer {
                display: block !important;
            }
        }
    </style>
@endsection

@section('content')
    @php
        $userRole = Auth::user()->role;
        $isViewer = $userRole === 'viewer';
        $isHr = in_array($userRole, ['manager', 'admin'], true);
    @endphp
    <div class="container-xxl flex-grow-1 container-p-y">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Daftar Karyawan</h4>
                <p class="text-muted mb-0 d-none d-md-block">{{ $isViewer ? 'Data karyawan (hanya lihat)' : 'Kelola data karyawan perusahaan' }}</p>
            </div>
            <div class="d-flex gap-2">
                @if(!$isViewer)
                <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#importModal">
                    <i class='bx bx-download me-1'></i> <span class="d-none d-sm-inline">Import</span>
                </button>
                <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#dataKosongModal">
                    <i class='bx bx-edit me-1'></i> <span class="d-none d-sm-inline">Lengkapi Data</span>
                </button>
                @endif
                <a href="#" class="btn btn-success btn-sm" id="exportBtn" onclick="exportKaryawan(); return false;">
                    <i class='bx bx-upload me-1'></i> <span class="d-none d-sm-inline">Export Excel</span>
                </a>
                @if(!$isViewer)
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#karyawanModal"
                    onclick="openCreateModal()">
                    <i class='bx bx-plus me-1'></i> <span class="d-none d-sm-inline">Tambah</span>
                </button>
                @endif
            </div>
        </div>

        <!-- Alert Messages -->
        <div id="alertContainer"></div>

        <!-- Filter Card -->
        <div class="card mb-3">
            <div class="card-body">
                <!-- Search Bar -->
                <div class="row mb-3">
                    <div class="col-12">
                        <div class="input-group">
                            <span class="input-group-text"><i class='bx bx-search'></i></span>
                            <input type="text" class="form-control" id="searchInput"
                                placeholder="Cari berdasarkan nama, kode karyawan, atau NIK...">
                            <button class="btn btn-outline-secondary" type="button" onclick="clearSearch()">
                                <i class='bx bx-x'></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Advanced Filters -->
                <div class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label for="filterDepartment" class="form-label small mb-1">Departemen</label>
                        <select class="form-select form-select-sm" id="filterDepartment" onchange="onFilterDepartmentChange()">
                            <option value="">Semua Departemen</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="filterSubDepartment" class="form-label small mb-1">Sub Departemen</label>
                        <select class="form-select form-select-sm" id="filterSubDepartment">
                            <option value="">Semua Sub Departemen</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filterPosition" class="form-label small mb-1">Posisi</label>
                        <select class="form-select form-select-sm" id="filterPosition">
                            <option value="">Semua Posisi</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filterStatus" class="form-label small mb-1">Status</label>
                        <select class="form-select form-select-sm" id="filterStatus">
                            <option value="">Semua Status</option>
                            <option value="active">Aktif</option>
                            <option value="inactive">Tidak Aktif</option>
                            <option value="resign">Resign</option>
                            <option value="mangkir">Mangkir</option>
                            <option value="gagal_probation">Gagal Probation</option>
                            <option value="pending">Pending</option>
                            <option value="phk">PHK</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filterBaju" class="form-label small mb-1">Status Baju</label>
                        <select class="form-select form-select-sm" id="filterBaju">
                            <option value="">Semua Status Baju</option>
                            <option value="ya">Dapat Baju</option>
                            <option value="tidak">Tidak Dapat</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filterProfilePhoto" class="form-label small mb-1">Foto Profil</label>
                        <select class="form-select form-select-sm" id="filterProfilePhoto">
                            <option value="">Semua Foto</option>
                            <option value="missing">Belum Upload</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filterWorkSchedule" class="form-label small mb-1">Jam Kerja</label>
                        <select class="form-select form-select-sm" id="filterWorkSchedule">
                            <option value="">Semua Jam Kerja</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-primary flex-grow-1" onclick="applyFilter()">
                                <i class='bx bx-filter-alt me-1'></i> Filter
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="resetFilter()"
                                title="Reset Filter">
                                <i class='bx bx-reset'></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div id="activeFilters" class="mt-3 d-none">
                    <small class="text-muted">Filter aktif:</small>
                    <div id="filterBadges" class="d-inline-flex gap-2 ms-2"></div>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <!-- Karyawan List Card -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Data Karyawan</h5>
                <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end">
                    @if(Auth::user()->role === 'manager')
                        <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#positionSalaryModal">
                            <i class="bx bx-edit-alt me-1"></i><span class="d-none d-md-inline">Atur Gaji UMK</span><span class="d-md-none">UMK</span>
                        </button>
                    @endif
                    <div class="d-flex align-items-center gap-2">
                        <small class="text-muted d-none d-md-inline">Tampilkan:</small>
                        <select class="form-select form-select-sm" id="perPageSelect" style="width: auto;"
                            onchange="changePerPage()">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="all">Semua</option>
                        </select>
                    </div>
                    <small class="text-muted" id="totalKaryawan">Total: 0</small>
                </div>
            </div>
            <div class="card-body p-0">
                <!-- Desktop View: Table -->
                <div class="d-none d-md-block">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" style="min-width: 900px;">
                            <thead>
                                <tr>
                                    <th style="width: 45px;">#</th>
                                    <th style="min-width: 110px;">Kode</th>
                                    <th style="min-width: 200px;">Nama</th>
                                    <th style="min-width: 130px;">Sub Departemen</th>
                                    <th style="min-width: 120px;">Posisi</th>
                                    <th style="min-width: 95px;" class="text-nowrap">Tgl. Join</th>
                                    <th style="min-width: 95px;" class="text-nowrap">Tgl. Keluar</th>
                                    <th style="min-width: 90px;" class="text-center">Status</th>
                                    <th style="min-width: 140px;" class="text-center">Rekomendasi</th>
                                    <th style="width: 55px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="table-border-bottom-0" id="karyawanTableBody">
                                <tr id="loadingRow">
                                    <td colspan="10" class="text-center py-4">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Mobile View: Card List -->
                <div class="d-md-none" id="karyawanCardList">
                    <div class="text-center py-4" id="loadingRowMobile">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div class="card-footer" id="paginationContainer" style="display: none;">
                <div
                    class="d-flex justify-content-center justify-content-md-between align-items-center flex-column flex-md-row gap-2">
                    <div class="text-muted small d-none d-md-block" id="paginationInfo"></div>
                    <div id="paginationLinks"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="positionSalaryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.karyawan.update-salary-base') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Atur Gaji UMK</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <label for="bulk_salary_base" class="form-label">Salary base baru (Rp)</label>
                        <input type="number" name="salary_base" id="bulk_salary_base" class="form-control" min="0" step="0.01" required>
                        <small class="text-muted">Berlaku untuk semua karyawan di semua jabatan.</small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-warning" type="submit" onclick="return confirm('Update salary base SEMUA karyawan di semua jabatan?')">Update Semua</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Form (simplified) -->
    <div class="modal fade" id="karyawanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <form id="karyawanForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Tambah Karyawan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                        <input type="hidden" id="karyawanId">

                        <!-- Tab Navigation - Mobile Optimized -->
                        <ul class="nav nav-tabs nav-fill flex-wrap" role="tablist">
                            <li class="nav-item">
                                <button type="button" class="nav-link active" role="tab" data-bs-toggle="tab"
                                    data-bs-target="#tabPersonal">
                                    <i class='bx bx-user d-md-inline'></i> <span
                                        class="d-none d-sm-inline">Pribadi</span><span class="d-sm-none">1</span>
                                </button>
                            </li>
                            <li class="nav-item">
                                <button type="button" class="nav-link" role="tab" data-bs-toggle="tab"
                                    data-bs-target="#tabPekerjaan">
                                    <i class='bx bx-briefcase d-md-inline'></i> <span
                                        class="d-none d-sm-inline">Pekerjaan</span><span class="d-sm-none">2</span>
                                </button>
                            </li>
                            <li class="nav-item">
                                <button type="button" class="nav-link" role="tab" data-bs-toggle="tab"
                                    data-bs-target="#tabKontak">
                                    <i class='bx bx-phone d-md-inline'></i> <span
                                        class="d-none d-sm-inline">Kontak</span><span class="d-sm-none">3</span>
                                </button>
                            </li>
                            <li class="nav-item">
                                <button type="button" class="nav-link" role="tab" data-bs-toggle="tab"
                                    data-bs-target="#tabAdministrasi">
                                    <i class='bx bx-file d-md-inline'></i> <span
                                        class="d-none d-sm-inline">Administrasi</span><span class="d-sm-none">4</span>
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content mt-3">
                            <!-- Tab Personal -->
                            <div class="tab-pane fade show active" id="tabPersonal" role="tabpanel">
                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-6 mb-2">
                                        <label for="employee_code" class="form-label small">Kode Karyawan <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" id="employee_code"
                                            name="employee_code">
                                        <div class="invalid-feedback" id="employee_codeError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <label for="nik" class="form-label small">NIK / KTP</label>
                                        <input type="text" class="form-control form-control-sm" id="nik"
                                            name="nik" maxlength="20">
                                        <div class="invalid-feedback" id="nikError"></div>
                                    </div>
                                </div>

                                <div class="mb-3" id="employeePhotoSection" style="display: none;">
                                    <label for="profile_photo" class="form-label small">Foto Profil Karyawan</label>
                                    <div class="d-flex align-items-center gap-3">
                                        <img id="employeePhotoPreview" src="" alt="Pilih foto profil"
                                            class="rounded-circle" role="button" tabindex="0" title="Klik untuk memilih foto"
                                            style="width: 64px; height: 64px; object-fit: cover; display: none; cursor: pointer;"
                                            onclick="document.getElementById('profile_photo').click()"
                                            onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.click(); }">
                                        <input type="file" class="form-control form-control-sm" id="profile_photo"
                                            accept="image/jpeg,image/png,image/webp">
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="uploadEmployeePhotoBtn"
                                            onclick="uploadEmployeePhoto()">Unggah</button>
                                    </div>
                                    <small class="text-muted">JPG, PNG, atau WebP; maksimal 10 MB.</small>
                                </div>

                                <div class="mb-2">
                                    <label for="name" class="form-label small">Nama Lengkap <span
                                            class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" id="name"
                                        name="name">
                                    <div class="invalid-feedback" id="nameError"></div>
                                </div>

                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-4 mb-2">
                                        <label for="gender" class="form-label small">Jenis Kelamin <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select form-select-sm" id="gender" name="gender">
                                            <option value="">Pilih...</option>
                                            <option value="L">Laki-laki</option>
                                            <option value="P">Perempuan</option>
                                        </select>
                                        <div class="invalid-feedback" id="genderError"></div>
                                    </div>
                                    <div class="col-sm-4 mb-2">
                                        <label for="birth_place" class="form-label small">Tempat Lahir <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" id="birth_place"
                                            name="birth_place">
                                        <div class="invalid-feedback" id="birth_placeError"></div>
                                    </div>
                                    <div class="col-sm-4 mb-2">
                                        <label for="birth_date" class="form-label small">Tanggal Lahir <span
                                                class="text-danger">*</span></label>
                                        <input type="date" class="form-control form-control-sm" id="birth_date"
                                            name="birth_date">
                                        <div class="invalid-feedback" id="birth_dateError"></div>
                                    </div>
                                </div>

                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-6 mb-2">
                                        <label for="marital_status" class="form-label small">Status Perkawinan <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select form-select-sm" id="marital_status"
                                            name="marital_status">
                                            <option value="">Pilih...</option>
                                            <option value="Belum Menikah">Belum Menikah</option>
                                            <option value="Menikah">Menikah</option>
                                            <option value="Duda">Duda</option>
                                            <option value="Janda">Janda</option>
                                        </select>
                                        <div class="invalid-feedback" id="marital_statusError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <label for="tanggungan_anak" class="form-label small">Tanggungan Anak</label>
                                        <input type="number" class="form-control form-control-sm" id="tanggungan_anak"
                                            name="tanggungan_anak" min="0" value="0">
                                        <div class="invalid-feedback" id="tanggungan_anakError"></div>
                                    </div>
                                </div>

                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-6 mb-2">
                                        <label for="agama" class="form-label small">Agama</label>
                                        <select class="form-select form-select-sm" id="agama" name="agama">
                                            <option value="">Pilih...</option>
                                            <option value="Islam">Islam</option>
                                            <option value="Kristen">Kristen</option>
                                            <option value="Katolik">Katolik</option>
                                            <option value="Hindu">Hindu</option>
                                            <option value="Buddha">Buddha</option>
                                            <option value="Konghucu">Konghucu</option>
                                        </select>
                                        <div class="invalid-feedback" id="agamaError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <label for="bangsa" class="form-label small">Kebangsaan</label>
                                        <input type="text" class="form-control form-control-sm" id="bangsa"
                                            name="bangsa" placeholder="Contoh: Indonesia">
                                        <div class="invalid-feedback" id="bangsaError"></div>
                                    </div>
                                </div>

                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-6 mb-2">
                                        <label for="status_kependudukan" class="form-label small">Status
                                            Kependudukan</label>
                                        <select class="form-select form-select-sm" id="status_kependudukan"
                                            name="status_kependudukan">
                                            <option value="">Pilih...</option>
                                            <option value="WNI">WNI</option>
                                            <option value="WNA">WNA</option>
                                        </select>
                                        <div class="invalid-feedback" id="status_kependudukanError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <label for="nama_ibu_kandung" class="form-label small">Nama Ibu Kandung</label>
                                        <input type="text" class="form-control form-control-sm" id="nama_ibu_kandung"
                                            name="nama_ibu_kandung">
                                        <div class="invalid-feedback" id="nama_ibu_kandungError"></div>
                                    </div>
                                </div>

                                <div class="mb-2">
                                    <label for="kartu_keluarga" class="form-label small">Nomor Kartu Keluarga</label>
                                    <input type="text" class="form-control form-control-sm" id="kartu_keluarga"
                                        name="kartu_keluarga" maxlength="20">
                                    <div class="invalid-feedback" id="kartu_keluargaError"></div>
                                </div>
                            </div>

                            <!-- Tab Pekerjaan -->
                            <div class="tab-pane fade" id="tabPekerjaan" role="tabpanel">
                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-6 mb-2">
                                        <label for="department_id" class="form-label small">Departemen <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select form-select-sm" id="department_id"
                                            name="department_id">
                                            <option value="">Pilih Departemen...</option>
                                        </select>
                                        <div class="invalid-feedback" id="department_idError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <label for="sub_department_id" class="form-label small">Sub Departemen /
                                            Bagian</label>
                                        <select class="form-select form-select-sm" id="sub_department_id"
                                            name="sub_department_id">
                                            <option value="">Pilih Sub Departemen...</option>
                                        </select>
                                        <div class="invalid-feedback" id="sub_department_idError"></div>
                                    </div>
                                </div>

                                <div class="mb-2">
                                    <label for="position_id" class="form-label small">Posisi <span
                                            class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm" id="position_id" name="position_id">
                                        <option value="">Pilih Posisi...</option>
                                    </select>
                                    <div class="invalid-feedback" id="position_idError"></div>
                                </div>

                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-4 mb-2">
                                        <label for="join_date" class="form-label small">Tanggal Bergabung <span
                                                class="text-danger">*</span></label>
                                        <input type="date" class="form-control form-control-sm" id="join_date"
                                            name="join_date">
                                        <div class="invalid-feedback" id="join_dateError"></div>
                                    </div>
                                    <div class="col-sm-4 mb-2">
                                        <label for="employment_status" class="form-label small">Status Kerja <span
                                                class="text-danger">*</span></label>
                                        <!-- Updated 2026-02-14: Added Mangkir and Gagal Probation -->
                                        <select class="form-select form-select-sm" id="employment_status"
                                            name="employment_status">
                                            <option value="">Pilih...</option>
                                            <option value="Tetap">Tetap</option>
                                            <option value="Kontrak">Kontrak</option>
                                            <option value="Probation">Probation</option>
                                            <option value="Mangkir">Mangkir</option>
                                            <option value="Gagal Probation">Gagal Probation</option>
                                        </select>
                                        <div class="invalid-feedback" id="employment_statusError"></div>
                                    </div>
                                    <div class="col-sm-4 mb-2">
                                        <label for="serikat" class="form-label small">Status Serikat <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select form-select-sm" id="serikat" name="serikat">
                                            <option value="">Pilih...</option>
                                            <option value="Serikat GARTEKS">Serikat GARTEKS</option>
                                            <option value="Non Serikat">Non Serikat</option>
                                        </select>
                                        <div class="invalid-feedback" id="serikatError"></div>
                                    </div>
                                </div>

                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-6 mb-2">
                                        <label for="work_schedule_id" class="form-label small">Jadwal Kerja <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select form-select-sm" id="work_schedule_id"
                                            name="work_schedule_id">
                                            <option value="">Pilih Jadwal...</option>
                                        </select>
                                        <div class="invalid-feedback" id="work_schedule_idError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <label for="lulusan_sekolah" class="form-label small">Pendidikan Terakhir</label>
                                        <select class="form-select form-select-sm" id="lulusan_sekolah"
                                            name="lulusan_sekolah">
                                            <option value="">Pilih Pendidikan...</option>
                                            <option value="SD">SD</option>
                                            <option value="SMP">SMP</option>
                                            <option value="SMA">SMA</option>
                                            <option value="D1">D1</option>
                                            <option value="D2">D2</option>
                                            <option value="D3">D3</option>
                                            <option value="D4/S1">D4/S1</option>
                                            <option value="S2">S2</option>
                                        </select>
                                        <div class="invalid-feedback" id="lulusan_sekolahError"></div>
                                    </div>
                                </div>

                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-6 mb-2">
                                        <label for="status" class="form-label small">Status Karyawan <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select form-select-sm" id="status" name="status"
                                            onchange="toggleResignDate()">
                                            <option value="">Pilih...</option>
                                            <option value="active">Aktif</option>
                                            <option value="inactive">Tidak Aktif</option>
                                            <option value="resign">Resign</option>
                                            <option value="mangkir">Mangkir</option>
                                            <option value="gagal_probation">Gagal Probation</option>
                                            <option value="pending">Pending</option>
                                            <option value="phk">PHK</option>
                                        </select>
                                        <div class="invalid-feedback" id="statusError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2" id="terminationRecommendationContainer" style="display: none;">
                                        <label for="termination_recommendation" class="form-label small">Rekomendasi</label>
                                        <select class="form-select form-select-sm" id="termination_recommendation" name="termination_recommendation">
                                            <option value="">Pilih...</option>
                                            <option value="can_rehire">DIREKOMENDASIKAN</option>
                                            <option value="considered">DI PERTIMBANGKAN</option>
                                            <option value="not_recommended">TIDAK DIREKOMENDASIKAN</option>
                                            <option value="blacklist">BLACKLIST</option>
                                        </select>
                                        <div class="invalid-feedback" id="termination_recommendationError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2" id="resignDateContainer" style="display: none;">
                                        <label for="tanggal_resign" class="form-label small">Tanggal Resign</label>
                                        <input type="date" class="form-control form-control-sm" id="tanggal_resign"
                                            name="tanggal_resign">
                                        <div class="invalid-feedback" id="tanggal_resignError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2" id="phkDateContainer" style="display: none;">
                                        <label for="tanggal_phk" class="form-label small">Tanggal PHK</label>
                                        <input type="date" class="form-control form-control-sm" id="tanggal_phk"
                                            name="tanggal_phk">
                                        <div class="invalid-feedback" id="tanggal_phkError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2" id="mangkirDateContainer" style="display: none;">
                                        <label for="tanggal_mangkir" class="form-label small">Tanggal Mangkir</label>
                                        <input type="date" class="form-control form-control-sm" id="tanggal_mangkir"
                                            name="tanggal_mangkir">
                                        <div class="invalid-feedback" id="tanggal_mangkirError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2" id="gagalProbDateContainer" style="display: none;">
                                        <label for="tanggal_gagal_probation" class="form-label small">Tanggal Gagal Probation</label>
                                        <input type="date" class="form-control form-control-sm" id="tanggal_gagal_probation"
                                            name="tanggal_gagal_probation">
                                        <div class="invalid-feedback" id="tanggal_gagal_probationError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2" id="pendingDateContainer" style="display: none;">
                                        <label for="tanggal_pending" class="form-label small">Tanggal Pending</label>
                                        <input type="date" class="form-control form-control-sm" id="tanggal_pending"
                                            name="tanggal_pending">
                                        <div class="invalid-feedback" id="tanggal_pendingError"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tab Kontak -->
                            <div class="tab-pane fade" id="tabKontak" role="tabpanel">
                                <div class="mb-2">
                                    <label for="address" class="form-label small">Alamat Lengkap <span
                                            class="text-danger">*</span></label>
                                    <textarea class="form-control form-control-sm" id="address" name="address" rows="2"></textarea>
                                    <div class="invalid-feedback" id="addressError"></div>
                                </div>

                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-3 mb-2">
                                        <label for="province" class="form-label small">Provinsi <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" id="province"
                                            name="province">
                                        <div class="invalid-feedback" id="provinceError"></div>
                                    </div>
                                    <div class="col-sm-3 mb-2">
                                        <label for="kabupaten" class="form-label small">Kabupaten/Kota</label>
                                        <input type="text" class="form-control form-control-sm" id="kabupaten"
                                            name="kabupaten" placeholder="Opsional">
                                        <div class="invalid-feedback" id="kabupatenError"></div>
                                    </div>
                                    <div class="col-sm-3 mb-2">
                                        <label for="kecamatan" class="form-label small">Kecamatan</label>
                                        <input type="text" class="form-control form-control-sm" id="kecamatan"
                                            name="kecamatan" placeholder="Opsional">
                                        <div class="invalid-feedback" id="kecamatanError"></div>
                                    </div>
                                    <div class="col-sm-3 mb-2">
                                        <label for="desa" class="form-label small">Desa/Kelurahan</label>
                                        <input type="text" class="form-control form-control-sm" id="desa"
                                            name="desa" placeholder="Opsional">
                                        <div class="invalid-feedback" id="desaError"></div>
                                    </div>
                                </div>

                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-4 mb-2">
                                        <label for="city" class="form-label small">Kota <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" id="city"
                                            name="city">
                                        <div class="invalid-feedback" id="cityError"></div>
                                    </div>
                                    <div class="col-sm-4 mb-2">
                                        <label for="postal_code" class="form-label small">Kode Pos <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" id="postal_code"
                                            name="postal_code">
                                        <div class="invalid-feedback" id="postal_codeError"></div>
                                    </div>
                                </div>

                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-6 mb-2">
                                        <label for="phone" class="form-label small">Nomor HP <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" id="phone"
                                            name="phone">
                                        <div class="invalid-feedback" id="phoneError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <label for="email" class="form-label small">Email <span
                                                class="text-danger">*</span></label>
                                        <input type="email" class="form-control form-control-sm" id="email"
                                            name="email">
                                        <div class="invalid-feedback" id="emailError"></div>
                                    </div>
                                </div>

                                <hr class="my-2">
                                <h6 class="mb-2 small fw-bold">Kontak Darurat</h6>
                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-6 mb-2">
                                        <label for="emergency_contact_name" class="form-label small">Nama <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm"
                                            id="emergency_contact_name" name="emergency_contact_name">
                                        <div class="invalid-feedback" id="emergency_contact_nameError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <label for="emergency_contact_phone" class="form-label small">Nomor <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm"
                                            id="emergency_contact_phone" name="emergency_contact_phone">
                                        <div class="invalid-feedback" id="emergency_contact_phoneError"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tab Administrasi -->
                            <div class="tab-pane fade" id="tabAdministrasi" role="tabpanel">
                                <h6 class="text-primary mb-2 small fw-bold">Komponen Gaji</h6>
                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-4 mb-2">
                                        <label for="salary_base" class="form-label small">Upah Pokok (Rp)</label>
                                        <input type="number" class="form-control form-control-sm" id="salary_base"
                                            name="salary_base" min="0" step="0.01" value="0">
                                        <div class="invalid-feedback" id="salary_baseError"></div>
                                    </div>
                                    <div class="col-sm-4 mb-2">
                                        <label for="allowance_position" class="form-label small">Tunjangan Jabatan
                                            (Rp)</label>
                                        <input type="number" class="form-control form-control-sm" id="allowance_position"
                                            name="allowance_position" min="0" step="0.01" value="0">
                                        <div class="invalid-feedback" id="allowance_positionError"></div>
                                    </div>
                                    <div class="col-sm-4 mb-2">
                                        <label for="bonus" class="form-label small">Tunjangan Bonus (Rp)</label>
                                        <input type="number" class="form-control form-control-sm" id="bonus"
                                            name="bonus" min="0" step="0.01" value="0">
                                        <div class="invalid-feedback" id="bonusError"></div>
                                    </div>
                                </div>
                                <div class="alert alert-info p-2">
                                    <small><i class='bx bx-info-circle'></i> Total Gaji = Upah Pokok + Tunjangan Jabatan +
                                        Bonus. Gaji/Jam = (Pokok + TjJabatan) / 173, Gaji/Hari = Total Gaji / 21.</small>
                                </div>

                                <hr class="my-2">
                                <h6 class="text-primary mb-2 small fw-bold">Data Keuangan</h6>
                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-6 mb-2">
                                        <label for="bank" class="form-label small">Nama Bank</label>
                                        <input type="text" class="form-control form-control-sm" id="bank"
                                            name="bank" placeholder="BCA">
                                        <div class="invalid-feedback" id="bankError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <label for="nomor_rekening" class="form-label small">Nomor Rekening</label>
                                        <input type="text" class="form-control form-control-sm" id="nomor_rekening"
                                            name="nomor_rekening">
                                        <div class="invalid-feedback" id="nomor_rekeningError"></div>
                                    </div>
                                </div>

                                <hr class="my-2">
                                <h6 class="text-primary mb-2 small fw-bold">Data Administrasi & Pajak</h6>
                                <div class="mb-2">
                                    <label for="tax_npwp" class="form-label small">Nomor NPWP</label>
                                    <input type="text" class="form-control form-control-sm" id="tax_npwp"
                                        name="tax_npwp" placeholder="12.345.678.9-012.345">
                                    <div class="invalid-feedback" id="tax_npwpError"></div>
                                </div>

                                <div class="row g-2 g-md-3">
                                    <div class="col-sm-6 mb-2">
                                        <label for="bpjs_kesehatan" class="form-label small">No. BPJS Kesehatan</label>
                                        <input type="text" class="form-control form-control-sm" id="bpjs_kesehatan"
                                            name="bpjs_kesehatan">
                                        <div class="invalid-feedback" id="bpjs_kesehatanError"></div>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <label for="bpjs_ketenagakerjaan" class="form-label small">No. BPJS
                                            Ketenagakerjaan</label>
                                        <input type="text" class="form-control form-control-sm"
                                            id="bpjs_ketenagakerjaan" name="bpjs_ketenagakerjaan">
                                        <div class="invalid-feedback" id="bpjs_ketenagakerjaanError"></div>
                                    </div>
                                </div>

                                <div class="alert alert-info p-2 mt-2">
                                    <small><i class='bx bx-info-circle'></i> Data BPJS diubah melalui menu Data BPJS, data baju melalui menu Data Baju, data MCU melalui menu Data MCU.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <span class="spinner-border spinner-border-sm me-1 d-none" id="submitSpinner"></span>
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="profilePhotoModal" tabindex="-1" aria-labelledby="profilePhotoModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="profilePhotoModalTitle">Foto Profil</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="profilePhotoModalImage" src="" alt="Foto profil ukuran penuh" class="img-fluid rounded" style="max-height: 70vh;">
                </div>
                <div class="modal-footer">
                    <a id="profilePhotoDownload" class="btn btn-primary" href="" download>Unduh Foto</a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Detail Modal -->
    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Karyawan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <button type="button" class="btn p-0 border-0 bg-transparent" id="detailProfilePhotoButton"
                            aria-label="Lihat foto profil ukuran penuh" data-bs-toggle="modal" data-bs-target="#profilePhotoModal">
                            <img id="detailProfilePhoto" src="{{ asset('sneat-1.0.0/assets/img/avatars/1.png') }}" alt="Foto profil karyawan"
                                class="rounded-circle" width="88" height="88" style="object-fit: cover; cursor: zoom-in;">
                        </button>
                        <div>
                            <h5 id="detailProfileName" class="mb-1"></h5>
                            <span id="detailProfileCode" class="text-muted"></span>
                        </div>
                    </div>
                    <div class="row">
                        <!-- Column 1 -->
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Identitas Pribadi</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <th width="45%">Kode Karyawan</th>
                                    <td id="detailEmployeeCode">-</td>
                                </tr>
                                <tr>
                                    <th>NIK / KTP</th>
                                    <td id="detailNik">-</td>
                                </tr>
                                <tr>
                                    <th>Nama Lengkap</th>
                                    <td id="detailName">-</td>
                                </tr>
                                <tr>
                                    <th>Jenis Kelamin</th>
                                    <td id="detailGender">-</td>
                                </tr>
                                <tr>
                                    <th>Tempat, Tanggal Lahir</th>
                                    <td id="detailBirth">-</td>
                                </tr>
                                <tr>
                                    <th>Agama</th>
                                    <td id="detailAgama">-</td>
                                </tr>
                                <tr>
                                    <th>Kebangsaan</th>
                                    <td id="detailBangsa">-</td>
                                </tr>
                                <tr>
                                    <th>Status Kependudukan</th>
                                    <td id="detailStatusKependudukan">-</td>
                                </tr>
                                <tr>
                                    <th>Status Perkawinan</th>
                                    <td id="detailMaritalStatus">-</td>
                                </tr>
                                <tr>
                                    <th>Tanggungan Anak</th>
                                    <td id="detailTanggunganAnak">-</td>
                                </tr>
                                <tr>
                                    <th>Nama Ibu Kandung</th>
                                    <td id="detailNamaIbuKandung">-</td>
                                </tr>
                                <tr>
                                    <th>Nomor Kartu Keluarga</th>
                                    <td id="detailKartuKeluarga">-</td>
                                </tr>
                            </table>

                            <h6 class="text-primary mb-3 mt-4">Data Pekerjaan</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <th width="45%">Departemen</th>
                                    <td id="detailDepartment">-</td>
                                </tr>
                                <tr>
                                    <th>Sub Departemen</th>
                                    <td id="detailSubDepartment">-</td>
                                </tr>
                                <tr>
                                    <th>Posisi</th>
                                    <td id="detailPosition">-</td>
                                </tr>
                                <tr>
                                    <th>Pendidikan Terakhir</th>
                                    <td id="detailLulusanSekolah">-</td>
                                </tr>
                                <tr>
                                    <th>Tanggal Bergabung</th>
                                    <td id="detailJoinDate">-</td>
                                </tr>
                                <tr>
                                    <th>Status Kerja</th>
                                    <td id="detailEmploymentStatus">-</td>
                                </tr>
                                <tr>
                                    <th>Status Serikat</th>
                                    <td id="detailSerikat">-</td>
                                </tr>
                                <tr>
                                    <th>Jadwal Kerja</th>
                                    <td id="detailShiftType">-</td>
                                </tr>
                                <tr>
                                    <th>Status Karyawan</th>
                                    <td id="detailStatus">-</td>
                                </tr>
                                <tr id="detailTerminationRecommendationRow" style="display: none;">
                                    <th>Rekomendasi</th>
                                    <td id="detailTerminationRecommendation">-</td>
                                </tr>
                                <tr id="detailResignDateRow" style="display: none;">
                                    <th>Tanggal Resign</th>
                                    <td id="detailTanggalResign">-</td>
                                </tr>
                                <tr id="detailPhkDateRow" style="display: none;">
                                    <th>Tanggal PHK</th>
                                    <td id="detailTanggalPhk">-</td>
                                </tr>
                                <tr id="detailMangkirDateRow" style="display: none;">
                                    <th>Tanggal Mangkir</th>
                                    <td id="detailTanggalMangkir">-</td>
                                </tr>
                                <tr id="detailGagalProbDateRow" style="display: none;">
                                    <th>Tanggal Gagal Probation</th>
                                    <td id="detailTanggalGagalProb">-</td>
                                </tr>
                                <tr id="detailPendingDateRow" style="display: none;">
                                    <th>Tanggal Pending</th>
                                    <td id="detailTanggalPending">-</td>
                                </tr>
                            </table>
                        </div>

                        <!-- Column 2 -->
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Kontak & Alamat</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <th width="45%">Alamat Lengkap</th>
                                    <td id="detailAddress">-</td>
                                </tr>
                                <tr>
                                    <th>Provinsi</th>
                                    <td id="detailProvince">-</td>
                                </tr>
                                <tr>
                                    <th>Kabupaten/Kota</th>
                                    <td id="detailKabupaten">-</td>
                                </tr>
                                <tr>
                                    <th>Kecamatan</th>
                                    <td id="detailKecamatan">-</td>
                                </tr>
                                <tr>
                                    <th>Desa/Kelurahan</th>
                                    <td id="detailDesa">-</td>
                                </tr>
                                <tr>
                                    <th>Kota</th>
                                    <td id="detailCity">-</td>
                                </tr>
                                <tr>
                                    <th>Kode Pos</th>
                                    <td id="detailPostalCode">-</td>
                                </tr>
                                <tr>
                                    <th>Nomor HP</th>
                                    <td id="detailPhone">-</td>
                                </tr>
                                <tr>
                                    <th>Email</th>
                                    <td id="detailEmail">-</td>
                                </tr>
                            </table>

                            <h6 class="text-primary mb-3 mt-4">Kontak Darurat</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <th width="45%">Nama</th>
                                    <td id="detailEmergencyName">-</td>
                                </tr>
                                <tr>
                                    <th>Nomor Telepon</th>
                                    <td id="detailEmergencyPhone">-</td>
                                </tr>
                            </table>

                            <h6 class="text-primary mb-3 mt-4">Data Keuangan</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <th width="45%">Nama Bank</th>
                                    <td id="detailBank">-</td>
                                </tr>
                                <tr>
                                    <th>Nomor Rekening</th>
                                    <td id="detailNomorRekening">-</td>
                                </tr>
                            </table>

                            <h6 class="text-primary mb-3 mt-4">Komponen Gaji</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <th width="45%">Upah Pokok</th>
                                    <td id="detailSalaryBase">-</td>
                                </tr>
                                <tr>
                                    <th>Tunjangan Jabatan</th>
                                    <td id="detailAllowancePosition">-</td>
                                </tr>
                                <tr>
                                    <th>Tunjangan Bonus</th>
                                    <td id="detailBonus">-</td>
                                </tr>
                            </table>

                            <h6 class="text-primary mb-3 mt-4">Data Administrasi & Pajak</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <th width="45%">Nomor NPWP</th>
                                    <td id="detailTaxNpwp">-</td>
                                </tr>
                                <tr>
                                    <th>BPJS Kesehatan</th>
                                    <td id="detailBpjsKesehatan">-</td>
                                </tr>
                                <tr>
                                    <th>BPJS Ketenagakerjaan</th>
                                    <td id="detailBpjsKetenagakerjaan">-</td>
                                </tr>
                                <tr>
                                    <th>Status Baju</th>
                                    <td id="detailStatusBaju">-</td>
                                </tr>
                                <tr>
                                    <th>Ukuran Baju</th>
                                    <td id="detailBajuUkuran">-</td>
                                </tr>
                                <tr>
                                    <th>Qty Baju</th>
                                    <td id="detailBajuQty">-</td>
                                </tr>
                            </table>

                            <h6 class="text-primary mb-3 mt-4">Riwayat MCU</h6>
                            <div id="detailMcuRows" class="text-muted">-</div>

                            <h6 class="text-primary mb-3 mt-4">Cuti Tahunan</h6>
                            <table class="table table-sm table-borderless">
                                <tr><th width="45%">Hak Cuti</th><td id="detailAnnualLeaveEntitlement">-</td></tr>
                                <tr><th>Hutang Cuti Tahunan</th><td id="detailAnnualLeaveDebt">-</td></tr>
                                <tr><th>Tanggal Hutang Cuti Tahunan</th><td id="detailAnnualLeaveDebtDates">-</td></tr>
                                <tr><th>Periode Hak</th><td id="detailAnnualLeavePeriod">-</td></tr>
                                <tr><th>Terpakai</th><td id="detailAnnualLeaveUsed">-</td></tr>
                                <tr><th>Tanggal pemakaian</th><td id="detailAnnualLeaveUsedDates">-</td></tr>
                                <tr><th>Sisa</th><td id="detailAnnualLeaveRemaining">-</td></tr>
                            </table>

                            <h6 class="text-primary mb-3 mt-4">Rekap Absensi</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <th width="45%">Hadir</th>
                                    <td id="detailAttendanceHadir">0</td>
                                </tr>
                                <tr>
                                    <th>Alpa</th>
                                    <td id="detailAttendanceAlpha">0</td>
                                </tr>
                                <tr>
                                    <th>Sakit</th>
                                    <td id="detailAttendanceSakit">0</td>
                                </tr>
                                <tr>
                                    <th>Izin</th>
                                    <td id="detailAttendanceIzin">0</td>
                                </tr>
                            </table>

                            <h6 class="text-primary mb-3 mt-4">Data Peringatan (SP) <span class="badge bg-warning text-dark" id="warningLetterBadge" style="display: none;"></span></h6>
                            
                            <!-- Desktop: Table View -->
                            <div id="warningLettersContainer" style="display: none;">
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered" id="warningLettersTable">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Nomor SP</th>
                                                <th>Jenis SP</th>
                                                <th>Tanggal Terbit</th>
                                                <th>Pelanggaran</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody id="warningLettersBody">
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Mobile: Card View -->
                            <div id="warningLettersCardView" style="display: none;">
                                <div id="warningLettersCardBody">
                                </div>
                            </div>

                            <!-- Empty State -->
                            <div id="noWarningLettersMessage">
                                <p class="text-muted mb-0"><i class="bx bx-check-circle"></i> Tidak ada SP</p>
                            </div>

                            @if($isHr)
                            <h6 class="text-primary mb-3 mt-4">Riwayat Karir <span class="badge bg-info text-white" id="careerHistoryBadge" style="display: none;"></span></h6>

                            <!-- Desktop: Table View -->
                            <div id="careerHistoryContainer" style="display: none;">
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered" id="careerHistoryTable">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Tanggal Efektif</th>
                                                <th>Tanggal Ubah</th>
                                                <th>Posisi Lama</th>
                                                <th>Posisi Baru</th>
                                                <th>Jenis</th>
                                                <th>Catatan</th>
                                                <th width="70">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="careerHistoryBody">
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Mobile: Card View -->
                            <div id="careerHistoryCardView" style="display: none;">
                                <div id="careerHistoryCardBody"></div>
                            </div>

                            <!-- Empty State -->
                            <div id="noCareerHistoryMessage">
                                <p class="text-muted mb-0"><i class="bx bx-briefcase"></i> Belum ada riwayat karir</p>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    @if($isHr)
    <div class="modal fade" id="careerEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="careerEditForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Riwayat Karir</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="careerEmployeeId">
                        <input type="hidden" id="careerId">
                        <input type="hidden" id="careerPreviousPositionId">
                        <input type="hidden" id="careerNewPositionId">

                        <div class="mb-3">
                            <label for="careerEffectiveDate" class="form-label">Tanggal Efektif <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="careerEffectiveDate" required>
                        </div>

                        <div class="mb-3">
                            <label for="careerMovementType" class="form-label">Jenis Perubahan <span class="text-danger">*</span></label>
                            <select class="form-select" id="careerMovementType" required>
                                <option value="promosi">Promosi</option>
                                <option value="mutasi">Mutasi</option>
                                <option value="demosi">Demosi</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="careerNotes" class="form-label">Catatan</label>
                            <textarea class="form-control" id="careerNotes" rows="3" placeholder="Opsional"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- Import Modal -->
    <div class="modal fade" id="importModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="importForm" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title">Import Data Karyawan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class='bx bx-info-circle me-2'></i>
                            <strong>Petunjuk:</strong>
                            <ol class="mb-0 mt-2 ps-3">
                                <li>Download template Excel terlebih dahulu</li>
                                <li>Isi data karyawan sesuai format template</li>
                                <li>Upload file Excel yang sudah diisi</li>
                                <li>Pastikan Departemen dan Posisi sudah ada di database</li>
                            </ol>
                        </div>

                        <div class="mb-3">
                            <a href="{{ route('admin.karyawan.template') }}" class="btn btn-sm btn-outline-primary w-100">
                                <i class='bx bx-download me-1'></i> Download Template Excel
                            </a>
                        </div>

                        <div class="mb-3">
                            <label for="import_file" class="form-label">Pilih File Excel <span
                                    class="text-danger">*</span></label>
                            <input type="file" class="form-control" id="import_file" name="file"
                                accept=".xlsx,.xls" required>
                            <small class="text-muted">Format: .xlsx atau .xls (Max 2MB)</small>
                            <div class="invalid-feedback" id="fileError"></div>
                        </div>

                        <div id="importProgress" class="d-none">
                            <div class="progress">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar"
                                    style="width: 100%"></div>
                            </div>
                            <p class="text-center mt-2 mb-0">Sedang mengimport data...</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="importBtn">
                            <i class='bx bx-upload me-1'></i> Import Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="dataKosongModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="dataKosongForm" enctype="multipart/form-data">
                    <div class="modal-header bg-warning-subtle border-0">
                        <div class="d-flex align-items-center gap-3">
                            <span class="rounded-circle bg-warning text-white p-2 lh-1"><i class="bx bx-user-check fs-4"></i></span>
                            <div>
                                <h5 class="modal-title mb-1">Lengkapi Data Karyawan</h5>
                                <small class="text-muted">Perbarui data profil secara massal melalui Excel</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted mb-3">Sistem menampilkan karyawan aktif dengan data kosong. Isi kolom yang diperlukan, lalu unggah file yang sama.</p>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <span class="badge bg-label-primary">Identitas</span>
                            <span class="badge bg-label-info">Pendidikan</span>
                            <span class="badge bg-label-success">Alamat & Kontak</span>
                            <span class="badge bg-label-warning">Rekening & BPJS</span>
                        </div>
                        <a href="{{ route('admin.karyawan.export-data-kosong') }}" class="btn btn-primary w-100 mb-3">
                            <i class='bx bx-download me-1'></i> Unduh Template Data Kosong
                        </a>
                        <label for="data_kosong_file" class="form-label fw-semibold">Unggah file Excel yang sudah diisi</label>
                        <input type="file" class="form-control" id="data_kosong_file" accept=".xlsx,.xls" required>
                        <small class="text-muted d-block mt-2"><i class="bx bx-info-circle me-1"></i>Kolom kosong atau tanda “-” tidak akan menimpa data lama.</small>
                        <div id="dataKosongProgress" class="d-none text-center text-primary mt-3"><span class="spinner-border spinner-border-sm me-2"></span>Sedang memperbarui data...</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="dataKosongBtn">Perbarui Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const isViewer = {{ $isViewer ? 'true' : 'false' }};
        const isHr = {{ $isHr ? 'true' : 'false' }};
        let currentPage = 1;
        let karyawanModal, detailModal, importModal, careerEditModal;
        let activeCareerEmployeeId = null;
        let activeCareerHistory = [];
        let masterData = {};
        let currentFilters = {
            department_id: '',
            sub_department_id: '',
            position_id: '',
            status: '',
            work_schedule_id: '',
            baju: '',
            profile_photo: '',
            search: ''
        };
        let perPage = 10;
        let searchTimeout = null;

        $(document).ready(function() {
            karyawanModal = new bootstrap.Modal(document.getElementById('karyawanModal'));
            detailModal = new bootstrap.Modal(document.getElementById('detailModal'));
            importModal = new bootstrap.Modal(document.getElementById('importModal'));
            if (isHr && document.getElementById('careerEditModal')) {
                careerEditModal = new bootstrap.Modal(document.getElementById('careerEditModal'));
            }
            loadMasterData();
            loadKaryawans();

            // Initialize Select2 on modal shown
            $('#karyawanModal').on('shown.bs.modal', function() {
                // Wait a bit to ensure masterData is loaded
                setTimeout(function() {
                    // Initialize department Select2 if not already done
                    if (!$('#department_id').hasClass('select2-hidden-accessible')) {
                        populateDepartments();
                    }
                    // Initialize sub_department Select2 if not already done
                    if (!$('#sub_department_id').hasClass('select2-hidden-accessible')) {
                        const deptId = $('#department_id').val();
                        populateSubDepartments(deptId || null);
                    }
                }, 100);
            });

            // Destroy Select2 when modal is hidden to prevent memory leaks
            $('#karyawanModal').on('hidden.bs.modal', function() {
                const deptSelect = $('#department_id');
                const subDeptSelect = $('#sub_department_id');
                
                if (deptSelect.hasClass('select2-hidden-accessible')) {
                    deptSelect.select2('destroy');
                }
                if (subDeptSelect.hasClass('select2-hidden-accessible')) {
                    subDeptSelect.select2('destroy');
                }
            });

            // Auto-scroll to top when switching tabs (mobile friendly)
            $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
                const modalBody = $('#karyawanModal .modal-body');
                modalBody.animate({
                    scrollTop: 0
                }, 300);
            });

            // Search input with debounce
            $('#searchInput').on('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function() {
                    currentFilters.search = $('#searchInput').val();
                    updateFilterBadges();
                    loadKaryawans(1);
                }, 500); // 500ms debounce
            });

            $('#karyawanForm').on('submit', function(e) {
                e.preventDefault();
                saveKaryawan();
            });
            $('#importForm').on('submit', function(e) {
                e.preventDefault();
                importKaryawan();
            });

            $('#dataKosongForm').on('submit', function(e) {
                e.preventDefault();
                const file = $('#data_kosong_file')[0].files[0];
                if (!file) return;
                const formData = new FormData();
                formData.append('file', file);
                $('#dataKosongBtn').prop('disabled', true);
                $('#dataKosongProgress').removeClass('d-none');
                $.ajax({
                    url: '{{ route('admin.karyawan.import-data-kosong') }}',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(response) {
                        bootstrap.Modal.getInstance(document.getElementById('dataKosongModal')).hide();
                        Swal.fire('Berhasil!', response.message, 'success');
                        $('#dataKosongForm')[0].reset();
                        loadKaryawans(1);
                    },
                    error: function(xhr) {
                        const errors = xhr.responseJSON?.errors || [];
                        Swal.fire('Gagal memperbarui!', errors.length ? errors.join('<br>') : (xhr.responseJSON?.message || 'Terjadi kesalahan.'), 'error');
                    },
                    complete: function() {
                        $('#dataKosongBtn').prop('disabled', false);
                        $('#dataKosongProgress').addClass('d-none');
                    }
                });
            });

            if (isHr) {
                $('#careerEditForm').on('submit', function(e) {
                    e.preventDefault();
                    saveCareerHistoryEdit();
                });

                $(document).on('click', '.btn-edit-career', function() {
                    const careerId = $(this).data('career-id');
                    openCareerEditModal(careerId);
                });

                $(document).on('click', '.btn-delete-career', function() {
                    const careerId = $(this).data('career-id');
                    deleteCareerHistory(careerId);
                });
            }
        });

        function loadMasterData() {
            $.ajax({
                url: '/api/karyawan/master-data',
                method: 'GET',
                success: function(response) {
                    masterData = response.data;
                    console.log('Master Data Loaded:', {
                        departments: masterData.departments?.length || 0,
                        sub_departments: masterData.sub_departments?.length || 0,
                        positions: masterData.positions?.length || 0,
                        work_schedules: masterData.work_schedules?.length || 0
                    });
                    console.log('Sub Departments Detail:', masterData.sub_departments);
                    populateDepartments();
                    populatePositions();
                    populateWorkSchedules();
                    populateFilterDepartments();
                    populateFilterSubDepartments();
                    populateFilterPositions();
                    populateFilterWorkSchedules();
                },
                error: function(xhr) {
                    console.error('Failed to load master data:', xhr);
                    showAlert('Gagal memuat data master', 'danger');
                }
            });
        }

        function populateDepartments(selectedDeptId = null) {
            const select = $('#department_id');
            
            // Destroy Select2 if already initialized
            if (select.hasClass('select2-hidden-accessible')) {
                select.select2('destroy');
            }
            
            // Clear and populate options
            select.find('option:not(:first)').remove();
            masterData.departments.forEach(dept => {
                select.append(`<option value="${dept.id}">${dept.name}</option>`);
            });
            
            // Initialize Select2
            select.select2({
                dropdownParent: $('#karyawanModal'),
                placeholder: 'Pilih Departemen...',
                allowClear: true,
                width: '100%'
            });
            
            // Set selected value if provided
            if (selectedDeptId) {
                select.val(selectedDeptId).trigger('change');
            }
        }

        function populatePositions() {
            const select = $('#position_id');
            select.find('option:not(:first)').remove();
            masterData.positions.forEach(pos => {
                select.append(`<option value="${pos.id}">${pos.display_name}</option>`);
            });
        }

        function populateWorkSchedules() {
            const select = $('#work_schedule_id');
            select.find('option:not(:first)').remove();
            masterData.work_schedules.forEach(schedule => {
                select.append(`<option value="${schedule.id}">${schedule.name}</option>`);
            });
        }

        function populateFilterDepartments() {
            const select = $('#filterDepartment');
            select.find('option:not(:first)').remove();
            masterData.departments.forEach(dept => {
                select.append(`<option value="${dept.id}">${dept.name}</option>`);
            });
        }

        function populateFilterSubDepartments(departmentId = null) {
            const select = $('#filterSubDepartment');
            select.find('option:not(:first)').remove();
            if (!masterData || !masterData.sub_departments) return;
            let list = masterData.sub_departments;
            if (departmentId) {
                list = list.filter(sd => sd.department_id == departmentId);
            }
            list.forEach(sd => {
                select.append(`<option value="${sd.id}">${sd.name}</option>`);
            });
        }

        function onFilterDepartmentChange() {
            const deptId = $('#filterDepartment').val();
            $('#filterSubDepartment').val('');
            populateFilterSubDepartments(deptId || null);
        }

        function populateFilterPositions() {
            const select = $('#filterPosition');
            select.find('option:not(:first)').remove();
            masterData.positions.forEach(pos => {
                select.append(`<option value="${pos.id}">${pos.display_name}</option>`);
            });
        }

        function populateFilterWorkSchedules() {
            const select = $('#filterWorkSchedule');
            select.find('option:not(:first)').remove();
            masterData.work_schedules.forEach(schedule => {
                select.append(`<option value="${schedule.id}">${schedule.name}</option>`);
            });
        }

        function populateSubDepartments(departmentId = null, selectedSubDeptId = null) {
            const select = $('#sub_department_id');
            
            // Destroy Select2 if already initialized
            if (select.hasClass('select2-hidden-accessible')) {
                select.select2('destroy');
            }

            // Clear existing options except first
            select.find('option:not(:first)').remove();

            // Check if masterData is ready
            if (!masterData || !masterData.sub_departments) {
                console.warn('Master data not ready yet');
                // Initialize empty Select2 and return
                select.select2({
                    dropdownParent: $('#karyawanModal'),
                    placeholder: 'Pilih Sub Departemen...',
                    allowClear: true,
                    width: '100%'
                });
                return;
            }

            // Filter and add options from masterData
            let subDepartmentsToShow = [];
            
            if (departmentId) {
                // Filter by department if specified (SHOW ALL, including inactive)
                subDepartmentsToShow = masterData.sub_departments.filter(sd =>
                    sd.department_id == departmentId
                );
                console.log(`Sub Departments for Dept ${departmentId}:`, subDepartmentsToShow.length);
            } else {
                // Show ALL sub departments (no filter, including inactive)
                subDepartmentsToShow = masterData.sub_departments;
                console.log('ALL Sub Departments (including inactive):', subDepartmentsToShow.length);
            }

            // Add options to select
            subDepartmentsToShow.forEach(subDept => {
                // Show inactive items with indicator
                const label = subDept.is_active ? subDept.name : `${subDept.name} (Tidak Aktif)`;
                const option = `<option value="${subDept.id}">${label}</option>`;
                select.append(option);
            });

            console.log('Final Sub Departments count in dropdown:', subDepartmentsToShow.length);

            // Initialize Select2 for better UX
            select.select2({
                dropdownParent: $('#karyawanModal'),
                placeholder: 'Pilih Sub Departemen...',
                allowClear: true,
                width: '100%'
            });

            // Set selected value if provided
            if (selectedSubDeptId) {
                select.val(selectedSubDeptId).trigger('change');
            }
        }

        // Cascade: When department changes, reload sub departments with filter
        $(document).on('change', '#department_id', function() {
            const departmentId = $(this).val();
            
            // Destroy and reinitialize Select2 with new department filter
            const select = $('#sub_department_id');
            if (select.hasClass('select2-hidden-accessible')) {
                select.select2('destroy');
            }
            select.val('').find('option:not(:first)').remove();

            if (departmentId) {
                populateSubDepartments(departmentId);
            } else {
                // Initialize without department filter
                populateSubDepartments();
            }
        });

        function applyFilter() {
            currentFilters.profile_photo = $('#filterProfilePhoto').val();
            currentFilters.department_id = $('#filterDepartment').val();
            currentFilters.sub_department_id = $('#filterSubDepartment').val();
            currentFilters.position_id = $('#filterPosition').val();
            currentFilters.status = $('#filterStatus').val();
            currentFilters.work_schedule_id = $('#filterWorkSchedule').val();
            currentFilters.baju = $('#filterBaju').val();
            currentFilters.search = $('#searchInput').val();
            updateFilterBadges();
            loadKaryawans(1);
        }

        function resetFilter() {
            currentFilters = {
                department_id: '',
                sub_department_id: '',
                position_id: '',
                status: '',
                work_schedule_id: '',
                baju: '',
                profile_photo: '',
                search: ''
            };
            $('#filterDepartment').val('');
            populateFilterSubDepartments();
            $('#filterSubDepartment').val('');
            $('#filterPosition').val('');
            $('#filterStatus').val('');
            $('#filterWorkSchedule').val('');
            $('#filterBaju').val('');
            $('#filterProfilePhoto').val('');
            $('#searchInput').val('');
            updateFilterBadges();
            loadKaryawans(1);
        }

        function clearSearch() {
            $('#searchInput').val('');
            currentFilters.search = '';
            updateFilterBadges();
            loadKaryawans(1);
        }

        function changePerPage() {
            const selectedValue = $('#perPageSelect').val();
            perPage = selectedValue === 'all' ? 999999 : parseInt(selectedValue);
            loadKaryawans(1);
        }

        function updateFilterBadges() {
            const container = $('#filterBadges');
            container.empty();

            let hasFilter = false;

            if (currentFilters.search) {
                container.append(`<span class="badge bg-label-secondary">Cari: "${currentFilters.search}"</span>`);
                hasFilter = true;
            }

            if (currentFilters.department_id) {
                const deptName = $('#filterDepartment option:selected').text();
                container.append(`<span class="badge bg-label-primary">Dept: ${deptName}</span>`);
                hasFilter = true;
            }

            if (currentFilters.sub_department_id) {
                const subDeptName = $('#filterSubDepartment option:selected').text();
                container.append(`<span class="badge bg-label-secondary">Sub Dept: ${subDeptName}</span>`);
                hasFilter = true;
            }

            if (currentFilters.position_id) {
                const posName = $('#filterPosition option:selected').text();
                container.append(`<span class="badge bg-label-info">Posisi: ${posName}</span>`);
                hasFilter = true;
            }

            if (currentFilters.status) {
                const statusLabel = {
                    'active': 'Aktif',
                    'inactive': 'Tidak Aktif',
                    'resign': 'Resign',
                    'mangkir': 'Mangkir',
                    'gagal_probation': 'Gagal Probation',
                    'pending': 'Pending',
                    'phk': 'PHK'
                };
                container.append(
                    `<span class="badge bg-label-warning">Status: ${statusLabel[currentFilters.status]}</span>`);
                hasFilter = true;
            }

            if (currentFilters.work_schedule_id) {
                const scheduleName = $('#filterWorkSchedule option:selected').text();
                container.append(`<span class="badge bg-label-dark">Jam Kerja: ${scheduleName}</span>`);
                hasFilter = true;
            }

            if (currentFilters.baju) {
                const bajuLabel = currentFilters.baju === 'ya' ? 'Dapat Baju' : 'Tidak Dapat';
                container.append(`<span class="badge bg-label-info">Baju: ${bajuLabel}</span>`);
                hasFilter = true;
            }

            if (currentFilters.profile_photo === 'missing') {
                container.append('<span class="badge bg-label-danger">Foto: Belum Upload</span>');
                hasFilter = true;
            }

            if (hasFilter) {
                $('#activeFilters').removeClass('d-none');
            } else {
                $('#activeFilters').addClass('d-none');
            }
        }

        function loadKaryawans(page = 1) {
            let url = '/api/karyawan?page=' + page + '&per_page=' + perPage;

            if (currentFilters.search) {
                url += '&search=' + encodeURIComponent(currentFilters.search);
            }
            if (currentFilters.department_id) {
                url += '&department_id=' + currentFilters.department_id;
            }
            if (currentFilters.sub_department_id) {
                url += '&sub_department_id=' + currentFilters.sub_department_id;
            }
            if (currentFilters.position_id) {
                url += '&position_id=' + currentFilters.position_id;
            }
            if (currentFilters.status) {
                url += '&status=' + currentFilters.status;
            }
            if (currentFilters.work_schedule_id) {
                url += '&work_schedule_id=' + currentFilters.work_schedule_id;
            }
            if (currentFilters.baju) {
                url += '&baju=' + encodeURIComponent(currentFilters.baju);
            }
            if (currentFilters.profile_photo) {
                url += '&profile_photo=' + encodeURIComponent(currentFilters.profile_photo);
            }

            $.ajax({
                url: url,
                method: 'GET',
                beforeSend: function() {
                    $('#loadingRow').show();
                    $('#loadingRowMobile').show();
                },
                success: function(response) {
                    renderKaryawans(response.data);
                    currentPage = page;
                },
                error: function() {
                    showAlert('Gagal memuat data karyawan', 'danger');
                }
            });
        }

        function exportKaryawan() {
            let url = '{{ route('admin.karyawan.export') }}?1=1';

            if (currentFilters.search) {
                url += '&search=' + encodeURIComponent(currentFilters.search);
            }
            if (currentFilters.department_id) {
                url += '&department_id=' + currentFilters.department_id;
            }
            if (currentFilters.sub_department_id) {
                url += '&sub_department_id=' + currentFilters.sub_department_id;
            }
            if (currentFilters.position_id) {
                url += '&position_id=' + currentFilters.position_id;
            }
            if (currentFilters.status) {
                url += '&status=' + currentFilters.status;
            }
            if (currentFilters.work_schedule_id) {
                url += '&work_schedule_id=' + currentFilters.work_schedule_id;
            }
            if (currentFilters.baju) {
                url += '&baju=' + currentFilters.baju;
            }

            window.location.href = url;
        }

        function renderAvatar(k, size = 'avatar-sm') {
            const name = k.name || '?';
            const initial = name.trim().charAt(0).toUpperCase();
            const hue = [...name].reduce((sum, ch) => sum + ch.charCodeAt(0), 0) % 360;

            return `<div class="avatar ${size} me-2 flex-shrink-0">
                ${k.profile_photo_url
                    ? `<img src="${k.profile_photo_url}" alt="${name}" loading="lazy" class="w-100 h-100 rounded-circle" style="object-fit:cover;"
                        onerror="this.style.display='none';this.nextElementSibling.style.display=''">`
                    : ''}
                <span class="avatar-initial rounded-circle" style="background:hsl(${hue} 55% 45%);${k.profile_photo_url ? 'display:none;' : ''}">${initial}</span>
            </div>`;
        }

        function renderKaryawans(data) {
            const tbody = $('#karyawanTableBody');
            const cardList = $('#karyawanCardList');
            tbody.empty();
            cardList.empty();

            if (data.data.length === 0) {
                tbody.append(`
                    <tr><td colspan="10" class="text-center py-4">
                        <div class="mb-3"><i class='bx bx-user' style="font-size: 48px; color: #ddd;"></i></div>
                        <p class="text-muted mb-2">Belum ada data karyawan</p>
                        ${!isViewer ? `<button class="btn btn-sm btn-primary" onclick="openCreateModal()" data-bs-toggle="modal" data-bs-target="#karyawanModal">
                            <i class='bx bx-plus me-1'></i> Tambah Karyawan
                        </button>` : ''}
                    </td></tr>
                `);
                cardList.append(`
                    <div class="text-center py-4">
                        <div class="mb-3"><i class='bx bx-user' style="font-size: 48px; color: #ddd;"></i></div>
                        <p class="text-muted mb-2">Belum ada data karyawan</p>
                        ${!isViewer ? `<button class="btn btn-sm btn-primary" onclick="openCreateModal()" data-bs-toggle="modal" data-bs-target="#karyawanModal">
                            <i class='bx bx-plus me-1'></i> Tambah Karyawan
                        </button>` : ''}
                    </div>
                `);
                $('#paginationContainer').hide();
            } else {
                data.data.forEach((k, index) => {
                    const rowNumber = data.from + index;
                    const statusBadge = getStatusBadge(k.status);
                    const recommendationBadge = getTerminationRecommendationBadge(k.termination_recommendation);

                    tbody.append(`
                        <tr>
                            <td style="white-space: nowrap;">${rowNumber}</td>
                            <td style="white-space: nowrap;"><strong>${k.employee_code}</strong></td>
                            <td><div class="d-flex align-items-center">${renderAvatar(k)}<span>${k.name}</span></div></td>
                            <td>${k.sub_department ? k.sub_department.name : '-'}</td>
                            <td>${k.position ? k.position.name : '-'}</td>
                            <td class="text-nowrap"><small>${k.join_date ? formatDate(k.join_date) : '-'}</small></td>
                            <td class="text-nowrap"><small>${getExitDate(k)}</small></td>
                            <td class="text-center" style="white-space: nowrap;">${statusBadge}</td>
                            <td class="text-center" style="white-space: nowrap;">${recommendationBadge}</td>
                            <td class="text-center" style="white-space: nowrap;">
                                <div class="dropdown">
                                    <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow"
                                            data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false">
                                        <i class='bx bx-dots-vertical-rounded'></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="javascript:void(0);" onclick="showDetail(${k.id})">
                                            <i class='bx bx-show me-2'></i> Detail</a></li>
                                        ${!isViewer ? `<li><a class="dropdown-item" href="javascript:void(0);" onclick="editKaryawan(${k.id})">
                                            <i class='bx bx-edit me-2'></i> Edit</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="javascript:void(0);" onclick="deleteKaryawan(${k.id})">
                                            <i class='bx bx-trash me-2'></i> Hapus</a></li>` : ''}
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    `);

                    cardList.append(`
                        <div class="card mb-2 mx-3 border">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1 min-w-0 me-2">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            ${statusBadge}
                                            <span class="text-muted small">${k.employee_code}</span>
                                        </div>
                                        <div class="d-flex align-items-center mb-1">
                                            ${renderAvatar(k)}
                                            <h6 class="mb-0 fw-bold text-truncate">${k.name}</h6>
                                        </div>
                                        <p class="text-muted small mb-1 text-truncate">${k.sub_department ? k.sub_department.name : '-'}</p>
                                        <p class="text-muted small mb-1 text-truncate">${k.position ? k.position.name : '-'}</p>
                                        <div class="d-flex flex-wrap gap-2">
                                            <span class="badge bg-label-primary"><i class='bx bx-calendar-plus me-1'></i>${k.join_date ? formatDate(k.join_date) : '-'}</span>
                                            ${getExitDate(k) !== '-' ? `<span class="badge bg-label-danger"><i class='bx bx-calendar-x me-1'></i>${getExitDate(k)}</span>` : ''}
                                            ${k.termination_recommendation ? `<span class="badge bg-label-secondary">${getTerminationRecommendationLabel(k.termination_recommendation)}</span>` : ''}
                                        </div>
                                    </div>
                                    <div class="dropdown flex-shrink-0">
                                        <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow"
                                                data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class='bx bx-dots-vertical-rounded'></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="showDetail(${k.id})">
                                                <i class='bx bx-show me-2'></i> Detail</a></li>
                                            ${!isViewer ? `<li><a class="dropdown-item" href="javascript:void(0);" onclick="editKaryawan(${k.id})">
                                                <i class='bx bx-edit me-2'></i> Edit</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="javascript:void(0);" onclick="deleteKaryawan(${k.id})">
                                                <i class='bx bx-trash me-2'></i> Hapus</a></li>` : ''}
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `);
                });

                $('#totalKaryawan').text(`Total: ${data.total}`);
                $('#paginationInfo').text(`${data.from} - ${data.to} dari ${data.total}`);

                if (data.last_page > 1) {
                    renderPagination(data);
                    $('#paginationContainer').show();
                } else {
                    $('#paginationContainer').hide();
                }
            }
        }

        function getStatusBadge(status) {
            const badges = {
                'active': '<span class="badge bg-label-success">Aktif</span>',
                'inactive': '<span class="badge bg-label-warning">Tidak Aktif</span>',
                'resign': '<span class="badge bg-label-danger">Resign</span>',
                'mangkir': '<span class="badge bg-label-dark">Mangkir</span>',
                'gagal_probation': '<span class="badge bg-label-danger">Gagal Probation</span>',
                'pending': '<span class="badge bg-label-info">Pending</span>',
                'phk': '<span class="badge bg-label-danger">PHK</span>'
            };
            return badges[status] || status;
        }

        function getTerminationRecommendationLabel(value) {
            const labels = {
                'can_rehire': 'DIREKOMENDASIKAN',
                'considered': 'DI PERTIMBANGKAN',
                'not_recommended': 'TIDAK DIREKOMENDASIKAN',
                'blacklist': 'BLACKLIST'
            };
            return labels[value] || '-';
        }

        function getTerminationRecommendationBadge(value) {
            if (!value) return '-';

            const badges = {
                'can_rehire': '<span class="badge bg-label-success">DIREKOMENDASIKAN</span>',
                'considered': '<span class="badge bg-label-primary">DI PERTIMBANGKAN</span>',
                'not_recommended': '<span class="badge bg-label-warning">TIDAK DIREKOMENDASIKAN</span>',
                'blacklist': '<span class="badge bg-label-danger">BLACKLIST</span>'
            };

            return badges[value] || '-';
        }

        function formatDate(dateStr) {
            if (!dateStr) return '-';
            const d = dateStr.toString().split(/[T\s]/)[0];
            if (!d || !/^\d{4}-\d{2}-\d{2}$/.test(d)) return dateStr;
            const [y, m, day] = d.split('-');
            return `${day}/${m}/${y}`;
        }

        function getExitDate(k) {
            if (k.status === 'resign' && k.tanggal_resign)         return formatDate(k.tanggal_resign);
            if (k.status === 'mangkir' && k.tanggal_mangkir)       return formatDate(k.tanggal_mangkir);
            if (k.status === 'gagal_probation' && k.tanggal_gagal_probation) return formatDate(k.tanggal_gagal_probation);
            if (k.status === 'pending' && k.tanggal_pending)       return formatDate(k.tanggal_pending);
            if (k.status === 'phk' && k.tanggal_phk)               return formatDate(k.tanggal_phk);
            return '-';
        }

        function getExitDateBadge(k) {
            const labelMap = {
                resign: 'Resign',
                mangkir: 'Mangkir',
                gagal_probation: 'Gagal Prob',
                pending: 'Pending',
                phk: 'PHK'
            };
            const date = getExitDate(k);
            if (date === '-') return '';
            return ` &nbsp;<i class='bx bx-calendar-x me-1'></i>${labelMap[k.status]}: <strong>${date}</strong>`;
        }

        function renderPagination(data) {
            const container = $('#paginationLinks');
            container.empty();
            let html = '<nav><ul class="pagination pagination-sm mb-0">';
            html += `<li class="page-item ${data.current_page === 1 ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="loadKaryawans(${data.current_page - 1}); return false;">
                    <i class='bx bx-chevron-left'></i></a></li>`;

            const maxVisiblePages = window.innerWidth < 768 ? 3 : 5;
            const halfVisible = Math.floor(maxVisiblePages / 2);
            let startPage = Math.max(1, data.current_page - halfVisible);
            let endPage = Math.min(data.last_page, startPage + maxVisiblePages - 1);

            if (endPage - startPage < maxVisiblePages - 1) {
                startPage = Math.max(1, endPage - maxVisiblePages + 1);
            }

            if (startPage > 1) {
                html +=
                    `<li class="page-item"><a class="page-link" href="#" onclick="loadKaryawans(1); return false;">1</a></li>`;
                if (startPage > 2) html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }

            for (let i = startPage; i <= endPage; i++) {
                html += `<li class="page-item ${i === data.current_page ? 'active' : ''}">
                    <a class="page-link" href="#" onclick="loadKaryawans(${i}); return false;">${i}</a></li>`;
            }

            if (endPage < data.last_page) {
                if (endPage < data.last_page - 1) html +=
                    '<li class="page-item disabled"><span class="page-link">...</span></li>';
                html +=
                    `<li class="page-item"><a class="page-link" href="#" onclick="loadKaryawans(${data.last_page}); return false;">${data.last_page}</a></li>`;
            }

            html += `<li class="page-item ${data.current_page === data.last_page ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="loadKaryawans(${data.current_page + 1}); return false;">
                    <i class='bx bx-chevron-right'></i></a></li>`;
            html += '</ul></nav>';
            container.html(html);
        }

        function openCreateModal() {
            $('#employeePhotoSection').hide();
            $('#profile_photo').val('');
            $('#modalTitle').text('Tambah Karyawan');
            $('#karyawanId').val('');
            $('#karyawanForm')[0].reset();
            $('.form-control, .form-select').removeClass('is-invalid');
            $('.nav-tabs button:first').tab('show');
            $('#resignDateContainer').hide();
            $('#phkDateContainer').hide();
            $('#mangkirDateContainer').hide();
            $('#gagalProbDateContainer').hide();
            $('#pendingDateContainer').hide();
            $('#terminationRecommendationContainer').hide();
            $('#termination_recommendation').val('');
            
            // Reset Select2 for department
            const deptSelect = $('#department_id');
            if (deptSelect.hasClass('select2-hidden-accessible')) {
                deptSelect.select2('destroy');
            }
            deptSelect.find('option:not(:first)').remove();
            
            // Reset Select2 for sub_department
            const subDeptSelect = $('#sub_department_id');
            if (subDeptSelect.hasClass('select2-hidden-accessible')) {
                subDeptSelect.select2('destroy');
            }
            subDeptSelect.find('option:not(:first)').remove();
            
            // Wait for masterData to be ready before initializing
            setTimeout(function() {
                populateDepartments();
                populateSubDepartments(null); // null = show all sub departments
            }, 50);
        }

        function toggleResignDate() {
            const status = $('#status').val();
            const showRecommendation = ['resign', 'mangkir', 'gagal_probation', 'phk'].includes(status);

            if (showRecommendation) {
                $('#terminationRecommendationContainer').show();
            } else {
                $('#terminationRecommendationContainer').hide();
                $('#termination_recommendation').val('');
            }

            // Resign
            if (status === 'resign') {
                $('#resignDateContainer').show();
                $('#tanggal_resign').prop('required', true);
            } else {
                $('#resignDateContainer').hide();
                $('#tanggal_resign').prop('required', false).val('');
            }

            // PHK
            if (status === 'phk') {
                $('#phkDateContainer').show();
                $('#tanggal_phk').prop('required', true);
            } else {
                $('#phkDateContainer').hide();
                $('#tanggal_phk').prop('required', false).val('');
            }

            // Mangkir
            if (status === 'mangkir') {
                $('#mangkirDateContainer').show();
                $('#tanggal_mangkir').prop('required', true);
            } else {
                $('#mangkirDateContainer').hide();
                $('#tanggal_mangkir').prop('required', false).val('');
            }

            // Gagal Probation
            if (status === 'gagal_probation') {
                $('#gagalProbDateContainer').show();
                $('#tanggal_gagal_probation').prop('required', true);
            } else {
                $('#gagalProbDateContainer').hide();
                $('#tanggal_gagal_probation').prop('required', false).val('');
            }

            // Pending
            if (status === 'pending') {
                $('#pendingDateContainer').show();
                $('#tanggal_pending').prop('required', true);
            } else {
                $('#pendingDateContainer').hide();
                $('#tanggal_pending').prop('required', false).val('');
            }
        }

        function editKaryawan(id) {
            $.ajax({
                url: `/api/karyawan/${id}`,
                method: 'GET',
                success: function(response) {
                    const k = response.data;
                    $('#modalTitle').text('Edit Karyawan');
                    $('#karyawanId').val(k.id);
                    $('#employeePhotoSection').show();
                    $('#profile_photo').val('');
                    $('#employeePhotoPreview').attr('src', k.profile_photo_url || '').toggle(!!k.profile_photo_url);
                    $('#employee_code').val(k.employee_code);
                    $('#nik').val(k.nik);
                    $('#name').val(k.name);
                    $('#gender').val(k.gender);
                    $('#birth_place').val(k.birth_place);

                    // Set tanggal lahir langsung (sudah dalam format Y-m-d dari API)
                    $('#birth_date').val(k.birth_date || '');

                    $('#marital_status').val(k.marital_status);
                    $('#tanggungan_anak').val(k.tanggungan_anak || 0);
                    $('#agama').val(k.agama);
                    $('#bangsa').val(k.bangsa);
                    $('#status_kependudukan').val(k.status_kependudukan);
                    $('#nama_ibu_kandung').val(k.nama_ibu_kandung);
                    $('#kartu_keluarga').val(k.kartu_keluarga);

                    // Populate and set department with Select2
                    populateDepartments(k.department_id);

                    // ALWAYS populate sub departments (show all if no department selected)
                    // This ensures all sub departments are loaded in edit mode
                    populateSubDepartments(k.department_id || null, k.sub_department_id);

                    $('#position_id').val(k.position_id);
                    // Set dropdown value for Pendidikan Terakhir
                    $('#lulusan_sekolah').val(k.lulusan_sekolah);

                    // Set tanggal bergabung langsung (sudah dalam format Y-m-d dari API)
                    $('#join_date').val(k.join_date || '');

                    $('#employment_status').val(k.employment_status);
                    $('#serikat').val(k.serikat || 'Non Serikat');
                    $('#work_schedule_id').val(k.work_schedule_id);
                    $('#status').val(k.status);
                    $('#termination_recommendation').val(k.termination_recommendation || '');
                    toggleResignDate();

                    // Toggle tanggal resign
                    if (k.status === 'resign' && k.tanggal_resign) {
                        $('#tanggal_resign').val(k.tanggal_resign);
                        $('#resignDateContainer').show();
                    } else {
                        $('#resignDateContainer').hide();
                        $('#tanggal_resign').val('');
                    }

                    // Toggle tanggal PHK
                    if (k.status === 'phk' && k.tanggal_phk) {
                        $('#tanggal_phk').val(k.tanggal_phk);
                        $('#phkDateContainer').show();
                    } else {
                        $('#phkDateContainer').hide();
                        $('#tanggal_phk').val('');
                    }

                    // Toggle tanggal mangkir
                    if (k.status === 'mangkir' && k.tanggal_mangkir) {
                        $('#tanggal_mangkir').val(k.tanggal_mangkir);
                        $('#mangkirDateContainer').show();
                    } else {
                        $('#mangkirDateContainer').hide();
                        $('#tanggal_mangkir').val('');
                    }

                    // Toggle tanggal gagal probation
                    if (k.status === 'gagal_probation' && k.tanggal_gagal_probation) {
                        $('#tanggal_gagal_probation').val(k.tanggal_gagal_probation);
                        $('#gagalProbDateContainer').show();
                    } else {
                        $('#gagalProbDateContainer').hide();
                        $('#tanggal_gagal_probation').val('');
                    }

                    // Toggle tanggal pending
                    if (k.status === 'pending' && k.tanggal_pending) {
                        $('#tanggal_pending').val(k.tanggal_pending);
                        $('#pendingDateContainer').show();
                    } else {
                        $('#pendingDateContainer').hide();
                        $('#tanggal_pending').val('');
                    }

                    $('#address').val(k.address);
                    $('#city').val(k.city);
                    $('#province').val(k.province);
                    $('#kabupaten').val(k.kabupaten);
                    $('#kecamatan').val(k.kecamatan);
                    $('#desa').val(k.desa);
                    $('#postal_code').val(k.postal_code);
                    $('#phone').val(k.phone);
                    $('#email').val(k.email);
                    $('#emergency_contact_name').val(k.emergency_contact_name);
                    $('#emergency_contact_phone').val(k.emergency_contact_phone);

                    // Komponen Gaji
                    $('#salary_base').val(k.salary_base ?? 0);
                    $('#allowance_position').val(k.allowance_position ?? 0);
                    $('#bonus').val(k.bonus ?? 0);

                    // Data Administrasi
                    $('#bank').val(k.bank); 


                    $('#nomor_rekening').val(k.nomor_rekening);
                    $('#tax_npwp').val(k.tax_npwp);
                    $('#bpjs_kesehatan').val(k.bpjs_kesehatan);
                    $('#bpjs_ketenagakerjaan').val(k.bpjs_ketenagakerjaan);

                    $('.form-control, .form-select').removeClass('is-invalid');
                    $('.nav-tabs button:first').tab('show');
                    karyawanModal.show();
                }
            });
        }

        function uploadEmployeePhoto() {
            const id = $('#karyawanId').val();
            const file = $('#profile_photo')[0].files[0];
            if (!id || !file) {
                showAlert('Pilih foto profil terlebih dahulu.', 'warning');
                return;
            }

            const formData = new FormData();
            formData.append('profile_photo', file);
            $('#uploadEmployeePhotoBtn').prop('disabled', true);

            $.ajax({
                url: `/api/karyawan/${id}/profile-photo`,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(response) {
                    showAlert(response.message, 'success');
                    $('#profile_photo').val('');
                    if (response.photo_url) {
                        const photoUrl = `${response.photo_url}${response.photo_url.includes('?') ? '&' : '?'}v=${Date.now()}`;
                        $('#employeePhotoPreview').attr('src', photoUrl).show();
                        $('#detailProfilePhoto').attr('src', photoUrl);
                        $('#profilePhotoModalImage').attr('src', photoUrl);
                        $('#profilePhotoDownload').attr('href', photoUrl).show();
                    }
                    loadKaryawans(currentPage);
                },
                error: function(xhr) {
                    showAlert(xhr.responseJSON?.message || 'Gagal mengunggah foto profil.', 'danger');
                },
                complete: function() {
                    $('#uploadEmployeePhotoBtn').prop('disabled', false);
                }
            });
        }

        function saveKaryawan() {
            const id = $('#karyawanId').val();
            const url = id ? `/api/karyawan/${id}` : '/api/karyawan';
            const method = id ? 'PUT' : 'POST';

            const data = {
                employee_code: $('#employee_code').val(),
                nik: $('#nik').val(),
                name: $('#name').val(),
                gender: $('#gender').val(),
                birth_place: $('#birth_place').val(),
                birth_date: formatDateForSubmission($('#birth_date').val()),
                marital_status: $('#marital_status').val(),
                tanggungan_anak: $('#tanggungan_anak').val() || 0,
                agama: $('#agama').val(),
                bangsa: $('#bangsa').val(),
                status_kependudukan: $('#status_kependudukan').val(),
                nama_ibu_kandung: $('#nama_ibu_kandung').val(),
                ktp: $('#nik').val(), // KTP sama dengan NIK
                kartu_keluarga: $('#kartu_keluarga').val(),
                department_id: $('#department_id').val(),
                sub_department_id: $('#sub_department_id').val(),
                position_id: $('#position_id').val(),
                lulusan_sekolah: $('#lulusan_sekolah').val(), // Pendidikan Terakhir dari dropdown
                join_date: formatDateForSubmission($('#join_date').val()),
                employment_status: $('#employment_status').val(),
                serikat: $('#serikat').val(),
                work_schedule_id: $('#work_schedule_id').val(),
                status: $('#status').val(),
                termination_recommendation: $('#termination_recommendation').val(),
                tanggal_resign: formatDateForSubmission($('#tanggal_resign').val()),
                tanggal_phk: formatDateForSubmission($('#tanggal_phk').val()),
                tanggal_mangkir: formatDateForSubmission($('#tanggal_mangkir').val()),
                tanggal_gagal_probation: formatDateForSubmission($('#tanggal_gagal_probation').val()),
                tanggal_pending: formatDateForSubmission($('#tanggal_pending').val()),
                bank: $('#bank').val(),
                nomor_rekening: $('#nomor_rekening').val(),
                salary_base: $('#salary_base').val() || 0,
                allowance_position: $('#allowance_position').val() || 0,
                bonus: $('#bonus').val() || 0,
                tax_npwp: $('#tax_npwp').val(),
                bpjs_kesehatan: $('#bpjs_kesehatan').val(),
                bpjs_ketenagakerjaan: $('#bpjs_ketenagakerjaan').val(),
                address: $('#address').val(),
                city: $('#city').val(),
                province: $('#province').val(),
                kabupaten: $('#kabupaten').val(),
                kecamatan: $('#kecamatan').val(),
                desa: $('#desa').val(),
                postal_code: $('#postal_code').val(),
                phone: $('#phone').val(),
                email: $('#email').val(),
                emergency_contact_name: $('#emergency_contact_name').val(),
                emergency_contact_phone: $('#emergency_contact_phone').val()
            };

            const formData = new FormData();
            Object.entries(data).forEach(([key, value]) => formData.append(key, value ?? ''));
            const photoFile = $('#profile_photo')[0]?.files[0];
            if (photoFile) formData.append('profile_photo', photoFile);
            if (method === 'PUT') formData.append('_method', 'PUT');

            $('.form-control, .form-select').removeClass('is-invalid');
            $('.invalid-feedback').text('');
            $('#submitBtn').prop('disabled', true);
            $('#submitSpinner').removeClass('d-none');

            $.ajax({
                url: url,
                method: method === 'PUT' ? 'POST' : method,
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    karyawanModal.hide();
                    showAlert(response.message, 'success');
                    loadKaryawans(currentPage);
                    $('#karyawanForm')[0].reset();
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        const errors = xhr.responseJSON.errors;
                        for (let field in errors) {
                            $(`#${field}`).addClass('is-invalid');
                            $(`#${field}Error`).text(errors[field][0]);
                        }
                    } else {
                        showAlert(xhr.responseJSON.message || 'Terjadi kesalahan', 'danger');
                    }
                },
                complete: function() {
                    $('#submitBtn').prop('disabled', false);
                    $('#submitSpinner').addClass('d-none');
                }
            });
        }

        // Format date from Y-m-d or ISO to dd-mm-yyyy (timezone-safe)
        function formatDateToDisplay(dateString) {
            if (!dateString || dateString === '-') return '-';

            // Extract date part only (ignore time and timezone)
            let datePart = dateString;
            if (dateString.includes('T')) {
                // ISO format: 2025-10-27T17:00:00.000000Z -> 2025-10-27
                datePart = dateString.split('T')[0];
            }

            // Parse Y-m-d format manually (no timezone conversion)
            const [year, month, day] = datePart.split('-');
            
            console.log('formatDateToDisplay:', {input: dateString, datePart, year, month, day}); // DEBUG

            // Return in dd-mm-yyyy format
            return `${day}-${month}-${year}`;
        }

        // Format date for birth date display (dd Month yyyy format like "13 Mei 2003")
        function formatBirthDateToDisplay(dateString) {
            if (!dateString || dateString === '-') return '-';

            // Extract date part only (ignore time and timezone)
            let datePart = dateString;
            if (dateString.includes('T')) {
                datePart = dateString.split('T')[0];
            }

            // Parse Y-m-d format manually
            const [year, month, day] = datePart.split('-');

            // Indonesian month names
            const monthNames = [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];

            const monthIndex = parseInt(month) - 1;
            const monthName = monthNames[monthIndex] || month;

            // Return format: "13 Mei 2003"
            return `${parseInt(day)} ${monthName} ${year}`;
        }

        // Helper function to ensure date is in Y-m-d format for form submission (timezone-safe)
        function formatDateForSubmission(dateString) {
            if (!dateString) return '';

            // If already in Y-m-d format, return as is
            if (typeof dateString === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
                return dateString;
            }

            // If it's a date object, format to Y-m-d
            if (dateString instanceof Date) {
                const year = dateString.getFullYear();
                const month = String(dateString.getMonth() + 1).padStart(2, '0');
                const day = String(dateString.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            }

            return dateString;
        }

        function showDetail(id) {
            $.ajax({
                url: `/api/karyawan/${id}`,
                method: 'GET',
                success: function(response) {
                    const k = response.data;

                    // Format tanggal ke dd-mm-yyyy
                    const birthDateFormatted = formatBirthDateToDisplay(k.birth_date);
                    const joinDateFormatted = formatDateToDisplay(k.join_date);
                    const resignDateFormatted = formatDateToDisplay(k.tanggal_resign);

                    // Data Pribadi
                    $('#detailProfileName').text(k.name || '-');
                    $('#detailProfileCode').text(k.employee_code || '-');
                    const fallbackPhotoUrl = "{{ asset('sneat-1.0.0/assets/img/avatars/1.png') }}";
                    const profilePhotoUrl = k.profile_photo_url || fallbackPhotoUrl;
                    $('#detailProfilePhoto, #profilePhotoModalImage')
                        .off('error.profilePhoto')
                        .on('error.profilePhoto', function() {
                            this.onerror = null;
                            this.src = fallbackPhotoUrl;
                        })
                        .attr('src', profilePhotoUrl);
                    $('#profilePhotoDownload').attr('href', `/api/karyawan/${k.id}/profile-photo/download`).toggle(!!k.profile_photo_url && !/^https?:\/\//i.test(k.profile_photo));
                    $('#detailEmployeeCode').text(k.employee_code);
                    $('#detailNik').text(k.nik || '-');
                    $('#detailName').text(k.name);
                    $('#detailGender').text(k.gender === 'L' ? 'Laki-laki' : 'Perempuan');
                    $('#detailBirth').text(`${k.birth_place || '-'}, ${birthDateFormatted}`);
                    $('#detailAgama').text(k.agama || '-');
                    $('#detailBangsa').text(k.bangsa || '-');
                    $('#detailStatusKependudukan').text(k.status_kependudukan || '-');
                    $('#detailMaritalStatus').text(k.marital_status);
                    $('#detailTanggunganAnak').text(k.tanggungan_anak || '0');
                    $('#detailNamaIbuKandung').text(k.nama_ibu_kandung || '-');
                    $('#detailKartuKeluarga').text(k.kartu_keluarga || '-');

                    // Data Pekerjaan
                    $('#detailDepartment').text(k.department ? k.department.name : '-');
                    $('#detailSubDepartment').text(k.sub_department ? k.sub_department.name : '-');
                    $('#detailPosition').text(k.position ? k.position.name : '-');
                    $('#detailLulusanSekolah').text(k.lulusan_sekolah || '-');
                    $('#detailJoinDate').text(joinDateFormatted);
                    $('#detailEmploymentStatus').text(k.employment_status);
                    $('#detailSerikat').text(k.serikat || 'Non Serikat');
                    $('#detailShiftType').text(k.work_schedule ? k.work_schedule.name : '-');
                    $('#detailStatus').html(getStatusBadge(k.status));

                    if (k.termination_recommendation) {
                        $('#detailTerminationRecommendation').text(getTerminationRecommendationLabel(k.termination_recommendation));
                        $('#detailTerminationRecommendationRow').show();
                    } else {
                        $('#detailTerminationRecommendationRow').hide();
                    }

                    // Tanggal resign
                    if (k.status === 'resign' && k.tanggal_resign) {
                        $('#detailTanggalResign').text(resignDateFormatted);
                        $('#detailResignDateRow').show();
                    } else {
                        $('#detailResignDateRow').hide();
                    }

                    // Tanggal PHK
                    const phkDateFormatted = formatDateToDisplay(k.tanggal_phk);
                    if (k.status === 'phk' && k.tanggal_phk) {
                        $('#detailTanggalPhk').text(phkDateFormatted);
                        $('#detailPhkDateRow').show();
                    } else {
                        $('#detailPhkDateRow').hide();
                    }

                    // Tanggal mangkir
                    const mangkirDateFormatted = formatDateToDisplay(k.tanggal_mangkir);
                    if (k.status === 'mangkir' && k.tanggal_mangkir) {
                        $('#detailTanggalMangkir').text(mangkirDateFormatted);
                        $('#detailMangkirDateRow').show();
                    } else {
                        $('#detailMangkirDateRow').hide();
                    }

                    // Tanggal gagal probation
                    const gagalProbDateFormatted = formatDateToDisplay(k.tanggal_gagal_probation);
                    if (k.status === 'gagal_probation' && k.tanggal_gagal_probation) {
                        $('#detailTanggalGagalProb').text(gagalProbDateFormatted);
                        $('#detailGagalProbDateRow').show();
                    } else {
                        $('#detailGagalProbDateRow').hide();
                    }

                    // Tanggal pending
                    const pendingDateFormatted = formatDateToDisplay(k.tanggal_pending);
                    if (k.status === 'pending' && k.tanggal_pending) {
                        $('#detailTanggalPending').text(pendingDateFormatted);
                        $('#detailPendingDateRow').show();
                    } else {
                        $('#detailPendingDateRow').hide();
                    }

                    // Kontak & Alamat
                    $('#detailAddress').text(k.address || '-');
                    $('#detailProvince').text(k.province || '-');
                    $('#detailKabupaten').text(k.kabupaten || '-');
                    $('#detailKecamatan').text(k.kecamatan || '-');
                    $('#detailDesa').text(k.desa || '-');
                    $('#detailCity').text(k.city || '-');
                    $('#detailPostalCode').text(k.postal_code || '-');
                    $('#detailPhone').text(k.phone || '-');
                    $('#detailEmail').text(k.email || '-');

                    // Kontak Darurat
                    $('#detailEmergencyName').text(k.emergency_contact_name);
                    $('#detailEmergencyPhone').text(k.emergency_contact_phone);

                    // Data Keuangan
                    $('#detailBank').text(k.bank || '-');
                    $('#detailNomorRekening').text(k.nomor_rekening || '-');

                    // Komponen Gaji
                    const formatRupiah = (val) => val ? 'Rp ' + Number(val).toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 0}) : '-';
                    $('#detailSalaryBase').text(formatRupiah(k.salary_base));
                    $('#detailAllowancePosition').text(formatRupiah(k.allowance_position));
                    $('#detailBonus').text(formatRupiah(k.bonus));

                    // Data Administrasi & Pajak
                    $('#detailTaxNpwp').text(k.tax_npwp || '-');
                    $('#detailBpjsKesehatan').text(k.bpjs_kesehatan || '-');
                    $('#detailBpjsKetenagakerjaan').text(k.bpjs_ketenagakerjaan || '-');
                    const dapatBaju = k.baju_dapat === true || k.baju_dapat === 1;
                    const detailBaju = `${k.baju_ukuran || '-'} × ${k.baju_qty ?? '-'}`;
                    $('#detailStatusBaju').html(dapatBaju
                        ? `<span class="badge bg-label-success">Ya — ${detailBaju}</span>`
                        : '<span class="badge bg-label-secondary">Tidak</span>');
                    $('#detailBajuUkuran').text(dapatBaju ? (k.baju_ukuran || '-') : '-');
                    $('#detailBajuQty').text(dapatBaju ? (k.baju_qty ?? '-') : '-');

                    const mcuStatusLabels = {
                        fit: ['Fit To Work', 'success'],
                        fit_with_note: ['Fit With Note', 'warning'],
                        fit_with_note_khusus: ['Fit With Note Khusus', 'info'],
                        temporary_unfit: ['Temporary Unfit', 'danger']
                    };
                    const escapeText = (value) => $('<div>').text(value ?? '').html();
                    const mcuDetail = Array.isArray(k.mcu) ? k.mcu : [];
                    $('#detailMcuRows').html(mcuDetail.length
                        ? `<table class="table table-sm table-borderless mb-0">
                            <thead><tr><th width="15%">MCU</th><th>Tanggal</th><th>Status</th><th>Nama Klinik</th></tr></thead>
                            <tbody>${mcuDetail.map((row, index) => {
                                const statusLabel = mcuStatusLabels[row.status] || [row.status || '', 'secondary'];
                                return `<tr>
                                    <td>MCU ${index + 1}</td>
                                    <td>${row.tanggal ? formatDateToDisplay(row.tanggal) : '-'}</td>
                                    <td>${row.status ? `<span class="badge bg-label-${statusLabel[1]}">${statusLabel[0]}</span>` : '-'}</td>
                                    <td>${escapeText(row.klinik) || '-'}</td>
                                </tr>`;
                            }).join('')}</tbody>
                        </table>`
                        : '-');

                    const annualLeave = k.annual_leave || {};
                    $('#detailAnnualLeaveEntitlement').text(`${annualLeave.entitlement ?? 0} hari`);
                    $('#detailAnnualLeaveDebt').text(`${annualLeave.debt ?? 0} hari`);
                    const formatLeaveDates = (dates) => dates?.length
                        ? dates.map(formatDateToDisplay).join(', ')
                        : '-';
                    $('#detailAnnualLeaveDebtDates').text(formatLeaveDates(annualLeave.debt_dates));
                    const formatLeavePeriod = (date, offsetMonths = 0) => date
                        ? new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(new Date(`${date}T00:00:00Z`).setUTCMonth(new Date(`${date}T00:00:00Z`).getUTCMonth() + offsetMonths))
                        : '';
                    $('#detailAnnualLeavePeriod').text(annualLeave.period_start && annualLeave.period_end
                        ? `${formatLeavePeriod(annualLeave.period_start)} - ${formatLeavePeriod(annualLeave.period_start, 11)}`
                        : (k.join_date ? `Hak mulai ${formatDateToDisplay(annualLeave.first_entitlement_date)}` : 'Tanggal bergabung belum tersedia'));
                    $('#detailAnnualLeaveUsed').text(`${annualLeave.used ?? 0} hari`);
                    $('#detailAnnualLeaveUsedDates').text(formatLeaveDates(annualLeave.used_dates));
                    const annualLeaveRemaining = Number(annualLeave.remaining ?? 0);
                    $('#detailAnnualLeaveRemaining').html(annualLeaveRemaining < 0
                        ? `<span class="text-danger fw-semibold">${annualLeaveRemaining} hari (hutang)</span>`
                        : `${annualLeaveRemaining} hari`);

                    // Rekap Absensi
                    const attendanceSummary = k.attendance_summary || {};
                    $('#detailAttendanceHadir').text(attendanceSummary.hadir ?? 0);
                    $('#detailAttendanceAlpha').text(attendanceSummary.alpha ?? 0);
                    $('#detailAttendanceSakit').text(attendanceSummary.sakit ?? 0);
                    $('#detailAttendanceIzin').text(attendanceSummary.izin ?? 0);

                    // Data Peringatan (SP)
                    displayWarningLetters(k.warning_letters || []);

                    if (isHr) {
                        activeCareerEmployeeId = k.id;
                        activeCareerHistory = k.career_histories || [];
                        displayCareerHistories(activeCareerHistory);
                    }

                    detailModal.show();
                }
            });
        }

        function displayWarningLetters(warningLetters) {
            const container = $('#warningLettersContainer');
            const cardView = $('#warningLettersCardView');
            const cardBody = $('#warningLettersCardBody');
            const badge = $('#warningLetterBadge');
            const noMessage = $('#noWarningLettersMessage');
            const tbody = $('#warningLettersBody');

            // Clear previous data
            tbody.empty();
            cardBody.empty();
            badge.hide();
            container.hide();
            cardView.hide();
            noMessage.show();

            if (!warningLetters || warningLetters.length === 0) {
                noMessage.show();
                container.hide();
                cardView.hide();
                badge.hide();
                return;
            }

            // Show badge with count
            badge.text(warningLetters.length).show();
            noMessage.hide();

            // Add warning letters to table (Desktop view)
            warningLetters.forEach(function(sp) {
                const spDate = formatDateToDisplay(sp.issue_date);
                const spTypeBadge = getSpTypeBadge(sp.sp_type);
                const statusBadge = getSpStatusBadge(sp.status);

                const row = `
                    <tr>
                        <td><strong>${sp.sp_number || '-'}</strong></td>
                        <td>${spTypeBadge}</td>
                        <td>${spDate}</td>
                        <td>${sp.violation || '-'}</td>
                        <td>${statusBadge}</td>
                    </tr>
                `;
                tbody.append(row);
            });

            // Add warning letters to card view (Mobile view)
            warningLetters.forEach(function(sp) {
                const spDate = formatDateToDisplay(sp.issue_date);
                const spTypeBadge = getSpTypeBadgeText(sp.sp_type);
                const statusBadge = getSpStatusBadgeText(sp.status);
                const statusBadgeClass = getSpStatusBadgeClass(sp.status);

                const card = `
                    <div class="sp-card">
                        <div class="sp-card-header">
                            <div class="sp-card-title">${sp.sp_number || 'N/A'}</div>
                            <div class="sp-card-status">
                                <span class="badge ${statusBadgeClass}">${statusBadge}</span>
                            </div>
                        </div>
                        <div class="sp-card-body">
                            <div class="sp-card-row">
                                <span class="sp-card-label">Jenis:</span>
                                <span class="sp-card-value">${spTypeBadge}</span>
                            </div>
                            <div class="sp-card-row">
                                <span class="sp-card-label">Tanggal:</span>
                                <span class="sp-card-value">${spDate}</span>
                            </div>
                            <div class="sp-card-row">
                                <span class="sp-card-label">Pelanggaran:</span>
                                <span class="sp-card-value text-start">${sp.violation || '-'}</span>
                            </div>
                        </div>
                    </div>
                `;
                cardBody.append(card);
            });

            // Show appropriate view
            container.show();
            cardView.show();
        }

        function displayCareerHistories(careerHistories) {
            if (!isHr) {
                return;
            }

            console.log('Career data from API:', careerHistories); // DEBUG

            const container = $('#careerHistoryContainer');
            const cardView = $('#careerHistoryCardView');
            const cardBody = $('#careerHistoryCardBody');
            const badge = $('#careerHistoryBadge');
            const noMessage = $('#noCareerHistoryMessage');
            const tbody = $('#careerHistoryBody');

            tbody.empty();
            cardBody.empty();
            badge.hide();
            container.hide();
            cardView.hide();
            noMessage.show();

            if (!careerHistories || careerHistories.length === 0) {
                return;
            }

            badge.text(careerHistories.length).show();
            noMessage.hide();

            careerHistories.forEach(function(career) {
                const effectiveDate = formatDateToDisplay(career.effective_date);
                const changedDate = formatDateToDisplay(career.updated_at || career.created_at);
                const previousPosition = career.previous_position ? career.previous_position.name : '-';
                const newPosition = career.new_position ? career.new_position.name : '-';
                const movementType = getCareerMovementBadge(career.movement_type);
                const movementText = getCareerMovementText(career.movement_type);
                const notes = career.notes || '-';

                const row = `
                    <tr>
                        <td>${effectiveDate}</td>
                        <td>${changedDate}</td>
                        <td>${previousPosition}</td>
                        <td>${newPosition}</td>
                        <td>${movementType}</td>
                        <td>${notes}</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-primary btn-edit-career" data-career-id="${career.id}">
                                <i class='bx bx-edit'></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-delete-career" data-career-id="${career.id}">
                                <i class='bx bx-trash'></i>
                            </button>
                        </td>
                    </tr>
                `;
                tbody.append(row);

                const card = `
                    <div class="career-card">
                        <div class="career-card-header">
                            <strong>${effectiveDate}</strong>
                            <span class="badge ${getCareerMovementBadgeClass(career.movement_type)}">${movementText}</span>
                        </div>
                        <div class="career-card-row">
                            <span class="career-card-label">Dari:</span>
                            <span class="career-card-value">${previousPosition}</span>
                        </div>
                        <div class="career-card-row">
                            <span class="career-card-label">Tanggal Ubah:</span>
                            <span class="career-card-value">${changedDate}</span>
                        </div>
                        <div class="career-card-row">
                            <span class="career-card-label">Ke:</span>
                            <span class="career-card-value">${newPosition}</span>
                        </div>
                        <div class="career-card-row">
                            <span class="career-card-label">Catatan:</span>
                            <span class="career-card-value">${notes}</span>
                        </div>
                        <div class="career-card-row">
                            <span class="career-card-label">Aksi:</span>
                            <span class="career-card-value">
                                <button type="button" class="btn btn-sm btn-outline-primary btn-edit-career" data-career-id="${career.id}">
                                    Edit
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-delete-career" data-career-id="${career.id}">
                                    Hapus
                                </button>
                            </span>
                        </div>
                    </div>
                `;
                cardBody.append(card);
            });

            container.show();
            cardView.show();
        }

        function openCareerEditModal(careerId) {
            if (!isHr) {
                return;
            }

            const career = activeCareerHistory.find(item => String(item.id) === String(careerId));
            if (!career) {
                Swal.fire('Error', 'Riwayat karir tidak ditemukan.', 'error');
                return;
            }

            $('#careerEmployeeId').val(activeCareerEmployeeId);
            $('#careerId').val(career.id);
            $('#careerPreviousPositionId').val(career.previous_position_id || '');
            $('#careerNewPositionId').val(career.new_position_id || '');
            
            // Extract YYYY-MM-DD from career.effective_date using regex (no timezone conversion)
            const effectiveDateStr = (career.effective_date || '').toString();
            const dateMatch = effectiveDateStr.match(/(\d{4})-(\d{2})-(\d{2})/);
            const effectiveDate = dateMatch ? `${dateMatch[1]}-${dateMatch[2]}-${dateMatch[3]}` : '';
            $('#careerEffectiveDate').val(effectiveDate);
            
            $('#careerMovementType').val(career.movement_type || 'mutasi');
            $('#careerNotes').val(career.notes || '');

            careerEditModal.show();
        }

        function saveCareerHistoryEdit() {
            const employeeId = $('#careerEmployeeId').val();
            const careerId = $('#careerId').val();

            const payload = {
                effective_date: $('#careerEffectiveDate').val(),
                movement_type: $('#careerMovementType').val(),
                previous_position_id: $('#careerPreviousPositionId').val() || null,
                new_position_id: $('#careerNewPositionId').val() || null,
                notes: $('#careerNotes').val(),
            };

            $.ajax({
                url: `/api/karyawan/${employeeId}/career-history/${careerId}`,
                method: 'PUT',
                data: payload,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    careerEditModal.hide();
                    showAlert(response.message, 'success');
                    showDetail(employeeId);
                },
                error: function(xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Gagal memperbarui riwayat karir.', 'error');
                }
            });
        }

        function deleteCareerHistory(careerId) {
            const employeeId = activeCareerEmployeeId;

            Swal.fire({
                title: 'Hapus Riwayat Karir?',
                text: 'Data riwayat karir yang dihapus tidak dapat dikembalikan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                $.ajax({
                    url: `/api/karyawan/${employeeId}/career-history/${careerId}`,
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        showAlert(response.message, 'success');
                        showDetail(employeeId);
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menghapus riwayat karir.', 'error');
                    }
                });
            });
        }

        function getCareerMovementBadge(type) {
            const badges = {
                'promosi': '<span class="badge bg-success">Promosi</span>',
                'mutasi': '<span class="badge bg-info text-white">Mutasi</span>',
                'demosi': '<span class="badge bg-danger">Demosi</span>',
            };
            return badges[type] || '<span class="badge bg-secondary">-</span>';
        }

        function getCareerMovementText(type) {
            const labels = {
                'promosi': 'Promosi',
                'mutasi': 'Mutasi',
                'demosi': 'Demosi',
            };
            return labels[type] || '-';
        }

        function getCareerMovementBadgeClass(type) {
            const classes = {
                'promosi': 'bg-success',
                'mutasi': 'bg-info text-white',
                'demosi': 'bg-danger',
            };
            return classes[type] || 'bg-secondary';
        }

        function getSpTypeBadge(spType) {
            const types = {
                'ST': '<span class="badge bg-info text-white">Surat Teguran</span>',
                'SP1': '<span class="badge bg-warning text-dark">SP 1</span>',
                'SP2': '<span class="badge bg-warning">SP 2</span>',
                'SP3': '<span class="badge bg-danger">SP 3</span>',
            };
            return types[spType] || `<span class="badge bg-secondary">${spType}</span>`;
        }

        function getSpTypeBadgeText(spType) {
            const types = {
                'ST': 'Surat Teguran',
                'SP1': 'SP 1',
                'SP2': 'SP 2',
                'SP3': 'SP 3',
            };
            return types[spType] || spType;
        }

        function getSpStatusBadge(status) {
            const statuses = {
                'aktif': '<span class="badge bg-danger">Aktif</span>',
                'selesai': '<span class="badge bg-success">Selesai</span>',
                'dibatalkan': '<span class="badge bg-secondary">Dibatalkan</span>',
            };
            return statuses[status] || `<span class="badge bg-secondary">${status}</span>`;
        }

        function getSpStatusBadgeText(status) {
            const statuses = {
                'aktif': 'Aktif',
                'selesai': 'Selesai',
                'dibatalkan': 'Dibatalkan',
            };
            return statuses[status] || status;
        }

        function getSpStatusBadgeClass(status) {
            const classes = {
                'aktif': 'bg-danger',
                'selesai': 'bg-success',
                'dibatalkan': 'bg-secondary',
            };
            return classes[status] || 'bg-secondary';
        }

        function deleteKaryawan(id) {
            Swal.fire({
                title: 'Hapus Karyawan?',
                html: 'Apakah Anda yakin ingin menghapus karyawan ini?<br><br><small class="text-danger">Peringatan: Data akun user juga akan terhapus.</small>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: '<i class="bx bx-trash"></i> Ya, Hapus!',
                cancelButtonText: '<i class="bx bx-x"></i> Batal',
                buttonsStyling: true,
                reverseButtons: true,
                allowOutsideClick: false,
                allowEscapeKey: false,
                backdrop: true,
                focusConfirm: false
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/api/karyawan/${id}`,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            Swal.fire({
                                title: 'Berhasil!',
                                text: response.message,
                                icon: 'success',
                                timer: 2000,
                                showConfirmButton: false,
                                allowOutsideClick: false
                            });
                            loadKaryawans(currentPage);
                        },
                        error: function(xhr) {
                            Swal.fire({
                                title: 'Gagal!',
                                text: xhr.responseJSON.message || 'Gagal menghapus karyawan',
                                icon: 'error',
                                confirmButtonText: 'OK',
                                allowOutsideClick: false
                            });
                        }
                    });
                }
            });
        }

        function showAlert(message, type) {
            const icon = type === 'success' ? 'bx-check-circle' : 'bx-error-circle';
            const alert = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    <i class='bx ${icon} me-2'></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `;
            $('#alertContainer').html(alert);
            setTimeout(function() {
                $('.alert').fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
        }

        function importKaryawan() {
            const fileInput = $('#import_file')[0];

            if (!fileInput.files.length) {
                $('#fileError').text('File Excel harus dipilih');
                $('#import_file').addClass('is-invalid');
                return;
            }

            const formData = new FormData();
            formData.append('file', fileInput.files[0]);

            $('#import_file').removeClass('is-invalid');
            $('#fileError').text('');
            $('#importBtn').prop('disabled', true);
            $('#importProgress').removeClass('d-none');

            $.ajax({
                url: '/api/karyawan/import',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    importModal.hide();
                    Swal.fire({
                        title: 'Berhasil!',
                        text: response.message,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    $('#importForm')[0].reset();
                    loadKaryawans(1);
                },
                error: function(xhr) {
                    let errorMessage = 'Terjadi kesalahan saat import';

                    if (xhr.status === 422) {
                        if (xhr.responseJSON.errors) {
                            errorMessage = '<ul class="mb-0 ps-3">';
                            xhr.responseJSON.errors.forEach(error => {
                                errorMessage += `<li>${error}</li>`;
                            });
                            errorMessage += '</ul>';
                        } else {
                            errorMessage = xhr.responseJSON.message;
                        }
                    }

                    Swal.fire({
                        title: 'Gagal Import!',
                        html: errorMessage,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                },
                complete: function() {
                    $('#importBtn').prop('disabled', false);
                    $('#importProgress').addClass('d-none');
                }
            });
        }
    </script>
@endpush
