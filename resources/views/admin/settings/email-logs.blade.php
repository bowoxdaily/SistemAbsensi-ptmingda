@extends('layouts.app')

@section('title', 'Log Email Brevo')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="fw-bold py-3 mb-4">
        <span class="text-muted fw-light">Pengaturan /</span> Log Email Brevo
    </h4>

    @if(isset($storageReady) && !$storageReady)
        <div class="alert alert-warning">Kolom <strong>brevo_api_key</strong> belum tersedia. Jalankan <code>php artisan migrate</code>.</div>
    @endif

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Konfigurasi Brevo API</h5>
            <a href="/admin/settings/email-smtp" class="btn btn-sm btn-outline-secondary"><i class="bx bx-cog me-1"></i>Pengaturan SMTP</a>
        </div>
        <div class="card-body">
            <div class="alert alert-info">Masukkan API key Brevo (bukan password SMTP). Buat API key di <a href="https://app.brevo.com/settings/keys/api" target="_blank" rel="noopener">Brevo → SMTP & API → API Keys</a>.</div>
            <form id="brevo-config-form">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Brevo API Key</label>
                    <div class="input-group">
                        <input type="password" class="form-control" name="brevo_api_key" required placeholder="{{ $hasApiKey ? '•••••••••• (tersimpan; isi hanya untuk mengganti)' : 'xkeysib-...' }}">
                        <button class="btn btn-outline-secondary btn-toggle-pw" type="button"><i class="bx bx-show"></i></button>
                    </div>
                    <div class="form-text">Status: {{ $hasApiKey ? 'API key tersimpan' : 'Belum dikonfigurasi' }}. Key tersimpan terenkripsi di server.</div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Simpan API Key</button>
                <button type="button" class="btn btn-outline-info btn-sm" id="btn-test-brevo"><i class="bx bx-check-circle me-1"></i>Test Koneksi</button>
            </form>
        </div>
    </div>

    {{-- ── Filter Events ────────────────────────────────────────────────── --}}
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Filter Log</h5>
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label">Tipe Event</label>
                    <select class="form-select" id="filter-event">
                        <option value="">Semua</option>
                        <option value="sent">Sent</option>
                        <option value="delivered">Delivered</option>
                        <option value="hardbounce">Hard bounce</option>
                        <option value="softbounce">Soft bounce</option>
                        <option value="blocked">Blocked</option>
                        <option value="invalid">Invalid</option>
                        <option value="spam">Spam</option>
                        <option value="opened">Opened</option>
                        <option value="click">Click</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">Dari Tanggal</label>
                    <input type="date" class="form-control" id="filter-begin">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" class="form-control" id="filter-end">
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label">Per Halaman</label>
                    <select class="form-select" id="filter-limit">
                        <option value="15">15</option>
                        <option value="25" selected>25</option>
                        <option value="45">45</option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Recipient</label>
                    <input type="email" class="form-control" id="filter-recipient" placeholder="email@domain.com">
                </div>
                <div class="col-12 col-md-4">
                    <button type="button" class="btn btn-primary w-100" id="btn-fetch-logs">
                        <i class="bx bx-refresh me-1"></i>Muat Log
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Tabel Log ───────────────────────────────────────────────────── --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Riwayat Email</h5>
            <span class="badge bg-secondary" id="total-badge">-</span>
        </div>

        <div id="log-alert-container"></div>

        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0" id="log-table">
                <thead class="table-light">
                    <tr>
                        <th style="width:140px">Waktu</th>
                        <th style="width:110px">Event</th>
                        <th style="width:80px">Provider</th>
                        <th>Recipient</th>
                        <th>Subject</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody id="log-tbody">
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Klik <strong>Muat Log</strong> untuk mengambil data dari Brevo.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="card-footer" id="paginationContainer" style="display:none;">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small" id="paginationInfo"></div>
                <div id="paginationLinks"></div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('[name="_token"]')?.value;
    const alertBox = document.getElementById('log-alert-container');
    const tbody = document.getElementById('log-tbody');
    const fetchButton = document.getElementById('btn-fetch-logs');
    let page = 0;
    let lastCount = 0;
    const esc = value => value ? String(value).replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch])) : '-';

    document.querySelector('.btn-toggle-pw')?.addEventListener('click', function () {
        const input = this.previousElementSibling;
        input.type = input.type === 'password' ? 'text' : 'password';
    });
    document.getElementById('brevo-config-form')?.addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.currentTarget;
        try {
            const response = await fetch('/api/settings/brevo-logs/config', {method:'POST', headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'}, body:new FormData(form)});
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Gagal menyimpan API key');
            form.querySelector('[name="brevo_api_key"]').value = '';
            Swal.fire('Berhasil', data.message, 'success');
        } catch (error) { Swal.fire('Gagal', error.message, 'error'); }
    });
    document.getElementById('btn-test-brevo')?.addEventListener('click', async function () {
        this.disabled = true;
        try {
            const response = await fetch('/api/settings/brevo-logs/test', {method:'POST', headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'}});
            const data = await response.json();
            Swal.fire(data.success ? 'Berhasil' : 'Gagal', data.message, data.success ? 'success' : 'error');
        } catch (error) { Swal.fire('Gagal', error.message, 'error'); }
        finally { this.disabled = false; }
    });

    async function loadLogs(offset = 0) {
        fetchButton.disabled = true;
        alertBox.innerHTML = '';
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4">Mengambil data dari Brevo...</td></tr>';
        const params = new URLSearchParams({limit:document.getElementById('filter-limit').value, offset:String(offset)});
        for (const [id, key] of [['filter-event','event'],['filter-begin','begin'],['filter-end','end'],['filter-recipient','recipient']]) {
            const value = document.getElementById(id).value.trim();
            if (value) params.set(key, value);
        }
        try {
            const response = await fetch(`/api/settings/brevo-logs/events?${params}`, {headers:{Accept:'application/json'}});
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Gagal mengambil log');
            const items = data.data || [];
            lastCount = items.length;
            page = Math.floor(offset / Number(params.get('limit'))) + 1;
            document.getElementById('total-badge').textContent = lastCount;
            tbody.innerHTML = items.length ? items.map(item => `<tr><td class="text-nowrap">${esc(item.datetime)}</td><td><span class="badge bg-secondary">${esc(item.event)}</span></td><td><span class="badge bg-label-info">Brevo</span></td><td>${esc(item.recipient)}</td><td>${esc(item.subject)}</td><td>${esc(item.reason || item.description)}</td></tr>`).join('') : '<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada log untuk filter yang dipilih.</td></tr>';
            const limit = Number(params.get('limit'));
            document.getElementById('paginationInfo').textContent = `Halaman ${page}`;
            document.getElementById('paginationContainer').style.display = (offset > 0 || lastCount === limit) ? '' : 'none';
            document.getElementById('paginationLinks').innerHTML = `<button class="btn btn-sm btn-outline-secondary me-1" ${offset <= 0 ? 'disabled' : ''} id="page-prev">Sebelumnya</button><button class="btn btn-sm btn-outline-secondary" ${lastCount < limit ? 'disabled' : ''} id="page-next">Berikutnya</button>`;
            document.getElementById('page-prev')?.addEventListener('click', () => loadLogs(Math.max(0, offset - limit)));
            document.getElementById('page-next')?.addEventListener('click', () => loadLogs(offset + limit));
        } catch (error) {
            alertBox.innerHTML = `<div class="alert alert-danger m-3">${esc(error.message)}</div>`;
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Gagal memuat data.</td></tr>';
            document.getElementById('paginationContainer').style.display = 'none';
        } finally { fetchButton.disabled = false; }
    }
    fetchButton.addEventListener('click', () => loadLogs());
    ['filter-event','filter-begin','filter-end','filter-limit','filter-recipient'].forEach(id => document.getElementById(id).addEventListener('change', () => { page = 0; }));
})();
</script>
@endpush
@endsection
