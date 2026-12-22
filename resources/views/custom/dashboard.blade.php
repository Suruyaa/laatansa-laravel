@extends('base')

@section('title', 'Dashboard Karyawan Custom')
@section('header_title', 'Dashboard')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-color);">Dashboard Karyawan Custom</h4>
        <p class="text-muted small mb-0">Statistik harian pesanan tanggal <strong class="text-dark">{{ $today_date_str }}</strong> (WIB)</p>
    </div>
    <div>
        <span class="badge rounded-pill bg-light text-dark border px-3 py-2">
            <i class="bi bi-person-badge me-1 text-primary-brand"></i>{{ auth()->user()->role_label }}
        </span>
    </div>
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

<!-- Antrean Pesanan Custom Aktif -->
<div class="card card-custom mb-4">
    <div class="card-header bg-white d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <h6 class="fw-bold mb-0" style="color: var(--secondary-color);">
            <i class="bi bi-gear-wide-connected me-2 text-primary-brand"></i>Antrean Pesanan Custom
        </h6>
        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill px-3 py-2" style="background-color: var(--primary-subtle); color: var(--primary-color); font-weight: 700;">
                <i class="bi bi-stack me-1"></i> {{ $active_orders->count() }} Pekerjaan Aktif
            </span>
            <a href="{{ route('custom.history') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-clock-history me-1"></i>Riwayat Pesanan
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-custom align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Antrean</th>
                    <th>Pelanggan</th>
                    <th>Produk Custom & Qty</th>
                    <th>Spesifikasi</th>
                    <th>Status Saat Ini</th>
                    <th class="text-center" style="min-width: 230px;">Tindakan Custom</th>
                </tr>
            </thead>
            <tbody>
                @if($active_orders->count())
                    @foreach($active_orders as $order)
                    <tr @if($order->status == 'Perlu Perbaikan') style="background-color: rgba(254, 226, 226, 0.4);" @endif>
                        <td>
                            <div class="fw-bold fs-6" style="color: var(--primary-color);">{{ $order->queue_number }}</div>
                            <small class="text-muted">{{ $order->order_code }}</small>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $order->customer_name }}</div>
                            <small class="text-muted">{{ $order->created_at->format('d/m H:i') }}</small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $order->product_type_label }}</span>
                            <div class="small fw-semibold mt-1">{{ $order->quantity }} unit</div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark" style="max-width: 300px; white-space: pre-line;">
                                {{ $order->specifications }}
                            </div>
                            @if($order->notes)
                                <div class="small text-muted mt-1"><i class="bi bi-info-circle me-1"></i>{{ $order->notes }}</div>
                            @endif

                            @if($order->status == 'Perlu Perbaikan')
                                <div class="alert alert-danger p-2 mt-2 mb-0 small">
                                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                                    <strong>Catatan Revisi:</strong>
                                    @if($order->qcInspections->count())
                                        {{ ($order->qcInspections->first()->notes ?? null) ?: 'Periksa kembali hasil pengerjaan.' }}
                                    @else
                                        Periksa kembali hasil pengerjaan sesuai standar.
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge-status {{ $order->status_badge_class }}">
                                <i class="bi bi-circle-fill" style="font-size: 0.5rem;"></i>
                                {{ $order->status }}
                            </span>
                        </td>
                        <td class="text-center">
                            @if(in_array($order->status, ['Menunggu Produksi', 'Perlu Perbaikan'], true))
                                <form method="POST" action="{{ route('custom.start_production', ['orderId' => $order->id]) }}" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                                    <button type="submit" class="btn btn-sm btn-brand px-3">
                                        <i class="bi bi-play-circle-fill me-1"></i>Mulai Pengerjaan
                                    </button>
                                </form>
                            @elseif($order->status == 'Sedang Diproduksi')
                                <form method="POST" action="{{ route('custom.finish_production', ['orderId' => $order->id]) }}">
                                    <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                                    <input type="text" name="work_note" class="form-control form-control-sm mb-1" placeholder="Catatan pengerjaan (opsional)">
                                    <button type="submit" class="btn btn-sm btn-success px-3">
                                        <i class="bi bi-check2-circle me-1"></i>Selesai & Kirim QC
                                    </button>
                                </form>
                            @elseif(in_array($order->status, ['Menunggu QC', 'Sedang Diperiksa QC'], true))
                                <form method="POST" action="{{ route('custom.complete_order', ['orderId' => $order->id]) }}">
                                    <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                                    <input type="text" name="work_note" class="form-control form-control-sm mb-1" placeholder="Catatan hasil (opsional)">
                                    <button type="submit" class="btn btn-sm btn-brand px-3">
                                        <i class="bi bi-flag-fill me-1"></i>Selesaikan Pesanan
                                    </button>
                                </form>
                            @endif

                            <a href="{{ route('orders.detail', ['orderId' => $order->id]) }}" class="btn btn-sm btn-outline-secondary mt-1" title="Lihat Detail">
                                <i class="bi bi-eye me-1"></i>Detail
                            </a>
                        </td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-check-all fs-1 d-block mb-2 text-success"></i>
                            <div class="fw-semibold">Tidak ada antrean pesanan Custom saat ini!</div>
                            <small>Semua pekerjaan pesanan Custom telah diselesaikan.</small>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

<!-- Riwayat Pesanan Custom yang Baru Selesai -->
@if($recent_done->count())
<div class="card card-custom">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0 text-muted" style="font-size: 0.9rem;">
            <i class="bi bi-clock-history me-1"></i>Pesanan Custom Selesai (10 Terakhir)
        </h6>
        <a href="{{ route('custom.history') }}" class="small text-decoration-none">Lihat semua riwayat</a>
    </div>
    <div class="table-responsive">
        <table class="table table-custom table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Antrean</th>
                    <th>Pelanggan</th>
                    <th>Produk Custom</th>
                    <th>Status Terkini</th>
                    <th>Diperbarui</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recent_done as $done)
                <tr>
                    <td class="fw-bold">{{ $done->queue_number }}</td>
                    <td>{{ $done->customer_name }}</td>
                    <td>{{ $done->product_type_label }}</td>
                    <td>
                        <span class="badge-status {{ $done->status_badge_class }}">
                            {{ $done->status }}
                        </span>
                    </td>
                    <td class="small text-muted">{{ $done->updated_at->format('d/m/Y H:i') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
