@extends('base')

@section('title', 'Riwayat Pesanan - Laatansa Agung Digital Printing')
@section('header_title', 'Manajemen Pesanan • Riwayat Pesanan')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-0" style="color: var(--primary-color);">Riwayat Pesanan</h4>
        <p class="text-muted small mb-0">Periode terpilih: <strong class="text-dark">{{ $period_label }}</strong> (WIB)</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill px-3 py-2" style="background-color: var(--primary-subtle); color: var(--primary-color); font-weight: 700;">
            <i class="bi bi-archive me-1"></i> Total {{ $stats['total'] }} Pesanan
        </span>
    </div>
</div>

<!-- Ringkasan Statistik Periode -->
@include('partials.history_stats')

<!-- Filter Periode & Pencarian Kode Pesanan -->
@include('partials.history_filter')

<!-- Tabel Riwayat Pesanan -->
<div class="card card-custom mb-4">
    <div class="table-responsive">
        <table class="table table-custom align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Antrean & Kode</th>
                    <th>Pelanggan</th>
                    <th>Produk & Qty</th>
                    <th>Spesifikasi</th>
                    <th>Status Terakhir</th>
                    <th>Waktu Dibuat (WIB)</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @if(count($orders))
                    @foreach($orders as $order)
                    <tr>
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
                            <div class="text-truncate" style="max-width: 250px;" title="{{ $order->specifications }}">
                                {{ $order->specifications }}
                            </div>
                            @if($order->notes)
                                <small class="text-muted fst-italic d-block text-truncate" style="max-width: 250px;"><i class="bi bi-info-circle me-1"></i>{{ $order->notes }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge-status {{ $order->status_badge_class }}">
                                <i class="bi bi-circle-fill" style="font-size: 0.5rem;"></i>
                                {{ $order->status }}
                            </span>
                        </td>
                        <td>
                            @if($order->created_at_wib)
                                <div class="small fw-semibold">{{ $order->created_at_wib->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $order->created_at_wib->format('H:i') }} WIB</small>
                            @else
                                <div class="small fw-semibold">{{ $order->created_at->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $order->created_at->format('H:i') }}</small>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('orders.detail', ['orderId' => $order->id, 'from' => 'history']) }}" class="btn btn-outline-secondary" title="Lihat Rincian Pesanan">
                                    <i class="bi bi-eye me-1"></i>Detail
                                </a>
                                <a href="{{ route('orders.qr', ['orderId' => $order->id]) }}" class="btn btn-outline-primary" title="QR Code & WhatsApp Pelanggan">
                                    <i class="bi bi-qr-code"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <i class="bi bi-search text-muted" style="font-size: 2.5rem;"></i>
                            <h6 class="fw-bold text-secondary mt-3">Pesanan Tidak Ditemukan</h6>
                            <p class="text-muted small mb-0">
                                @if($order_code)
                                    Pesanan dengan kode <code>{{ $order_code }}</code> tidak ditemukan pada periode {{ $period_label }}.
                                @else
                                    Belum ada pesanan pada periode {{ $period_label }}.
                                @endif
                            </p>
                            <div class="mt-3">
                                <a href="{{ route('orders.history') }}" class="btn btn-sm btn-brand-outline">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Tampilkan Pesanan Hari Ini
                                </a>
                            </div>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    <!-- Pagination Footer -->
    @if($pagination->lastPage() > 1)
    <div class="card-footer bg-white d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 py-3">
        <small class="text-muted">
            Menampilkan {{ count($orders) }} dari <strong>{{ $pagination->total() }}</strong> pesanan
            (Halaman {{ $pagination->currentPage() }} dari {{ $pagination->lastPage() }})
        </small>
        <nav aria-label="Navigasi Halaman Riwayat">
            <ul class="pagination pagination-sm mb-0">
                <!-- Tombol Sebelumnya -->
                <li class="page-item {{ $pagination->currentPage() <= 1 ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ \App\Support\Url::route('orders.history', ['page' => $pagination->currentPage() > 1 ? $pagination->currentPage() - 1 : null, 'period' => $period, 'date' => $date_param, 'order_code' => $order_code ?: null]) }}" aria-label="Sebelumnya">
                        &laquo;
                    </a>
                </li>

                <!-- Nomor Halaman -->
                @foreach(\App\Support\Paginator::pages($pagination) as $p)
                    @if($p)
                        <li class="page-item {{ $p == $pagination->currentPage() ? 'active' : '' }}">
                            <a class="page-link" href="{{ \App\Support\Url::route('orders.history', ['page' => $p, 'period' => $period, 'date' => $date_param, 'order_code' => $order_code ?: null]) }}">{{ $p }}</a>
                        </li>
                    @else
                        <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                    @endif
                @endforeach

                <!-- Tombol Berikutnya -->
                <li class="page-item {{ !$pagination->hasMorePages() ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ \App\Support\Url::route('orders.history', ['page' => $pagination->hasMorePages() ? $pagination->currentPage() + 1 : null, 'period' => $period, 'date' => $date_param, 'order_code' => $order_code ?: null]) }}" aria-label="Berikutnya">
                        &raquo;
                    </a>
                </li>
            </ul>
        </nav>
    </div>
    @endif
</div>
@endsection
