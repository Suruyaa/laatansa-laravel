@extends('base')

@section('title', 'Dashboard')
@section('header_title', 'Dashboard')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <p class="text-muted small mb-0">Statistik harian pesanan tanggal <strong class="text-dark">{{ $today_date_str }}</strong> (WIB)</p>
    </div>
    @if(auth()->user()->role == 'admin')
    <div class="d-flex gap-2">
        <a href="{{ route('admin.users') }}" class="btn btn-brand-outline">
            <i class="bi bi-people me-1"></i>Kelola Akun Pegawai
        </a>
        <a href="{{ route('orders.create') }}" class="btn btn-brand">
            <i class="bi bi-plus-lg me-1"></i>Pesanan Baru
        </a>
    </div>
    @endif
</div>

<!-- Stat Cards (Statistik Harian Hari Ini) -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div>
                <small class="text-muted fw-bold d-block">Total Hari Ini</small>
                <div class="fs-4 fw-extrabold text-dark">{{ $total_orders }}</div>
            </div>
            <div class="stat-icon stat-icon-primary">
                <i class="bi bi-receipt"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div>
                <small class="text-muted fw-bold d-block">Menunggu</small>
                <div class="fs-4 fw-extrabold text-status-menunggu">{{ $menunggu_produksi }}</div>
            </div>
            <div class="stat-icon stat-icon-warning">
                <i class="bi bi-hourglass-split"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div>
                <small class="text-muted fw-bold d-block">Diproduksi</small>
                <div class="fs-4 fw-extrabold text-info">{{ $sedang_diproduksi }}</div>
            </div>
            <div class="stat-icon stat-icon-info">
                <i class="bi bi-gear-fill"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div>
                <small class="text-muted fw-bold d-block">Menunggu QC</small>
                <div class="fs-4 fw-extrabold text-primary">{{ $menunggu_qc }}</div>
            </div>
            <div class="stat-icon stat-icon-info" style="background-color: var(--status-menungguqc-bg); color: var(--status-menungguqc-text);">
                <i class="bi bi-shield-check"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div>
                <small class="text-muted fw-bold d-block">Perlu Revisi</small>
                <div class="fs-4 fw-extrabold text-danger">{{ $perlu_perbaikan }}</div>
            </div>
            <div class="stat-icon stat-icon-danger">
                <i class="bi bi-exclamation-octagon"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div>
                <small class="text-muted fw-bold d-block">Selesai</small>
                <div class="fs-4 fw-extrabold text-success">{{ $selesai }}</div>
            </div>
            <div class="stat-icon stat-icon-success">
                <i class="bi bi-check-circle-fill"></i>
            </div>
        </div>
    </div>
</div>

@endsection
