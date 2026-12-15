@extends('layouts.app')

@section('title', 'Akses Fitur')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0">
                <span class="text-muted fw-light">Sistem /</span> Akses Fitur
            </h4>
        </div>

        <div class="alert alert-info mb-4" role="alert">
            <i class='bx bx-info-circle me-2'></i>
            Centang fitur yang boleh dibuka oleh akun tersebut. Perubahan berlaku langsung setelah disimpan.
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Daftar Akun</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            @foreach ($features as $label)
                                <th class="text-center">{{ $label }}</th>
                            @endforeach
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr data-user-id="{{ $user->id }}">
                                <td>{{ $user->name }}</td>
                                <td class="text-muted">{{ $user->email }}</td>
                                <td><span class="badge bg-label-secondary">{{ ucfirst($user->role) }}</span></td>
                                @foreach ($features as $key => $label)
                                    <td class="text-center">
                                        <input class="form-check-input feature-check" type="checkbox" value="{{ $key }}"
                                            @checked($user->hasFeature($key))>
                                    </td>
                                @endforeach
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-primary btn-save-feature"
                                        data-url="{{ url('/api/admin/feature-access/' . $user->id) }}">
                                        <i class='bx bx-save'></i> Simpan
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($features) + 4 }}" class="text-center text-muted py-4">
                                    Tidak ada akun yang dapat dikelola.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    $('.btn-save-feature').on('click', function() {
        const btn = this;
        const row = $(btn).closest('tr');
        const features = row.find('input.feature-check:checked').map(function() {
            return this.value;
        }).get();
        btn.disabled = true;

        $.ajax({
            url: btn.dataset.url,
            method: 'PUT',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: JSON.stringify({ features: features }),
            contentType: 'application/json',
            success: function(response) {
                Swal.fire('Berhasil', response.message, 'success');
                btn.disabled = false;
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menyimpan akses fitur', 'error');
                btn.disabled = false;
            }
        });
    });
    </script>
    @endpush
@endsection
