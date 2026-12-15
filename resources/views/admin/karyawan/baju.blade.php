@extends('layouts.app')

@section('title', 'Data Baju')

@php
    $canEdit = in_array(optional(Auth::user())->role, ['manager', 'admin', 'superadmin'], true);
@endphp

@push('styles')
<style>
    .stat-card { border-left: 4px solid; transition: transform .15s; cursor: pointer; }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-card.total-card   { border-color: #4e73df; }
    .stat-card.sudah-card   { border-color: #198754; }
    .stat-card.belum-card   { border-color: #dc3545; }
    .stat-card .stat-number { font-size: 1.9rem; font-weight: 700; line-height: 1; }
    .stat-card .stat-label  { font-size: .78rem; text-transform: uppercase; letter-spacing: .05em; }
    .size-item { min-width: 58px; }
</style>
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1">Data Baju</h4>
            <p class="text-muted mb-0 d-none d-md-block">Rekap ukuran dan qty baju jabatan pengawas ke atas</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if ($canEdit)
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="openImportBaju()">
                    <i class='bx bx-upload me-1'></i> Import
                </button>
            @endif
            <button type="button" class="btn btn-outline-success btn-sm" onclick="exportBaju()">
                <i class='bx bx-download me-1'></i> Export
            </button>
            <a href="{{ route('admin.karyawan.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class='bx bx-arrow-back me-1'></i> Data Karyawan
            </a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card stat-card total-card h-100" onclick="setFilter('')">
                <div class="card-body">
                    <div class="stat-number" id="sumTotal">0</div>
                    <div class="stat-label text-muted">Karyawan Eligible</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card sudah-card h-100" onclick="setFilter('ya')">
                <div class="card-body">
                    <div class="stat-number" id="sumSudah">0</div>
                    <div class="stat-label text-muted">Sudah Dapat</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card belum-card h-100" onclick="setFilter('tidak')">
                <div class="card-body">
                    <div class="stat-number" id="sumBelum">0</div>
                    <div class="stat-label text-muted">Belum Dapat</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="stat-label text-muted mb-2">Rekap Ukuran (Qty)</div>
                    <div id="sizeRecap" class="d-flex flex-wrap gap-1">
                        <span class="text-muted small">-</span>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small mb-1">Cari</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class='bx bx-search'></i></span>
                        <input type="text" class="form-control" id="searchInput" placeholder="Nama / Kode / NIK...">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1">Departemen</label>
                    <select class="form-select form-select-sm" id="filterDept">
                        <option value="">Semua Dept.</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1">Status Baju</label>
                    <select class="form-select form-select-sm" id="filterBaju" onchange="loadData(1)">
                        <option value="">Semua Status</option>
                        <option value="ya">Dapat Baju</option>
                        <option value="tidak">Tidak Dapat</option>
                    </select>
                </div>
                <div class="col-12 col-md-2">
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
                <div class="col" id="activeBadges"></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Rekap Baju Karyawan</h5>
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
            <div class="d-none d-md-block table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Sub Departemen</th>
                            <th>Posisi</th>
                            <th>Status Baju</th>
                            <th>Ukuran</th>
                            <th>Qty</th>
                            <th class="text-center" style="width:70px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody"></tbody>
                </table>
            </div>
            <div class="d-md-none" id="mobileCards"></div>
        </div>
    </div>

    {{-- Modal edit baju --}}
    <div class="modal fade" id="bajuModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Data Baju</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="bajuEmployeeId">
                    <p class="mb-3">Karyawan: <strong id="bajuEmployeeName">-</strong>
                        <span class="text-muted" id="bajuEmployeeCode"></span>
                    </p>
                    <div class="mb-3">
                        <label class="form-label d-block">Dapat Baju?</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="modalBajuDapat"
                                id="bajuModalDapatTidak" value="0" checked>
                            <label class="form-check-label" for="bajuModalDapatTidak">Tidak</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="modalBajuDapat"
                                id="bajuModalDapatYa" value="1">
                            <label class="form-check-label" for="bajuModalDapatYa">Ya</label>
                        </div>
                    </div>
                    <div id="bajuModalFields" class="row g-3" style="display:none;">
                        <div class="col-6">
                            <label class="form-label" for="bajuModalUkuran">Ukuran</label>
                            <select class="form-select" id="bajuModalUkuran">
                                <option value="">Pilih Ukuran...</option>
                                <option value="S">S</option>
                                <option value="M">M</option>
                                <option value="L">L</option>
                                <option value="XL">XL</option>
                                <option value="XXL">XXL</option>
                                <option value="XXXL">XXXL</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="bajuModalQty">Qty</label>
                            <input type="number" class="form-control" id="bajuModalQty" min="1" max="999" step="1">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary btn-sm" id="bajuSubmit" onclick="submitBaju()">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="bajuSpinner"></span>
                        Simpan
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal import baju --}}
    <div class="modal fade" id="bajuImportModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Import Data Baju</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">
                        Gunakan file hasil <strong>Export</strong> sebagai template. Kolom yang dibaca:
                        <code>Kode Karyawan</code>, <code>Dapat Baju</code> (Ya/Tidak), <code>Ukuran</code>, dan <code>Qty</code>.
                    </p>
                    <input type="file" class="form-control" id="bajuImportFile" accept=".xlsx,.xls">
                    <div class="alert alert-danger mt-3 mb-0 d-none" id="bajuImportErrors"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary btn-sm" id="bajuImportSubmit" onclick="submitImportBaju()">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="bajuImportSpinner"></span>
                        Import
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-3" id="paginationContainer" style="display:none;">
        <small class="text-muted" id="paginationInfo"></small>
        <div id="paginationLinks"></div>
    </div>
</div>
@endsection


@push('scripts')
<script>
const canEdit = @json($canEdit);
let currentPage = 1;
let rowsById = {};

function esc(v) {
    return String(v ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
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

function statusBadge(dapat) {
    return dapat
        ? '<span class="badge bg-label-success">Ya</span>'
        : '<span class="badge bg-label-secondary">Tidak</span>';
}

function renderSummary(s) {
    s = s || {};
    $('#sumTotal').text(s.total ?? 0);
    $('#sumSudah').text(s.sudah_dapat ?? 0);
    $('#sumBelum').text(s.belum_dapat ?? 0);
    $('#totalLabel').text(`Total: ${s.total ?? 0}`);

    const sizes = s.sizes || {};
    const html = Object.keys(sizes).map(size => {
        const item = sizes[size] || {};
        return `<span class="badge bg-label-primary size-item">${esc(size)}: ${item.qty ?? 0}</span>`;
    }).join('');
    $('#sizeRecap').html(html || '<span class="text-muted small">-</span>');
}

function renderActiveBadges() {
    const chips = [];
    const kw = $('#searchInput').val().trim();
    if (kw) chips.push(`<span class="badge bg-label-secondary">Cari: ${esc(kw)}</span>`);
    if ($('#filterDept').val()) chips.push(`<span class="badge bg-label-info">${esc($('#filterDept option:selected').text())}</span>`);
    if ($('#filterBaju').val()) {
        chips.push(`<span class="badge bg-label-primary">${esc($('#filterBaju option:selected').text())}</span>`);
    }
    $('#activeBadges').html(chips.join(' '));
}

function setFilter(value) {
    $('#filterBaju').val(value);
    loadData(1);
}

function resetFilter() {
    $('#searchInput').val('');
    $('#filterDept').val('');
    $('#filterBaju').val('');
    loadData(1);
}

function bajuFilterParams() {
    return new URLSearchParams({
        search: $('#searchInput').val().trim(),
        department_id: $('#filterDept').val(),
        baju: $('#filterBaju').val()
    });
}

function exportBaju() {
    window.location.href = '{{ route("admin.karyawan.baju.export") }}?' + bajuFilterParams().toString();
}

function openImportBaju() {
    $('#bajuImportFile').val('');
    $('#bajuImportErrors').addClass('d-none').empty();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('bajuImportModal')).show();
}

async function submitImportBaju() {
    const file = $('#bajuImportFile')[0]?.files?.[0];
    if (!file) {
        showToast('Pilih file Excel terlebih dahulu', 'danger');
        return;
    }

    const fd = new FormData();
    fd.append('file', file);

    $('#bajuImportSpinner').removeClass('d-none');
    $('#bajuImportSubmit').prop('disabled', true);
    $('#bajuImportErrors').addClass('d-none').empty();

    try {
        const res = await fetch('{{ route("admin.karyawan.baju.import") }}', {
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
            $('#bajuImportErrors').removeClass('d-none').html(html);
            if (data.updated) {
                loadData(currentPage);
            }
            return;
        }

        bootstrap.Modal.getInstance(document.getElementById('bajuImportModal')).hide();
        showToast(data.message || 'Import berhasil');
        loadData(currentPage);
    } catch (err) {
        showToast(err.message || 'Gagal mengimport data baju', 'danger');
    } finally {
        $('#bajuImportSpinner').addClass('d-none');
        $('#bajuImportSubmit').prop('disabled', false);
    }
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

    const params = new URLSearchParams({
        search: $('#searchInput').val().trim(),
        department_id: $('#filterDept').val(),
        baju: $('#filterBaju').val(),
        per_page: $('#perPageSelect').val()
    });
    if ($('#perPageSelect').val() !== 'all') params.set('page', currentPage);

    const spin = '<div class="spinner-border text-primary" role="status"></div>';
    $('#tableBody').html(`<tr><td colspan="9" class="text-center py-4">${spin}</td></tr>`);
    $('#mobileCards').html(`<div class="text-center py-4">${spin}</div>`);

    apiFetch('/api/karyawan/baju?' + params.toString()).then(r => {
        if (!r.success) throw new Error(r.message || 'Gagal memuat data');
        renderSummary(r.summary);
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
    return `<button class="btn btn-sm btn-icon btn-outline-primary" title="Update baju" onclick="openBajuModal(${e.id})"><i class='bx bx-edit'></i></button>`;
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
        const ukuran = e.baju_dapat ? (e.baju_ukuran || '-') : '-';
        const qty = e.baju_dapat ? (e.baju_qty ?? '-') : '-';

        html += `<tr>
            <td>${no}</td>
            <td><code>${esc(e.employee_code)}</code></td>
            <td>${esc(e.name)}</td>
            <td>${esc(e.sub_department || '-')}</td>
            <td>${esc(e.position || '-')}</td>
            <td>${statusBadge(e.baju_dapat)}</td>
            <td>${esc(ukuran)}</td>
            <td>${esc(qty)}</td>
            <td class="text-center">${editButton(e)}</td>
        </tr>`;

        mobile += `<div class="p-3 border-bottom">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="fw-semibold">${esc(e.name)}</div>
                    <small class="text-muted">${esc(e.employee_code)} &bull; ${esc(e.sub_department || '-')}</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    ${statusBadge(e.baju_dapat)}
                    ${editButton(e)}
                </div>
            </div>
            <div class="mt-2 small">
                <div>Posisi: ${esc(e.position || '-')}</div>
                <div>Ukuran: ${esc(ukuran)} &nbsp; Qty: ${esc(qty)}</div>
            </div>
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

function toggleBajuFields() {
    const show = $('#bajuModalDapatYa').is(':checked');
    $('#bajuModalFields').toggle(show);
    if (!show) {
        $('#bajuModalUkuran').val('');
        $('#bajuModalQty').val('');
    }
}

function openBajuModal(id) {
    const e = rowsById[id];
    if (!e) return;

    $('#bajuEmployeeId').val(e.id);
    $('#bajuEmployeeName').text(e.name);
    $('#bajuEmployeeCode').text('(' + e.employee_code + ')');

    const dapat = !!e.baju_dapat;
    $('#bajuModalDapatYa').prop('checked', dapat);
    $('#bajuModalDapatTidak').prop('checked', !dapat);
    $('#bajuModalUkuran').val(e.baju_ukuran || '');
    $('#bajuModalQty').val(e.baju_qty ?? '');
    toggleBajuFields();

    bootstrap.Modal.getOrCreateInstance(document.getElementById('bajuModal')).show();
}

async function submitBaju() {
    const id = $('#bajuEmployeeId').val();
    if (!id) return;

    $('#bajuSpinner').removeClass('d-none');
    $('#bajuSubmit').prop('disabled', true);

    try {
        const r = await apiFetch(`/api/karyawan/${id}/baju`, {
            method: 'PUT',
            body: JSON.stringify({
                baju_dapat: $('#bajuModalDapatYa').is(':checked') ? 1 : 0,
                baju_ukuran: $('#bajuModalUkuran').val(),
                baju_qty: $('#bajuModalQty').val()
            })
        });

        bootstrap.Modal.getInstance(document.getElementById('bajuModal')).hide();
        showToast(r.message || 'Data baju berhasil diperbarui');
        loadData(currentPage);
    } catch (err) {
        showToast(err.message || 'Gagal menyimpan data baju', 'danger');
    } finally {
        $('#bajuSpinner').addClass('d-none');
        $('#bajuSubmit').prop('disabled', false);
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

    $('#bajuModalDapatYa, #bajuModalDapatTidak').on('change', toggleBajuFields);

    $('#searchInput').on('keypress', function(e) {
        if (e.which === 13) { e.preventDefault(); loadData(1); }
    });
});
</script>
@endpush
