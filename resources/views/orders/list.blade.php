@extends('base')

@section('title', 'Daftar Pesanan Produksi')
@section('header_title', 'Manajemen Pesanan Pelanggan')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-color);">Daftar Seluruh Pesanan</h4>
        <p class="text-muted small mb-0">Kelola dan pantau seluruh transaksi cetak percetakan</p>
    </div>
</div>

<!-- Filter & Search Card -->
<div class="card card-custom mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('orders.index') }}" class="row g-2 align-items-center no-disable">
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Cari nama, antrean, atau kode..." value="{{ $search_query ?? '' }}">
                </div>
            </div>

            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">-- Semua Status --</option>
                    @foreach($all_statuses ?? [] as $st)
                        <option value="{{ $st }}" {{ ($status_filter ?? '') == $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <select name="product_type" class="form-select form-select-sm">
                    <option value="">-- Semua Jenis Produk --</option>
                    @foreach($product_choices ?? [] as $val => $label)
                        <option value="{{ $val }}" {{ ($product_filter ?? '') == $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-brand w-100">Filter</button>
                @if(($search_query ?? '') || ($status_filter ?? '') || ($product_filter ?? ''))
                    <a href="{{ route('orders.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Tabel Pesanan -->
<div class="card card-custom">
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
                <tr>
                    <th>No. Antrean</th>
                    <th>Pelanggan</th>
                    <th>Produk & Qty</th>
                    <th>Spesifikasi</th>
                    <th>Status</th>
                    <th>Waktu Dibuat</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @if(isset($orders) && count($orders))
                    @foreach($orders as $order)
                    <tr>
                        <td>
                            <div class="fw-bold" style="color: var(--primary-color);">{{ $order->queue_number }}</div>
                            <small class="text-muted">{{ $order->order_code }}</small>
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
                                <small class="text-muted fst-italic"><i class="bi bi-info-circle me-1"></i>{{ $order->notes }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge-status {{ $order->status_badge_class }}">
                                <i class="bi bi-circle-fill" style="font-size: 0.5rem;"></i>
                                {{ $order->status }}
                            </span>
                        </td>
                        <td>
                            <div class="small fw-semibold">{{ $order->created_at->format('d/m/Y') }}</div>
                            <small class="text-muted">{{ $order->created_at->format('H:i') }} WIB</small>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('orders.detail', ['orderId' => $order->id]) }}" class="btn btn-outline-secondary" title="Detail Pesanan">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('orders.qr', ['orderId' => $order->id]) }}" class="btn btn-outline-primary" title="QR Code & WhatsApp">
                                    <i class="bi bi-qr-code"></i>
                                </a>
                                @if($order->is_editable)
                                    <a href="{{ route('orders.edit', ['orderId' => $order->id]) }}" class="btn btn-outline-warning text-dark" title="Edit Spesifikasi">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @else
                                    <button class="btn btn-outline-secondary" disabled title="Spesifikasi terkunci (sudah masuk produksi)">
                                        <i class="bi bi-lock-fill"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                            <div class="fw-semibold">Belum ada data pesanan yang sesuai filter.</div>
                            <small>Silakan buat pesanan baru atau sesuaikan kata kunci pencarian.</small>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
@endsection
