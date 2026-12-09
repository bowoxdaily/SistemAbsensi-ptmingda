@extends('layouts.app')

@section('title', 'Masa Percobaan')

@php
    // Viewer (PIC HR) boleh memutuskan probation selama PIN halaman sudah dibuka.
    // Route probation/confirm|fail ada di grup 'viewer' (routes/api.php);
    // guard PIN + validasi state ada di KaryawanController::probationDecide().
    $canDecide = true;
@endphp

@push('styles')
<style>
    .stat-card {
        border-left: 4px solid;
        transition: transform .15s;
        cursor: pointer;
    }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-card.total-card    { border-color: #4e73df; }
    .stat-card.critical-card { border-color: #dc3545; }
    .stat-card.upcoming-card { border-color: #ffc107; }
    .stat-card.overdue-card  { border-color: #7f1d1d; }

    .stat-card .stat-number { font-size: 1.9rem; font-weight: 700; line-height: 1; }
    .stat-card .stat-label  { font-size: 0.78rem; text-transform: uppercase; letter-spacing: .05em; }

    .filter-active-badge .badge { font-size: .75rem; }
    .table-remaining-badge { min-width: 100px; display: inline-block; text-align: center; }
</style>
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1">Masa Percobaan</h4>
            <p class="text-muted mb-0 d-none d-md-block">Evaluasi karyawan probation (3 bulan sejak tanggal masuk)</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.karyawan.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class='bx bx-arrow-back me-1'></i> Data Karyawan
            </a>
            <button class="btn btn-success btn-sm" onclick="exportData()">
                <i class='bx bx-export me-1'></i> <span class="d-none d-sm-inline">Export Excel</span>
            </button>
            <form method="POST" action="{{ route('admin.karyawan.probation.lock') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm" title="Kunci akses halaman ini">
                    <i class='bx bx-lock-alt me-1'></i> <span class="d-none d-sm-inline">Kunci</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card stat-card total-card h-100" onclick="setKategori('all')">
                <div class="card-body">
                    <div class="stat-number" id="sumTotal">0</div>
                    <div class="stat-label text-muted" id="sumTotalLabel">Total Probation</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card critical-card h-100" onclick="setKategori('due')">
                <div class="card-body">
                    <div class="stat-number" id="sumCritical">0</div>
                    <div class="stat-label text-muted" id="sumCriticalLabel">&le; 7 Hari</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card upcoming-card h-100" onclick="setKategori('due')">
                <div class="card-body">
                    <div class="stat-number" id="sumUpcoming">0</div>
                    <div class="stat-label text-muted" id="sumUpcomingLabel">8-30 Hari</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card overdue-card h-100" onclick="setKategori('overdue')">
                <div class="card-body">
                    <div class="stat-number" id="sumOverdue">0</div>
                    <div class="stat-label text-muted" id="sumOverdueLabel">Terlambat</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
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
                    <label class="form-label small mb-1">Kategori</label>
                    <select class="form-select form-select-sm" id="filterKategori" onchange="loadData(1)">
                        <option value="due">Jatuh Tempo (30 hari)</option>
                        <option value="overdue">Terlambat</option>
                        <option value="all">Semua Probation</option>
                        <option value="history">Riwayat Keputusan</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1">Departemen</label>
                    <select class="form-select form-select-sm" id="filterDept">
                        <option value="">Semua Dept.</option>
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
                <div class="col filter-active-badge" id="activeBadges"></div>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Daftar Karyawan</h5>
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
            <!-- Desktop -->
            <div class="d-none d-md-block">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:50px">#</th>
                                <th>Kode</th>
                                <th>Nama</th>
                                <th>Departemen</th>
                                <th>Jabatan</th>
                                <th>Masuk</th>
                                <th>Berakhir</th>
                                <th class="text-center" id="colRemaining">Sisa</th>
                                <th class="text-center" style="width:130px">Aksi</th>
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
            <!-- Mobile -->
            <div class="d-md-none" id="mobileCards">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            </div>
        </div>
        <!-- Pagination -->
        <div class="card-footer" id="paginationContainer" style="display:none">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small" id="paginationInfo"></div>
                <div id="paginationLinks"></div>
            </div>
        </div>
    </div>

    {{-- Drawer detail --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="detailDrawer" aria-labelledby="detailDrawerLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="detailDrawerLabel">Detail Karyawan</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body" id="detailBody">
            <div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></div>
        </div>
    </div>

    {{-- Modal keputusan probation (viewer PIC HR ikut boleh) --}}
    <div class="modal fade" id="decisionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="decisionTitle">Keputusan Probation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="decisionEmployeeId">
                    <input type="hidden" id="decisionType">
                    <p class="mb-3">Karyawan: <strong id="decisionEmployeeName">-</strong></p>
                    <div class="mb-3">
                        <label class="form-label">Tanggal efektif</label>
                        <input type="date" class="form-control" id="decisionDate">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">
                            Catatan <span class="text-danger" id="decisionNoteRequired" style="display:none">*</span>
                        </label>
                        <textarea class="form-control" id="decisionNote" rows="3" placeholder="Alasan / pertimbangan..."></textarea>
                    </div>
                    <div class="alert alert-warning small mb-0 mt-3" id="decisionWarning" style="display:none">
                        Karyawan akan ditandai gagal probation dan keluar dari daftar aktif.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary btn-sm" id="decisionSubmit" onclick="submitDecision()">Simpan</button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
const canDecide = @json($canDecide);
const DECISION = {
    confirmed:     { label: 'Diangkat Tetap',  class: 'bg-label-success' },
    auto_promoted: { label: 'Auto-promosi',    class: 'bg-label-info' },
    failed:        { label: 'Gagal Probation', class: 'bg-label-danger' }
};
const KATEGORI_LABEL = {
    due: 'Jatuh Tempo (30 hari)',
    overdue: 'Terlambat',
    all: 'Semua Probation',
    history: 'Riwayat Keputusan'
};

let currentPage = 1;

function esc(v) {
    return String(v ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function formatDate(v) {
    if (!v) return '-';
    const p = String(v).slice(0, 10).split('-');
    return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : v;
}

async function apiFetch(url, opts = {}) {
    const res = await fetch(url, {
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
        ...opts
    });
    const data = await res.json().catch(() => ({}));
    if (res.status === 403) {
        throw new Error(data.message || 'Akses masa percobaan terkunci. Masukkan PIN terlebih dahulu.');
    }
    return data;
}

function remainingBadge(days) {
    if (days === null || days === undefined) return '<span class="text-muted">-</span>';
    const cls = days <= 7 ? 'bg-label-danger' : days <= 30 ? 'bg-label-warning' : 'bg-label-secondary';
    const txt = days < 0 ? `Lewat ${Math.abs(days)} hari` : `${days} hari`;
    return `<span class="badge ${cls} table-remaining-badge">${txt}</span>`;
}

function renderSummary(s, kat) {
    const h = kat === 'history';
    $('#sumTotal').text(s.total ?? 0);
    $('#sumCritical').text(s.critical ?? 0);
    $('#sumUpcoming').text(s.upcoming ?? 0);
    $('#sumOverdue').text(s.overdue ?? 0);
    $('#sumTotalLabel').text(h ? 'Total Keputusan' : 'Total Probation');
    $('#sumCriticalLabel').text(h ? 'Diangkat Tetap' : '≤ 7 Hari');
    $('#sumUpcomingLabel').text(h ? 'Auto-promosi' : '8-30 Hari');
    $('#sumOverdueLabel').text(h ? 'Gagal Probation' : 'Terlambat');
    $('#totalLabel').text(`Total: ${s.total ?? 0}`);
}

function renderActiveBadges(kat) {
    const chips = [];
    if (kat !== 'due') chips.push(`<span class="badge bg-label-primary">${KATEGORI_LABEL[kat]}</span>`);
    const s = $('#searchInput').val().trim();
    if (s) chips.push(`<span class="badge bg-label-secondary">Cari: ${esc(s)}</span>`);
    const d = $('#filterDept option:selected').text();
    if ($('#filterDept').val()) chips.push(`<span class="badge bg-label-secondary">${esc(d)}</span>`);
    $('#activeBadges').html(chips.join(' '));
}

function setKategori(kat) {
    $('#filterKategori').val(kat);
    loadData(1);
}

function resetFilter() {
    $('#searchInput').val('');
    $('#filterDept').val('');
    setKategori('due');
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
    const kat = $('#filterKategori').val();
    renderActiveBadges(kat);

    const params = {
        window:        kat,
        search:        $('#searchInput').val().trim(),
        department_id: $('#filterDept').val(),
        per_page:      $('#perPageSelect').val()
    };
    if (params.per_page !== 'all') params.page = currentPage;

    $('#tableBody').html('<tr><td colspan="9" class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></td></tr>');
    $('#mobileCards').html('<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></div>');

    apiFetch('/api/karyawan/probation?' + $.param(params)).then(r => {
        if (!r.success) throw new Error(r.message || 'Gagal memuat data');
        renderSummary(r.summary, kat);
        renderRows(r.data, r.meta, kat);
        renderPagination(r.meta);
    }).catch(err => {
        const msg = esc(err.message || 'Gagal memuat data');
        $('#tableBody').html(`<tr><td colspan="9" class="text-center text-danger py-4">${msg}</td></tr>`);
        $('#mobileCards').html(`<div class="p-3 text-center text-danger">${msg}</div>`);
    });
}
function actionButtons(e, isHistory) {
    let b = `<button class="btn btn-sm btn-icon btn-outline-secondary" title="Detail" onclick="openDetail(${e.id})"><i class='bx bx-show'></i></button>`;
    if (!isHistory && canDecide) {
        b += `<button class="btn btn-sm btn-icon btn-outline-success" title="Angkat jadi karyawan tetap" onclick="openDecision(${e.id}, '${esc(e.name)}', 'confirmed')"><i class='bx bx-check'></i></button>`;
        b += `<button class="btn btn-sm btn-icon btn-outline-danger" title="Tandai gagal probation" onclick="openDecision(${e.id}, '${esc(e.name)}', 'failed')"><i class='bx bx-x'></i></button>`;
    }
    return `<div class="btn-group btn-group-sm" role="group">${b}</div>`;
}

function renderRows(rows, meta, kat) {
    const isHistory = kat === 'history';
    $('#colRemaining').text(isHistory ? 'Keputusan' : 'Sisa');

    if (!rows.length) {
        $('#tableBody').html('<tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data</td></tr>');
        $('#mobileCards').html('<div class="p-3 text-center text-muted">Tidak ada data</div>');
        return;
    }

    const offset = meta.per_page === 'all' ? 0 : (meta.current_page - 1) * meta.per_page;
    let html = '';
    let mobile = '';

    rows.forEach((e, idx) => {
        const no   = offset + idx + 1;
        const dept = e.department || '-';
        const pos  = e.position || '-';
        const join = formatDate(e.join_date);
        const end  = formatDate(e.end_date);

        let col;
        if (isHistory) {
            const dn = DECISION[e.probation_decision] || { label: e.probation_decision || '-', class: 'bg-label-secondary' };
            col = `<span class="badge ${dn.class}">${dn.label}</span>`;
            if (e.probation_decided_at) {
                col += `<div><small class="text-muted">${formatDate(e.probation_decided_at)}${e.probation_decided_by ? ' &middot; ' + esc(e.probation_decided_by) : ''}</small></div>`;
            }
            if (e.probation_note) {
                col += `<i class='bx bx-comment-detail text-muted' title="${esc(e.probation_note)}"></i>`;
            }
        } else {
            col = remainingBadge(e.remaining_days);
        }

        html += `<tr>
            <td>${no}</td>
            <td><code>${esc(e.employee_code)}</code></td>
            <td>${esc(e.name)}</td>
            <td>${esc(dept)}</td>
            <td>${esc(pos)}</td>
            <td>${join}</td>
            <td>${isHistory ? '-' : end}</td>
            <td class="text-center">${col}</td>
            <td class="text-center">${actionButtons(e, isHistory)}</td>
        </tr>`;

        mobile += `<div class="p-3 border-bottom">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="fw-semibold">${esc(e.name)}</div>
                    <small class="text-muted">${esc(e.employee_code)} &bull; ${esc(dept)}</small><br>
                    <small class="text-muted">${esc(pos)}</small>
                </div>
                <div class="text-end">${col}</div>
            </div>
            <div class="mt-1 small text-muted">Masuk: ${join}${isHistory ? '' : ' &bull; Berakhir: ' + end}</div>
            <div class="mt-2">${actionButtons(e, isHistory)}</div>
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
function detailRow(label, value) {
    return `<tr><th class="text-muted fw-normal" style="width:40%">${label}</th><td>${value || '-'}</td></tr>`;
}

function openDetail(id) {
    $('#detailBody').html('<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></div>');
    new bootstrap.Offcanvas(document.getElementById('detailDrawer')).show();

    apiFetch(`/api/karyawan/${id}`).then(r => {
        if (!r.success) throw new Error(r.message || 'Gagal memuat detail');
        const d   = r.data;
        const att = d.attendance_summary || {};
        const dec = DECISION[d.probation_decision];
        const status = dec ? `<span class="badge ${dec.class}">${dec.label}</span>` : '-';

        $('#detailBody').html(`
            <div class="mb-3">
                <h6 class="fw-bold mb-1">${esc(d.name)}</h6>
                <small class="text-muted">${esc(d.employee_code)}</small>
            </div>
            <table class="table table-sm">
                <tbody>
                    ${detailRow('Departemen', esc(d.department ? d.department.name : '-'))}
                    ${detailRow('Jabatan', esc(d.position ? d.position.name : '-'))}
                    ${detailRow('Tanggal Masuk', formatDate(d.join_date))}
                    ${detailRow('Status Kerja', esc(d.employment_status))}
                    ${detailRow('Keputusan', status)}
                    ${detailRow('Tgl Keputusan', formatDate(d.probation_decided_at))}
                    ${detailRow('Catatan', esc(d.probation_note))}
                </tbody>
            </table>
            <h6 class="fw-bold mt-4 mb-2">Ringkasan Absensi</h6>
            <div class="row g-2 text-center">
                <div class="col-3"><div class="border rounded py-2"><div class="fw-bold">${att.hadir ?? 0}</div><small class="text-muted">Hadir</small></div></div>
                <div class="col-3"><div class="border rounded py-2"><div class="fw-bold text-danger">${att.alpha ?? 0}</div><small class="text-muted">Alpha</small></div></div>
                <div class="col-3"><div class="border rounded py-2"><div class="fw-bold">${att.sakit ?? 0}</div><small class="text-muted">Sakit</small></div></div>
                <div class="col-3"><div class="border rounded py-2"><div class="fw-bold">${att.izin ?? 0}</div><small class="text-muted">Izin</small></div></div>
            </div>
        `);
    }).catch(err => {
        $('#detailBody').html(`<div class="alert alert-danger mb-0">${esc(err.message)}</div>`);
    });
}

function openDecision(id, name, type) {
    $('#decisionEmployeeId').val(id);
    $('#decisionType').val(type);
    $('#decisionEmployeeName').text(name);
    $('#decisionNote').val('');
    $('#decisionDate').val(new Date().toISOString().slice(0, 10));
    $('#decisionTitle').text(type === 'confirmed' ? 'Angkat Jadi Karyawan Tetap' : 'Tandai Gagal Probation');
    $('#decisionNoteRequired').toggle(type === 'failed');
    $('#decisionWarning').toggle(type === 'failed');
    new bootstrap.Modal(document.getElementById('decisionModal')).show();
}

function submitDecision() {
    const id   = $('#decisionEmployeeId').val();
    const type = $('#decisionType').val();
    const note = $('#decisionNote').val().trim();

    if (type === 'failed' && !note) {
        alert('Catatan wajib diisi untuk Gagal Probation');
        return;
    }

    const btn = $('#decisionSubmit');
    btn.prop('disabled', true).text('Menyimpan...');

    apiFetch(`/api/karyawan/${id}/probation/${type === 'confirmed' ? 'confirm' : 'fail'}`, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ effective_date: $('#decisionDate').val(), note: note })
    }).then(r => {
        if (!r.success) throw new Error(r.message || 'Gagal menyimpan keputusan');
        bootstrap.Modal.getInstance(document.getElementById('decisionModal')).hide();
        loadData(currentPage);
    }).catch(err => {
        alert(err.message);
    }).finally(() => {
        btn.prop('disabled', false).text('Simpan');
    });
}

function exportData() {
    const params = new URLSearchParams({
        window:        $('#filterKategori').val(),
        search:        $('#searchInput').val().trim(),
        department_id: $('#filterDept').val()
    });
    window.location.href = '{{ route("admin.karyawan.probation.export") }}?' + params.toString();
}

document.getElementById('searchInput').addEventListener('keydown', e => {
    if (e.key === 'Enter') loadData(1);
});

loadDepartments();
loadData(1);

</script>
@endpush
