@extends('layouts.admin')

@section('title', 'Edit Kamar - Admin Subali House')
@section('page-title', 'Edit Kamar')
@section('breadcrumb', 'Kamar')

@section('content')
<div class="card">
    <div class="card-header">
        <h4 class="mb-0">Edit Kamar - {{ $room->room_number }}</h4>
    </div>
    <div class="card-body">
        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.rooms.update', $room) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nomor Kamar <span class="text-danger">*</span></label>
                    <input type="text" name="room_number" class="form-control" value="{{ $room->room_number }}" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Lantai <span class="text-danger">*</span></label>
                    <input type="number" name="floor" class="form-control" value="{{ $room->floor }}" min="1" max="20" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Harga per Bulan <span class="text-danger">*</span></label>
                    <input type="number" name="price" class="form-control" value="{{ $room->price }}" min="0" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="available" {{ $room->status == 'available' ? 'selected' : '' }}>Tersedia</option>
                        <option value="booked" {{ $room->status == 'booked' ? 'selected' : '' }}>Terbooking</option>
                        <option value="occupied" {{ $room->status == 'occupied' ? 'selected' : '' }}>Ditempati</option>
                        <option value="maintenance" {{ $room->status == 'maintenance' ? 'selected' : '' }}>Perbaikan</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Deskripsi</label>
                <textarea name="description" class="form-control" rows="3">{{ $room->description }}</textarea>
            </div>
            <div class="d-flex justify-content-between">
                <a href="{{ route('admin.rooms.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check"></i> Update
                </button>
            </div>
        </form>
    </div>
</div>
@endsection