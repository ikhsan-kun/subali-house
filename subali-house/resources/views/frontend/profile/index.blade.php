@extends('layouts.frontend')

@section('title', 'Profil - Subali House')

@section('content')
@php
    $photoSrc = null;

    if (!empty($tenant->photo)) {
        $clean = ltrim(str_replace(['storage/', 'public/'], '', $tenant->photo), '/');
        $paths = [
            public_path($tenant->photo),
            public_path($clean),
            public_path('uploads/profile/' . basename($clean)),
            public_path('profile_photos/' . basename($clean)),
            storage_path('app/public/' . $clean),
        ];

        foreach (array_unique($paths) as $path) {
            if (file_exists($path) && is_file($path)) {
                $mime = mime_content_type($path);
                if (in_array($mime, ['image/jpeg', 'image/png'])) {
                    $photoSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
                    break;
                }
            }
        }
    }
@endphp

<style>
    :root{--nav:#0d3b66;--accent:#155f9e;--line:#dbe7f3;--soft:#f4f8fc;--dark:#1f2937}
    .profile-title{color:var(--nav);font-weight:850;margin:0}
    .profile-top{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid var(--line);border-radius:24px;padding:18px;box-shadow:0 16px 45px rgba(13,59,102,.08);margin-bottom:26px}
    .profile-card{border:1px solid var(--line);border-radius:24px;box-shadow:0 18px 50px rgba(13,59,102,.08);overflow:hidden}
    .profile-photo{width:150px;height:150px;object-fit:cover;border:4px solid var(--line)}
    .profile-placeholder{width:150px;height:150px;background:linear-gradient(135deg,var(--nav),var(--accent));color:#fff;font-size:5rem;border:4px solid var(--line)}
    .card-header{background:var(--soft);border-bottom:1px solid var(--line)}
    .card-header h5{color:var(--nav);font-weight:800}
    .form-label{color:var(--dark);font-weight:700}
    .form-control{border:1px solid rgba(13,59,102,.35);border-radius:14px;padding:12px 14px}
    .form-control:focus{border-color:var(--nav);box-shadow:0 0 0 .2rem rgba(13,59,102,.14)}
    .btn-main{background:var(--nav);border-color:var(--nav);color:#fff;border-radius:999px;font-weight:800;padding:10px 22px}
    .btn-main:hover{background:#092c4c;border-color:#092c4c;color:#fff}
</style>

<div class="container py-4">
    <div class="profile-top">
        <h2 class="profile-title"><i class="bi bi-person"></i> Profil Saya</h2>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="bi bi-info-circle"></i> {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle"></i> {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        {{-- LEFT COLUMN: Photo & status --}}
        <div class="col-lg-4">
            <div class="card profile-card mb-4">
                <div class="card-body text-center">
                    @if($photoSrc)
                        <img src="{{ $photoSrc }}" class="rounded-circle profile-photo mb-3" alt="Foto Profil">
                    @else
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center profile-placeholder mb-3">
                            <i class="bi bi-person"></i>
                        </div>
                    @endif

                    <h4 class="fw-bold">{{ $tenant->name }}</h4>
                    <p class="text-muted mb-1">{{ $tenant->email }}</p>

                    <span class="badge rounded-pill px-3 py-2 mb-3
                        {{ $tenant->status === 'active' ? 'bg-success' : ($tenant->status === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                        {{ ucfirst($tenant->status) }}
                    </span>

                    <hr>

                    {{-- Face status --}}
                    @if(!empty($tenant->face_encoding))
                        <div class="alert alert-success py-2 small mb-2">
                            <i class="bi bi-person-check-fill"></i> Wajah sudah terdaftar
                        </div>
                        <a href="{{ route('face.register') }}" class="btn btn-sm btn-outline-secondary rounded-pill mb-2 w-100">
                            <i class="bi bi-arrow-repeat"></i> Daftarkan Ulang Wajah
                        </a>
                    @else
                        <div class="alert alert-warning py-2 small mb-2">
                            <i class="bi bi-person-x"></i> Wajah belum terdaftar
                        </div>
                        <a href="{{ route('face.register') }}" class="btn btn-outline-primary rounded-pill mb-2 w-100">
                            <i class="bi bi-person-bounding-box"></i> Daftarkan Wajah
                        </a>
                    @endif

                    {{-- RFID status --}}
                    @if(!empty($tenant->rfid_code))
                        <div class="alert alert-success py-2 small mb-0">
                            <i class="bi bi-credit-card-fill"></i> RFID: <strong>{{ $tenant->rfid_code }}</strong>
                        </div>
                    @else
                        <div class="alert alert-secondary py-2 small mb-0">
                            <i class="bi bi-credit-card"></i> RFID belum terdaftar
                        </div>
                    @endif

                    {{-- Profile photo upload — only shown when NO face is registered
                         to avoid overwriting the face recognition reference photo --}}
                    @if(empty($tenant->face_encoding))
                    <hr>
                    <form action="{{ route('profile.photo') }}" method="POST" enctype="multipart/form-data" class="text-start">
                        @csrf
                        <label class="form-label">Ganti Foto Profil</label>
                        <input type="file" name="photo" class="form-control mb-3" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                        <button type="submit" class="btn btn-main w-100">
                            <i class="bi bi-camera"></i> Simpan Foto
                        </button>
                    </form>
                    @else
                    <hr>
                    <p class="small text-muted mb-0">
                        <i class="bi bi-info-circle"></i>
                        Foto profil diambil dari pendaftaran wajah.
                        Untuk mengganti, daftarkan ulang wajah Anda.
                    </p>
                    @endif
                </div>
            </div>
        </div>

        {{-- RIGHT COLUMN: Edit profile & change password --}}
        <div class="col-lg-8">
            <div class="card profile-card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-pencil"></i> Edit Profil</h5>
                </div>

                <div class="card-body">
                    <form action="{{ route('profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" name="name" class="form-control" value="{{ old('name', $tenant->name) }}" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="{{ $tenant->email }}" readonly>
                                <small class="text-muted">Email tidak dapat diubah</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nomor Telepon</label>
                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $tenant->phone) }}" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Alamat</label>
                                <textarea name="address" class="form-control" rows="2">{{ old('address', $tenant->address) }}</textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-main">
                            <i class="bi bi-check-lg"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>

            {{-- Change Password --}}
            <div class="card profile-card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-key"></i> Ubah Password</h5>
                </div>

                <div class="card-body">
                    <form action="{{ route('profile.password') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label">Password Lama</label>
                            <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password Baru</label>
                            <input type="password" name="password" class="form-control" minlength="8" required autocomplete="new-password">
                            <small class="text-muted">Minimal 8 karakter</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" class="form-control" minlength="8" required autocomplete="new-password">
                        </div>

                        <button type="submit" class="btn btn-main">
                            <i class="bi bi-key-fill"></i> Ubah Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection