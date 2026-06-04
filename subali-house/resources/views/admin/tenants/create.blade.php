@extends('layouts.admin')

@section('title', 'Tambah Penghuni')

@section('content')
@php
    $rooms = \App\Models\Room::all()->sortBy(function ($room) {
        preg_match('/\d+/', $room->room_number, $match);
        return isset($match[0]) ? (int) $match[0] : 999;
    });

    $isRoomOccupied = function ($room) {
        return \App\Models\Booking::where('room_id', $room->id)
            ->whereIn('payment_status', ['paid', 'success', 'settlement'])
            ->whereDate('start_date', '<=', now())
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', now());
            })
            ->exists();
    };
@endphp

<style>
    .page-head,
    .form-card {
        background: #fff;
        border: 1px solid #dbe7f3;
        border-radius: 15px;
        box-shadow: 0 8px 22px rgba(13,59,102,.05);
    }

    .page-head {
        padding: 16px;
        margin-bottom: 16px;
    }

    .page-title {
        font-size: 18px;
        font-weight: 850;
        color: #0d3b66;
        margin: 0 0 4px;
    }

    .page-desc {
        font-size: 12px;
        color: #6b7280;
        margin: 0;
    }

    .form-card {
        padding: 18px;
    }

    .form-label {
        font-size: 12px;
        font-weight: 800;
        color: #1f2937;
        margin-bottom: 6px;
    }

    .form-control,
    .form-select {
        border: 1.5px solid #b9d2e8;
        border-radius: 10px;
        padding: 10px 12px;
        font-size: 12px;
        background: #fff;
        height: 42px;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: #0d3b66;
        box-shadow: 0 0 0 .14rem rgba(13,59,102,.12);
    }

    .form-select option:disabled {
        color: #9ca3af;
        background: #f3f4f6;
    }

    .btn-main {
        background: #0d3b66;
        border: 1px solid #0d3b66;
        color: #fff;
        border-radius: 10px;
        padding: 8px 14px;
        font-size: 12px;
        font-weight: 800;
    }

    .btn-main:hover {
        background: #092c4c;
        color: #fff;
    }

    .btn-back {
        background: #fff;
        border: 1px solid #dbe7f3;
        color: #0d3b66;
        border-radius: 10px;
        padding: 8px 14px;
        font-size: 12px;
        font-weight: 800;
        text-decoration: none;
    }

    .btn-back:hover {
        background: #f4f8fc;
        color: #0d3b66;
    }
</style>

<div class="page-head">
    <h2 class="page-title"><i class="bi bi-person-plus"></i> Tambah Penghuni</h2>
    <p class="page-desc">Isi data penghuni baru dengan lengkap.</p>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle"></i> {{ $errors->first() }}
    </div>
@endif

<div class="form-card">
    <form action="{{ route('admin.tenants.store') }}" method="POST">
        @csrf
        <input type="hidden" name="status" value="active">

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="Masukkan nama lengkap penghuni" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="Contoh: nama@email.com" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Nomor Telepon</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="Contoh: 081234567890" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Alamat</label>
                <input type="text" name="address" class="form-control" value="{{ old('address') }}" placeholder="Masukkan alamat lengkap penghuni">
            </div>

            <div class="col-md-6">
                <label class="form-label">Kamar</label>
                <select name="room_id" class="form-select" required>
                    <option value="" disabled selected>Pilih kamar</option>

                    @foreach($rooms as $room)
                        @php
                            $occupied = $isRoomOccupied($room);
                        @endphp

                        <option 
                            value="{{ $room->id }}"
                            {{ $occupied ? 'disabled' : '' }}
                            {{ old('room_id') == $room->id && !$occupied ? 'selected' : '' }}
                        >
                            {{ $room->room_number }} - {{ $occupied ? 'Ditempati' : 'Tersedia' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Nomor Kartu</label>
                <input type="text" name="rfid_code" class="form-control" value="{{ old('rfid_code') }}" placeholder="Masukkan nomor kartu akses">
            </div>
        </div>

        <div class="d-flex gap-2 justify-content-end mt-4">
            <a href="{{ route('admin.tenants.index') }}" class="btn-back">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>

            <button type="submit" class="btn-main">
                <i class="bi bi-check-circle"></i> Simpan Penghuni
            </button>
        </div>
    </form>
</div>
@endsection