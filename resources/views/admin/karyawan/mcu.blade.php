@extends('layouts.app')

@section('title', 'Data MCU')

@php
    $canEdit = in_array(optional(Auth::user())->role, ['manager', 'admin', 'superadmin'], true);
@endphp

@push('styles')
<style>
    .mcu-badge-fit    { background-color: #d1e7dd; color: #0f5132; }
    .mcu-badge-note   { background-color: #fff3cd; color: #664d03; }
    .mcu-badge-khusus { background-color: #cfe2ff; color: #084298; }
    .mcu-badge-temp   { background-color: #ffe5d0; color: #7c3a00; }
</style>
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1">Data MCU</h4>
            <p class="text-muted mb-0 d-none d-md-block">Riwayat Medical Check Up karyawan (maks 5 pemeriksaan)</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if ($canEdit)
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="openImportMcu()">
                    <i class='bx bx-upload me-1'></i> Import
                </button>
            @endif
            <button type="button" class="btn btn-outline-success btn-sm" onclick="exportMcu()">
                <i class='bx bx-download me-1'></i> Export
            </button>
            <a href="{{ route('admin.karyawan.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class='bx bx-arrow-back me-1'></i> Data Karyawan
            </a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-5">
                    <label class="form-label small mb-1" for="searchInput">Cari</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class='bx bx-search'></i></span>
                        <input type="text" class="form-control" id="searchInput" placeholder="Nama / Kode / NIK...">
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <label class="form-label small mb-1" for="filterDept">Departemen</label>
                    <select class="form-select form-select-sm" id="filterDept">
                        <option value="">Semua Dept.</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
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
            <h5 class="mb-0">Riwayat MCU Karyawan</h5>
            <div class="d-flex align-items-center gap-2">
                <small class="text-muted d-none d-md-inline">Tampilkan:</small>
                <select class="form-select form-select-sm" id="perPageSelect" style="width:auto;" onchange="loadData(1)" aria-label="Jumlah baris per halaman">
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
                            <th>Status</th>
                            <th>Departemen</th>
                            <th>Posisi</th>
                            <th>MCU Terakhir</th>
                            <th class="text-center" style="width:70px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody"></tbody>
                </table>
            </div>
            <div class="d-md-none" id="mobileCards"></div>
        </div>
    </div>

    {{-- Modal edit MCU --}}
    <div class="modal fade" id="mcuModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Data MCU</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="mcuEmployeeId">
                    <p class="mb-3">Karyawan: <strong id="mcuEmployeeName">-</strong>
                        <span class="text-muted" id="mcuEmployeeCode"></span>
                    </p>
                    <div id="mcuRows">
                        @for ($i = 1; $i <= 5; $i++)
                            <div class="row g-2 g-md-3 mcu-row mb-2 {{ $i > 1 ? 'd-none' : '' }}">
                                <div class="col-12 col-sm-2 d-flex align-items-center">
                                    <span class="badge bg-label-secondary">MCU {{ $i }}</span>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <input type="date" class="form-control form-control-sm"
                                        name="mcu[{{ $i }}][tanggal]" aria-label="Tanggal MCU {{ $i }}">
                                </div>
                                <div class="col-6 col-sm-3">
                                    <select class="form-select form-select-sm"
                                        name="mcu[{{ $i }}][status]" aria-label="Status MCU {{ $i }}">
                                        <option value="">Status MCU</option>
                                        <option value="fit">Fit To Work</option>
                                        <option value="fit_with_note">Fit With Note</option>
                                        <option value="fit_with_note_khusus">Fit With Note Khusus</option>
                                        <option value="temporary_unfit">Temporary Unfit</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <input type="text" class="form-control form-control-sm"
                                        name="mcu[{{ $i }}][klinik]" placeholder="Nama klinik"
                                        aria-label="Nama klinik MCU {{ $i }}">
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary btn-sm" id="mcuSubmit" onclick="submitMcu()">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="mcuSpinner"></span>
                        Simpan
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal import MCU --}}
    <div class="modal fade" id="mcuImportModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Import Data MCU</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">
                        Gunakan file hasil <strong>Export</strong> sebagai template. Kolom yang dibaca:
                        <code>Kode Karyawan</code> dan <code>MCU 1-5 Tanggal/Status/Klinik</code>.
                        Baris MCU yang dikosongkan tidak mengubah data lama.
                    </p>
                    <input type="file" class="form-control" id="mcuImportFile" accept=".xlsx,.xls">
                    <div class="alert alert-danger mt-3 mb-0 d-none" id="mcuImportErrors"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary btn-sm" id="mcuImportSubmit" onclick="submitImportMcu()">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="mcuImportSpinner"></span>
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
const statusLabels = {
    fit: 'Fit To Work',
    fit_with_note: 'Fit With Note',
    fit_with_note_khusus: 'Fit With Note Khusus',
    temporary_unfit: 'Temporary Unfit'
};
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

function lastMcu(row) {
    const rows = Array.isArray(row.mcu) ? row.mcu.filter(r => r && (r.tanggal || r.status || r.klinik)) : [];
    return rows.length ? rows[rows.length - 1] : null;
}

function statusBadge(status) {
    if (!status) return '<span class="text-muted">-</span>';
    const cls = {
        fit: 'mcu-badge-fit',
        fit_with_note: 'mcu-badge-note',
        fit_with_note_khusus: 'mcu-badge-khusus',
        temporary_unfit: 'mcu-badge-temp'
    }[status] || 'mcu-badge-temp';
    return `<span class="badge ${cls}">${esc(statusLabels[status] || status)}</span>`;
}

function employeeStatusBadge(status) {
    if (!status) return '<span class="text-muted">-</span>';
    const cls = {
        active: 'success', inactive: 'secondary', resign: 'danger',
        mangkir: 'warning', gagal_probation: 'warning', pending: 'info', phk: 'dark'
    }[status] || 'secondary';
    const label = String(status).replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    return `<span class="badge bg-label-${cls}">${esc(label)}</span>`;
}

function renderActiveBadges() {
    const chips = [];
    const kw = $('#searchInput').val().trim();
    if (kw) chips.push(`<span class="badge bg-label-secondary">Cari: ${esc(kw)}</span>`);
    if ($('#filterDept').val()) chips.push(`<span class="badge bg-label-info">${esc($('#filterDept option:selected').text())}</span>`);
    $('#activeBadges').html(chips.join(' '));
}

function resetFilter() {
    $('#searchInput').val('');
    $('#filterDept').val('');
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

    const params = new URLSearchParams({
        search: $('#searchInput').val().trim(),
        department_id: $('#filterDept').val(),
        per_page: $('#perPageSelect').val()
    });
    if ($('#perPageSelect').val() !== 'all') params.set('page', currentPage);

    const spin = '<div class="spinner-border text-primary" role="status"></div>';
    $('#tableBody').html(`<tr><td colspan="8" class="text-center py-4">${spin}</td></tr>`);
    $('#mobileCards').html(`<div class="text-center py-4">${spin}</div>`);

    apiFetch('/api/karyawan/mcu?' + params.toString()).then(r => {
        if (!r.success) throw new Error(r.message || 'Gagal memuat data');
        $('#totalLabel').text(`Total: ${r.meta?.total ?? 0}`);
        renderRows(r.data, r.meta);
        renderPagination(r.meta);
    }).catch(err => {
        const msg = esc(err.message || 'Gagal memuat data');
        $('#tableBody').html(`<tr><td colspan="8" class="text-center text-danger py-4">${msg}</td></tr>`);
        $('#mobileCards').html(`<div class="p-3 text-center text-danger">${msg}</div>`);
    });
}

function editButton(e) {
    if (!canEdit) return '';
    return `<button class="btn btn-sm btn-icon btn-outline-primary" title="Update MCU" onclick="openMcuModal(${e.id})"><i class='bx bx-edit'></i></button>`;
}

function renderRows(rows, meta) {
    rowsById = {};
    rows.forEach(e => { rowsById[e.id] = e; });

    if (!rows.length) {
        $('#tableBody').html('<tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data</td></tr>');
        $('#mobileCards').html('<div class="p-3 text-center text-muted">Tidak ada data</div>');
        return;
    }

    const offset = meta.per_page === 'all' ? 0 : ((meta.current_page - 1) * meta.per_page);
    let html = '';
    let mobile = '';

    rows.forEach((e, idx) => {
        const no = offset + idx + 1;
        const last = lastMcu(e);
        const lastHtml = last
            ? `${statusBadge(last.status)}<div class="small text-muted mt-1">${esc(last.tanggal ? String(last.tanggal).slice(0, 10) : '-')}${last.klinik ? ' &bull; ' + esc(last.klinik) : ''}</div>`
            : '<span class="text-muted">Belum ada</span>';

        html += `<tr>
            <td>${no}</td>
            <td><code>${esc(e.employee_code)}</code></td>
            <td>${esc(e.name)}</td>
            <td>${employeeStatusBadge(e.status)}</td>
            <td>${esc(e.department || '-')}</td>
            <td>${esc(e.position || '-')}</td>
            <td>${lastHtml}</td>
            <td class="text-center">${editButton(e)}</td>
        </tr>`;

        mobile += `<div class="p-3 border-bottom">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="fw-semibold">${esc(e.name)}</div>
                    <small class="text-muted">${esc(e.employee_code)} &bull; ${esc(e.department || '-')}</small>
                </div>
                <div class="d-flex align-items-center gap-2">${editButton(e)}</div>
            </div>
            <div class="mt-2 small">
                <div>Status: ${employeeStatusBadge(e.status)}</div>
                <div>Posisi: ${esc(e.position || '-')}</div>
                <div class="mt-1">MCU terakhir: ${lastHtml}</div>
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

// Baris MCU berikutnya tampil setelah baris sebelumnya terisi.
function mcuRowFilled($row) {
    return $row.find('input, select').toArray().some((el) => String(el.value).trim() !== '');
}

function refreshMcuRows() {
    const rows = $('#mcuRows .mcu-row');
    rows.each(function(index) {
        $(this).toggleClass('d-none', index > 0 && !mcuRowFilled(rows.eq(index - 1)));
    });
}

function openMcuModal(id) {
    const e = rowsById[id];
    if (!e) return;

    $('#mcuEmployeeId').val(e.id);
    $('#mcuEmployeeName').text(e.name);
    $('#mcuEmployeeCode').text('(' + e.employee_code + ')');

    const rowsData = Array.isArray(e.mcu) ? e.mcu : [];
    const $rows = $('#mcuRows .mcu-row');
    $rows.each(function(index) {
        const row = rowsData[index] || {};
        $(this).find('input[type="date"]').val(row.tanggal ? String(row.tanggal).slice(0, 10) : '');
        $(this).find('select').val(row.status || '');
        $(this).find('input[type="text"]').val(row.klinik || '');
    });
    $rows.addClass('d-none').slice(0, Math.min(rowsData.length + 1, $rows.length)).removeClass('d-none');
    refreshMcuRows();

    bootstrap.Modal.getOrCreateInstance(document.getElementById('mcuModal')).show();
}

async function submitMcu() {
    const id = $('#mcuEmployeeId').val();
    if (!id) return;

    const mcu = $('#mcuRows .mcu-row').toArray().map((el) => ({
        tanggal: $(el).find('input[type="date"]').val() || '',
        status: $(el).find('select').val() || '',
        klinik: $(el).find('input[type="text"]').val() || ''
    }));

    $('#mcuSpinner').removeClass('d-none');
    $('#mcuSubmit').prop('disabled', true);

    try {
        const r = await apiFetch(`/api/karyawan/${id}/mcu`, {
            method: 'PUT',
            body: JSON.stringify({ mcu })
        });

        bootstrap.Modal.getInstance(document.getElementById('mcuModal')).hide();
        showToast(r.message || 'Data MCU berhasil diperbarui');
        loadData(currentPage);
    } catch (err) {
        showToast(err.message || 'Gagal menyimpan data MCU', 'danger');
    } finally {
        $('#mcuSpinner').addClass('d-none');
        $('#mcuSubmit').prop('disabled', false);
    }
}

function exportMcu() {
    const params = new URLSearchParams({
        search: $('#searchInput').val().trim(),
        department_id: $('#filterDept').val()
    });
    window.location.href = '{{ route("admin.karyawan.mcu.export") }}?' + params.toString();
}

function openImportMcu() {
    $('#mcuImportFile').val('');
    $('#mcuImportErrors').addClass('d-none').empty();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('mcuImportModal')).show();
}

async function submitImportMcu() {
    const file = $('#mcuImportFile')[0]?.files?.[0];
    if (!file) {
        showToast('Pilih file Excel terlebih dahulu', 'danger');
        return;
    }

    const fd = new FormData();
    fd.append('file', file);

    $('#mcuImportSpinner').removeClass('d-none');
    $('#mcuImportSubmit').prop('disabled', true);
    $('#mcuImportErrors').addClass('d-none').empty();

    try {
        const res = await fetch('{{ route("admin.karyawan.mcu.import") }}', {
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
            $('#mcuImportErrors').removeClass('d-none').html(html);
            if (data.updated) {
                loadData(currentPage);
            }
            return;
        }

        bootstrap.Modal.getInstance(document.getElementById('mcuImportModal')).hide();
        showToast(data.message || 'Import berhasil');
        loadData(currentPage);
    } catch (err) {
        showToast(err.message || 'Gagal mengimport data MCU', 'danger');
    } finally {
        $('#mcuImportSpinner').addClass('d-none');
        $('#mcuImportSubmit').prop('disabled', false);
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

    $(document).on('input change', '#mcuRows input, #mcuRows select', refreshMcuRows);

    $('#searchInput').on('keypress', function(e) {
        if (e.which === 13) { e.preventDefault(); loadData(1); }
    });
});
</script>
@endpush