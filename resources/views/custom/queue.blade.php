@extends('base')

@section('title', 'Antrean Produksi Custom')
@section('header_title', 'Antrean Produksi • Custom')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h4 class="fw-bold mb-0" style="color: var(--primary-color);">Antrean Produksi Custom</h4>
            <span class="badge bg-light text-dark border px-3 py-1">
                <i class="bi bi-eye-fill me-1 text-primary-brand"></i>Pemantauan Administrator
            </span>
        </div>
        <p class="text-muted small mb-0">Memantau seluruh pesanan Custom yang dikerjakan oleh Karyawan Custom.</p>
    </div>
    <div>
        <span class="badge rounded-pill px-3 py-2" style="background-color: var(--primary-subtle); color: var(--primary-color); font-weight: 700;">
            <i class="bi bi-stack me-1"></i> {{ $active_orders->count() }} Pekerjaan Aktif
        </span>
    </div>
</div>

<!-- Ringkasan Statistik Seluruh Pesanan Custom -->
@include('partials.history_stats')

<!-- Antrean Pekerjaan Custom Aktif -->
<div class="card card-custom mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0" style="color: var(--secondary-color);">
            <i class="bi bi-gear-wide-connected me-2 text-primary-brand"></i>Pekerjaan Custom yang Sedang Berjalan
        </h6>
        <span class="small text-muted">Diurutkan berdasarkan antrean masuk</span>
    </div>

    <div class="table-responsive">
        <table class="table table-custom align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Antrean &amp; Kode</th>
                    <th>Pelanggan</th>
                    <th>Produk Custom &amp; Qty</th>
                    <th>Spesifikasi</th>
                    <th>Status Saat Ini</th>
                    <th>Penanggung Jawab</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @if($active_orders->count())
                    @foreach($active_orders as $order)
                    <tr @if($order->status == 'Perlu Perbaikan') style="background-color: rgba(254, 226, 226, 0.4);" @endif>
                        <td>
                            <div class="fw-bold fs-6" style="color: var(--primary-color);">{{ $order->queue_number }}</div>
                            <small class="text-muted"><code>{{ $order->order_code }}</code></small>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $order->customer_name }}</div>
                            @if($order->customer_phone)
                                <small class="text-muted"><i class="bi bi-whatsapp text-success me-1"></i>{{ $order->customer_phone }}</small>
                            @else
                                <small class="text-muted">-</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $order->product_type_label }}</span>
                            <div class="small fw-semibold mt-1">{{ $order->quantity }} unit</div>
                        </td>
                        <td>
                            <div class="text-truncate" style="max-width: 260px;" title="{{ $order->specifications }}">
                                {{ $order->specifications }}
                            </div>
                            @if($order->notes)
                                <small class="text-muted fst-italic d-block text-truncate" style="max-width: 260px;"><i class="bi bi-info-circle me-1"></i>{{ $order->notes }}</small>
                            @endif
                            @if($order->status == 'Perlu Perbaikan')
                                <div class="alert alert-danger p-2 mt-2 mb-0 small">
                                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                                    <strong>Catatan QC (Perbaikan):</strong>
                                    @if($order->qcInspections->count())
                                        {{ ($order->qcInspections->first()->notes ?? null) ?: 'Periksa kembali hasil pengerjaan sebelum dikirim ulang.' }}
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
                        <td>
                            @php($handler = $order->production_handler)
                            @if($handler)
                                <div class="small fw-semibold">{{ $handler->name }}</div>
                                <small class="text-muted">{{ $handler->role_label }}</small>
                            @else
                                <span class="small text-muted">Belum dikerjakan</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <a href="{{ route('orders.detail', ['orderId' => $order->id, 'from' => 'queue']) }}" class="btn btn-sm btn-outline-secondary" title="Lihat Detail Pesanan">
                                <i class="bi bi-eye me-1"></i>Detail
                            </a>
                        </td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-check-all fs-1 d-block mb-2 text-success"></i>
                            <div class="fw-semibold">Tidak ada antrean Custom yang menunggu!</div>
                            <small>Semua pekerjaan Custom saat ini telah diselesaikan.</small>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

<!-- Pesanan Custom yang Baru Saja Selesai -->
@if($recent_done->count())
<div class="card card-custom">
    <div class="card-header bg-white">
        <h6 class="fw-bold mb-0 text-muted" style="font-size: 0.9rem;">
            <i class="bi bi-clock-history me-1"></i>Pesanan Custom Terakhir yang Selesai (10 Terakhir)
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table table-custom table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Antrean</th>
                    <th>Pelanggan</th>
                    <th>Produk Custom</th>
                    <th>Spesifikasi</th>
                    <th>Status</th>
                    <th>Penanggung Jawab</th>
                    <th>Diperbarui</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recent_done as $done)
                <tr>
                    <td class="fw-bold">{{ $done->queue_number }}</td>
                    <td>{{ $done->customer_name }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $done->product_type_label }}</span></td>
                    <td class="text-truncate" style="max-width: 220px;">{{ $done->specifications }}</td>
                    <td>
                        <span class="badge-status {{ $done->status_badge_class }}">{{ $done->status }}</span>
                    </td>
                    <td>
                        @php($handler = $done->production_handler)
                        {{ $handler ? $handler->name : '-' }}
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
