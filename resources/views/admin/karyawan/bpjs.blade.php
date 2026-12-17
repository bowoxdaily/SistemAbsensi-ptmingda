@extends('layouts.app')

@section('title', 'Data BPJS')

@php
    $canEdit = in_array(optional(Auth::user())->role, ['manager', 'admin', 'superadmin'], true);
@endphp

@push('styles')
<style>
    .stat-card {
        border-left: 4px solid;
        transition: transform .15s;
        cursor: pointer;
    }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-card.total-card     { border-color: #4e73df; }
    .stat-card.missing-card   { border-color: #dc3545; }
    .stat-card.kesehatan-card { border-color: #ffc107; }
    .stat-card.naker-card     { border-color: #fd7e14; }
    .stat-card.faskes-card    { border-color: #6f42c1; }

    .stat-card .stat-number { font-size: 1.9rem; font-weight: 700; line-height: 1; }
    .stat-card .stat-label  { font-size: 0.78rem; text-transform: uppercase; letter-spacing: .05em; }

    .filter-active-badge .badge { font-size: .75rem; }
    .bpjs-missing { color: #dc3545; font-style: italic; }
</style>
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1">Data BPJS</h4>
            <p class="text-muted mb-0 d-none d-md-block">Pendataan BPJS Kesehatan, BPJS Ketenagakerjaan &amp; faskes tingkat 1</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if ($canEdit)
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="openImportBpjs()">
                    <i class='bx bx-upload me-1'></i> Import
                </button>
            @endif
            <button type="button" class="btn btn-outline-success btn-sm" onclick="exportBpjs()">
                <i class='bx bx-download me-1'></i> Export
            </button>
            <a href="{{ route('admin.karyawan.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class='bx bx-arrow-back me-1'></i> Data Karyawan
            </a>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md">
            <div class="card stat-card total-card h-100" onclick="setFilter('all')">
                <div class="card-body">
                    <div class="stat-number" id="sumTotal">0</div>
                    <div class="stat-label text-muted">Karyawan Aktif</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card stat-card missing-card h-100" onclick="setFilter('incomplete')">
                <div class="card-body">
                    <div class="stat-number" id="sumMissing">0</div>
                    <div class="stat-label text-muted">Belum Lengkap</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card stat-card kesehatan-card h-100" onclick="setFilter('incomplete')">
                <div class="card-body">
                    <div class="stat-number" id="sumKesehatan">0</div>
                    <div class="stat-label text-muted">Tanpa BPJS Kesehatan</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card stat-card naker-card h-100" onclick="setFilter('incomplete')">
                <div class="card-body">
                    <div class="stat-number" id="sumNaker">0</div>
                    <div class="stat-label text-muted">Tanpa BPJS Naker</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card stat-card faskes-card h-100" onclick="setFilter('incomplete')">
                <div class="card-body">
                    <div class="stat-number" id="sumFaskes">0</div>
                    <div class="stat-label text-muted">Tanpa Faskes 1</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small mb-1">Cari</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class='bx bx-search'></i></span>
                        <input type="text" class="form-control" id="searchInput" placeholder="Nama / Kode / NIK...">
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">Departemen</label>
                    <select class="form-select form-select-sm" id="filterDept">
                        <option value="">Semua Dept.</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1">Faskes 1</label>
                    <select class="form-select form-select-sm" id="filterFaskes" onchange="loadData(1)">
                        <option value="">Semua Faskes</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">Status Data</label>
                    <select class="form-select form-select-sm" id="filterStatus" onchange="loadData(1)">
                        <option value="incomplete">Hanya belum lengkap</option>
                        <option value="all">Semua karyawan aktif</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <button class="btn btn-primary btn-sm w-100" onclick="loadData(1)">
                        <i class='bx bx-filter-alt me-1'></i> Filter
                    </button>
                </div>
            </div>
            <div class="row g-2 mt-2 align-items-center">
                <div class="col-auto">
                    <button class="btn btn-outline-secondary btn-sm" onclick="resetFilter()">
                        <i class='bx bx-reset me-1'></i> Reset
                    </button>
                </div>
                <div class="col filter-active-badge" id="activeBadges"></div>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Daftar BPJS Karyawan</h5>
            <div class="d-flex align-items-center gap-2">
                <small class="text-muted d-none d-md-inline">Tampilkan:</small>
                <select class="form-select form-select-sm" id="perPageSelect" style="width:auto;" onchange="loadData(1)">
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                    <option value="all">Semua</option>
                </select>
                <small class="text-muted" id="totalLabel">Total: 0</small>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="d-none d-md-block">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:50px">#</th>
                                <th>Kode</th>
                                <th>Nama</th>
                                <th>Departemen</th>
                                <th>BPJS Kesehatan</th>
                                <th>BPJS Naker</th>
                                <th>Faskes 1</th>
                                <th>Terakhir Update</th>
                                <th class="text-center" style="width:70px">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <tr><td colspan="9" class="text-center py-4">
                                <div class="spinner-border text-primary" role="status"></div>
                            </td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="d-md-none" id="mobileCards">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            </div>
        </div>
        <div class="card-footer" id="paginationContainer" style="display:none">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small" id="paginationInfo"></div>
                <div id="paginationLinks"></div>
            </div>
        </div>
    </div>

    {{-- Modal import BPJS --}}
    <div class="modal fade" id="bpjsImportModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Import Data BPJS</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">
                        Gunakan file hasil <strong>Export</strong> sebagai template. Kolom yang dibaca:
                        <code>Kode Karyawan</code>, <code>BPJS Kesehatan</code>,
                        <code>BPJS Ketenagakerjaan</code>, <code>Faskes 1</code>.
                        Kolom yang dikosongkan tidak mengubah data lama.
                    </p>
                    <input type="file" class="form-control" id="bpjsImportFile" accept=".xlsx,.xls">
                    <div class="alert alert-danger mt-3 mb-0 d-none" id="bpjsImportErrors"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary btn-sm" id="bpjsImportSubmit" onclick="submitImportBpjs()">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="bpjsImportSpinner"></span>
                        Import
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal edit BPJS --}}
    <div class="modal fade" id="bpjsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Data BPJS</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="bpjsEmployeeId">
                    <p class="mb-3">Karyawan: <strong id="bpjsEmployeeName">-</strong>
                        <span class="text-muted" id="bpjsEmployeeCode"></span>
                    </p>

                    <div class="mb-3">
                        <label class="form-label" for="inputBpjsKesehatan">No. BPJS Kesehatan</label>
                        <input type="text" class="form-control" id="inputBpjsKesehatan" maxlength="20"
                            placeholder="0001234567890">
                        <small class="text-muted" id="infoBpjsKesehatan"></small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="inputBpjsNaker">No. BPJS Ketenagakerjaan</label>
                        <input type="text" class="form-control" id="inputBpjsNaker" maxlength="20"
                            placeholder="12345678901">
                        <small class="text-muted" id="infoBpjsNaker"></small>
                    </div>

                    <div class="mb-2">
                        <label class="form-label" for="inputBpjsFaskes">Faskes Tingkat 1</label>
                        <input type="text" class="form-control" id="inputBpjsFaskes" maxlength="100"
                            placeholder="Contoh: Klinik Aurel">
                        <small class="text-muted">Nama klinik / puskesmas tempat karyawan terdaftar.</small>
                    </div>

                    <div class="alert alert-light border small mb-0 mt-3" id="auditInfo" style="display:none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary btn-sm" id="bpjsSubmit" onclick="submitBpjs()">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="bpjsSpinner"></span>
                        Simpan
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const canEdit = @json($canEdit);
let currentPage = 1;
let lastSummary = {};
let rowsById = {};

function esc(v) {
    return String(v ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function formatDateTime(v) {
    if (!v) return '-';
    const d = new Date(String(v).replace(' ', 'T'));
    if (isNaN(d.getTime())) return esc(v);
    const p = n => String(n).padStart(2, '0');
    return `${p(d.getDate())}/${p(d.getMonth() + 1)}/${d.getFullYear()} ${p(d.getHours())}:${p(d.getMinutes())}`;
}

async function apiFetch(url, opts = {}) {
    const res = await fetch(url, {
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''
        },
        ...opts
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        const first = Object.values(data.errors || {})[0];
        throw new Error(Array.isArray(first) ? first[0] : (first || data.message || 'Gagal memproses permintaan'));
    }
    return data;
}

function cell(v) {
    return v ? esc(v) : '<span class="bpjs-missing">belum ada</span>';
}

function renderSummary(s) {
    lastSummary = s || {};
    $('#sumTotal').text(s.total ?? 0);
    $('#sumMissing').text(s.belum_lengkap ?? 0);
    $('#sumKesehatan').text(s.tanpa_kesehatan ?? 0);
    $('#sumNaker').text(s.tanpa_ketenagakerjaan ?? 0);
    $('#sumFaskes').text(s.tanpa_faskes ?? 0);
    $('#totalLabel').text(`Total: ${s.total ?? 0}`);
    renderFaskesOptions(s.faskes_distribution || []);
}

function renderFaskesOptions(items) {
    const cur = $('#filterFaskes').val();
    const opts = items.map(i =>
        `<option value="${esc(i.nama)}">${esc(i.nama)} (${i.total ?? 0})</option>`
    ).join('');
    $('#filterFaskes').html('<option value="">Semua Faskes</option>' + opts);
    if (cur) $('#filterFaskes').val(cur);
}

function renderActiveBadges() {
    const chips = [];
    const kw = $('#searchInput').val().trim();
    if (kw) chips.push(`<span class="badge bg-label-secondary">Cari: ${esc(kw)}</span>`);
    if ($('#filterDept').val()) chips.push(`<span class="badge bg-label-secondary">${esc($('#filterDept option:selected').text())}</span>`);
    if ($('#filterFaskes').val()) chips.push(`<span class="badge bg-label-primary">${esc($('#filterFaskes').val())}</span>`);
    if ($('#filterStatus').val() === 'incomplete') chips.push('<span class="badge bg-label-danger">Hanya belum lengkap</span>');
    $('#activeBadges').html(chips.join(' '));
}

function setFilter(mode) {
    $('#filterStatus').val(mode);
    loadData(1);
}

function resetFilter() {
    $('#searchInput').val('');
    $('#filterDept').val('');
    $('#filterFaskes').val('');
    $('#filterStatus').val('incomplete');
    loadData(1);
}

function loadDepartments() {
    apiFetch('/api/karyawan/master-data').then(r => {
        if (!r.success) return;
        const opts = (r.data.departments || [])
            .map(d => `<option value="${d.id}">${esc(d.name)}</option>`).join('');
        $('#filterDept').append(opts);
    }).catch(() => {});
}

function loadData(page) {
    currentPage = page || currentPage;
    renderActiveBadges();

    const params = {
        search: $('#searchInput').val().trim(),
        department_id: $('#filterDept').val(),
        faskes: $('#filterFaskes').val() || '',
        incomplete: $('#filterStatus').val() === 'incomplete' ? 1 : 0,
        per_page: $('#perPageSelect').val()
    };
    if (params.per_page !== 'all') params.page = currentPage;

    const spin = '<div class="spinner-border text-primary" role="status"></div>';
    $('#tableBody').html(`<tr><td colspan="9" class="text-center py-4">${spin}</td></tr>`);
    $('#mobileCards').html(`<div class="text-center py-4">${spin}</div>`);

    apiFetch('/api/karyawan/bpjs?' + $.param(params)).then(r => {
        if (!r.success) throw new Error(r.message || 'Gagal memuat data');
        renderSummary(r.summary);
        renderActiveBadges();
        renderRows(r.data, r.meta);
        renderPagination(r.meta);
    }).catch(err => {
        const msg = esc(err.message || 'Gagal memuat data');
        $('#tableBody').html(`<tr><td colspan="9" class="text-center text-danger py-4">${msg}</td></tr>`);
        $('#mobileCards').html(`<div class="p-3 text-center text-danger">${msg}</div>`);
    });
}

function editButton(e) {
    if (!canEdit) return '';
    return `<button class="btn btn-sm btn-icon btn-outline-primary" title="Update BPJS" onclick="openBpjsModal(${e.id})"><i class='bx bx-edit'></i></button>`;
}

function renderRows(rows, meta) {
    rowsById = {};
    rows.forEach(e => { rowsById[e.id] = e; });

    if (!rows.length) {
        $('#tableBody').html('<tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data</td></tr>');
        $('#mobileCards').html('<div class="p-3 text-center text-muted">Tidak ada data</div>');
        return;
    }

    const offset = meta.per_page === 'all' ? 0 : ((meta.current_page - 1) * meta.per_page);
    let html = '';
    let mobile = '';

    rows.forEach((e, idx) => {
        const no = offset + idx + 1;
        const upd = e.bpjs_updated_at
            ? `<div>${formatDateTime(e.bpjs_updated_at)}</div><small class="text-muted">${esc(e.bpjs_updated_by || '')}</small>`
            : '<span class="text-muted">-</span>';

        html += `<tr>
            <td>${no}</td>
            <td><code>${esc(e.employee_code)}</code></td>
            <td>${esc(e.name)}</td>
            <td>${esc(e.department || '-')}</td>
            <td>${cell(e.bpjs_kesehatan)}</td>
            <td>${cell(e.bpjs_ketenagakerjaan)}</td>
            <td>${cell(e.bpjs_faskes)}</td>
            <td class="text-nowrap"><small>${upd}</small></td>
            <td class="text-center">${editButton(e)}</td>
        </tr>`;

        mobile += `<div class="p-3 border-bottom">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="fw-semibold">${esc(e.name)}</div>
                    <small class="text-muted">${esc(e.employee_code)} &bull; ${esc(e.department || '-')}</small>
                </div>
                <div>${editButton(e)}</div>
            </div>
            <div class="mt-2 small">
                <div>BPJS Kesehatan: ${cell(e.bpjs_kesehatan)}</div>
                <div>BPJS Naker: ${cell(e.bpjs_ketenagakerjaan)}</div>
                <div>Faskes 1: ${cell(e.bpjs_faskes)}</div>
            </div>
            <div class="mt-1 small text-muted">Update: ${upd}</div>
        </div>`;
    });

    $('#tableBody').html(html);
    $('#mobileCards').html(mobile);
}

function pageRange(cur, last) {
    if (last <= 7) return Array.from({ length: last }, (_, i) => i + 1);
    const out = [1];
    if (cur > 3) out.push('...');
    for (let i = Math.max(2, cur - 1); i <= Math.min(last - 1, cur + 1); i++) out.push(i);
    if (cur < last - 2) out.push('...');
    out.push(last);
    return out;
}

function renderPagination(meta) {
    if (!meta || meta.per_page === 'all' || meta.last_page <= 1) {
        $('#paginationContainer').hide();
        return;
    }

    $('#paginationContainer').show();
    $('#paginationInfo').text(`Menampilkan ${meta.from ?? 0}-${meta.to ?? 0} dari ${meta.total} data`);

    let links = '<ul class="pagination pagination-sm mb-0">';
    links += `<li class="page-item ${meta.current_page <= 1 ? 'disabled' : ''}">
        <a class="page-link" href="#" onclick="loadData(${meta.current_page - 1}); return false;">&#8249;</a></li>`;

    pageRange(meta.current_page, meta.last_page).forEach(p => {
        links += p === '...'
            ? '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>'
            : `<li class="page-item ${p === meta.current_page ? 'active' : ''}">
                <a class="page-link" href="#" onclick="loadData(${p}); return false;">${p}</a></li>`;
    });

    links += `<li class="page-item ${meta.current_page >= meta.last_page ? 'disabled' : ''}">
        <a class="page-link" href="#" onclick="loadData(${meta.current_page + 1}); return false;">&#8250;</a></li>`;
    links += '</ul>';

    $('#paginationLinks').html(links);
}

function openBpjsModal(id) {
    const e = rowsById[id];
    if (!e) return;

    $('#bpjsEmployeeId').val(e.id);
    $('#bpjsEmployeeName').text(e.name);
    $('#bpjsEmployeeCode').text('(' + e.employee_code + ')');
    $('#inputBpjsKesehatan').val(e.bpjs_kesehatan || '');
    $('#inputBpjsNaker').val(e.bpjs_ketenagakerjaan || '');
    $('#inputBpjsFaskes').val(e.bpjs_faskes || '');

    $('#infoBpjsKesehatan').text(e.bpjs_kesehatan_registered_at
        ? 'Terdaftar: ' + formatDateTime(e.bpjs_kesehatan_registered_at) : '');
    $('#infoBpjsNaker').text(e.bpjs_ketenagakerjaan_registered_at
        ? 'Terdaftar: ' + formatDateTime(e.bpjs_ketenagakerjaan_registered_at) : '');

    if (e.bpjs_updated_at) {
        $('#auditInfo').show().html(`Terakhir diperbarui <strong>${formatDateTime(e.bpjs_updated_at)}</strong> oleh ${esc(e.bpjs_updated_by || '-')}`);
    } else {
        $('#auditInfo').hide().text('');
    }

    new bootstrap.Modal(document.getElementById('bpjsModal')).show();
}

async function submitBpjs() {
    const id = $('#bpjsEmployeeId').val();
    if (!id) return;

    $('#bpjsSpinner').removeClass('d-none');
    $('#bpjsSubmit').prop('disabled', true);

    try {
        const r = await apiFetch(`/api/karyawan/${id}/bpjs`, {
            method: 'PUT',
            body: JSON.stringify({
                bpjs_kesehatan: $('#inputBpjsKesehatan').val().trim(),
                bpjs_ketenagakerjaan: $('#inputBpjsNaker').val().trim(),
                bpjs_faskes: $('#inputBpjsFaskes').val().trim()
            })
        });

        bootstrap.Modal.getInstance(document.getElementById('bpjsModal')).hide();
        showToast(r.message || 'Data BPJS berhasil diperbarui');
        loadData(currentPage);
    } catch (err) {
        showToast(err.message || 'Gagal menyimpan data BPJS', 'danger');
    } finally {
        $('#bpjsSpinner').addClass('d-none');
        $('#bpjsSubmit').prop('disabled', false);
    }
}

function exportBpjs() {
    const params = new URLSearchParams({
        search: $('#searchInput').val().trim(),
        department_id: $('#filterDept').val(),
        incomplete: $('#filterStatus').val() === 'incomplete' ? 1 : 0
    });
    window.location.href = '{{ route("admin.karyawan.bpjs.export") }}?' + params.toString();
}

function openImportBpjs() {
    $('#bpjsImportFile').val('');
    $('#bpjsImportErrors').addClass('d-none').empty();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('bpjsImportModal')).show();
}

async function submitImportBpjs() {
    const file = $('#bpjsImportFile')[0]?.files?.[0];
    if (!file) {
        showToast('Pilih file Excel terlebih dahulu', 'danger');
        return;
    }

    const fd = new FormData();
    fd.append('file', file);

    $('#bpjsImportSpinner').removeClass('d-none');
    $('#bpjsImportSubmit').prop('disabled', true);
    $('#bpjsImportErrors').addClass('d-none').empty();

    try {
        const res = await fetch('{{ route("admin.karyawan.bpjs.import") }}', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''
            },
            body: fd
        });
        const data = await res.json().catch(() => ({}));

        if (!res.ok || !data.success) {
            const errors = data.errors || {};
            const list = Array.isArray(errors) ? errors : Object.values(errors).flat();
            let html = `<div class="fw-semibold mb-1">${esc(data.message || 'Import gagal')}</div>`;
            if (list.length) {
                html += `<ul class="mb-0 ps-3">${list.map(e => `<li>${esc(e)}</li>`).join('')}</ul>`;
            }
            $('#bpjsImportErrors').removeClass('d-none').html(html);
            if (data.updated) {
                loadData(currentPage);
            }
            return;
        }

        bootstrap.Modal.getInstance(document.getElementById('bpjsImportModal')).hide();
        showToast(data.message || 'Import berhasil');
        loadData(currentPage);
    } catch (err) {
        showToast(err.message || 'Gagal mengimport data BPJS', 'danger');
    } finally {
        $('#bpjsImportSpinner').addClass('d-none');
        $('#bpjsImportSubmit').prop('disabled', false);
    }
}

function showToast(msg, type = 'success') {
    const el = $(`<div class="position-fixed bottom-0 end-0 p-3" style="z-index:1090">
        <div class="alert alert-${type} shadow mb-0 py-2 px-3">${esc(msg)}</div>
    </div>`).appendTo('body');
    setTimeout(() => el.remove(), 3000);
}

$(function() {
    loadDepartments();
    loadData(1);

    $('#searchInput').on('keypress', function(e) {
        if (e.which === 13) { e.preventDefault(); loadData(1); }
    });
});
</script>
@endpush
