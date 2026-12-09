@extends('layouts.app')

@section('title', 'Masa Percobaan - Terkunci')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-8 col-md-6 col-lg-4">
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="mb-3">
                        <i class='bx bx-lock-alt' style="font-size:3rem;color:#696cff"></i>
                    </div>
                    <h5 class="fw-bold mb-1">Masa Percobaan Terkunci</h5>
                    <p class="text-muted small mb-4">Masukkan PIN untuk membuka data masa percobaan</p>

                    <form method="POST" action="{{ route('admin.karyawan.probation.unlock') }}">
                        @csrf
                        <div class="mb-3 text-start">
                            <label class="form-label small mb-1" for="pin">PIN</label>
                            <input type="password" class="form-control text-center @if(session('errors')?->has('pin')) is-invalid @endif"
                                   id="pin" name="pin" inputmode="numeric" autocomplete="off"
                                   placeholder="••••••" autofocus required>
                            @if(session('errors')?->has('pin'))
                                <div class="invalid-feedback d-block">{{ session('errors')->first('pin') }}</div>
                            @endif
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class='bx bx-unlock me-1'></i> Buka
                        </button>
                        <a href="{{ route('admin.karyawan.index') }}" class="btn btn-outline-secondary w-100 btn-sm">
                            Kembali ke Data Karyawan
                        </a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
