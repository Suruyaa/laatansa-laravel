@extends('base')

@section('title', 'Antrean Operator '.$product_title)
@section('header_title', 'Antrean Produksi • '.$product_title)

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h4 class="fw-bold mb-0" style="color: var(--primary-color);">Antrean Operator: {{ $product_title }}</h4>
            <span class="badge bg-light text-dark border px-3 py-1">Divisi Cetak</span>
        </div>
        <p class="text-muted small mb-0">Perbarui status produksi pesanan saat mulai dan setelah selesai dicetak.</p>
    </div>
    <div>
        <span class="badge rounded-pill px-3 py-2" style="background-color: var(--primary-subtle); color: var(--primary-color); font-weight: 700;">
            <i class="bi bi-stack me-1"></i> {{ $active_orders->count() }} Pekerjaan Aktif
        </span>
    </div>
</div>

<!-- Antrean Pekerjaan Aktif -->
<div class="card card-custom mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0" style="color: var(--secondary-color);">
            <i class="bi bi-gear-wide-connected me-2 text-primary-brand"></i>Pekerjaan yang Harus Dikerjakan
        </h6>
        <span class="small text-muted">Diurutkan berdasarkan antrean masuk</span>
    </div>

    <div class="table-responsive">
        <table class="table table-custom align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Antrean</th>
                    <th>Pelanggan</th>
                    <th>Jumlah</th>
                    <th>Spesifikasi & Ukuran</th>
                    <th>Status Saat Ini</th>
                    <th class="text-center" style="min-width: 220px;">Tindakan Operator</th>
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
                            <span class="badge bg-light text-dark border fw-bold fs-6">{{ $order->quantity }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark" style="max-width: 300px; white-space: pre-line;">
                                {{ $order->specifications }}
                            </div>
                            @if($order->notes)
                                <div class="small text-muted mt-1"><i class="bi bi-info-circle me-1"></i>{{ $order->notes }}</div>
                            @endif

                            <!-- Peringatan Catatan QC jika status Perlu Perbaikan -->
                            @if($order->status == 'Perlu Perbaikan')
                                <div class="alert alert-danger p-2 mt-2 mb-0 small">
                                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                                    <strong>Catatan QC (Perbaikan):</strong>
                                    @if($order->qcInspections->count())
                                        {{ ($order->qcInspections->first()->notes ?? null) ?: 'Periksa kembali hasil cetak sebelum kirim ulang.' }}
                                    @else
                                        Periksa kembali hasil cetak sesuai standar.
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
                                <form method="POST" action="{{ route('operators.start_production', ['orderId' => $order->id]) }}" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                                    <button type="submit" class="btn btn-sm btn-brand px-3">
                                        <i class="bi bi-play-circle-fill me-1"></i>Mulai Produksi
                                    </button>
                                </form>
                            @elseif($order->status == 'Sedang Diproduksi')
                                <form method="POST" action="{{ route('operators.finish_production', ['orderId' => $order->id]) }}" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                                    <button type="submit" class="btn btn-sm btn-success px-3">
                                        <i class="bi bi-check2-circle me-1"></i>Selesai & Kirim QC
                                    </button>
                                </form>
                            @endif

                            <a href="{{ route('orders.detail', ['orderId' => $order->id]) }}" class="btn btn-sm btn-outline-secondary ms-1" title="Lihat Detail">
                                <i class="bi bi-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-check-all fs-1 d-block mb-2 text-success"></i>
                            <div class="fw-semibold">Tidak ada antrean cetak yang menunggu!</div>
                            <small>Semua pekerjaan cetak divisi {{ $product_title }} saat ini telah diselesaikan.</small>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

<!-- Riwayat Pekerjaan yang Baru Saja Diserahkan ke QC / Selesai -->
@if($recent_done->count())
<div class="card card-custom">
    <div class="card-header bg-white">
        <h6 class="fw-bold mb-0 text-muted" style="font-size: 0.9rem;">
            <i class="bi bi-clock-history me-1"></i>Pekerjaan Terakhir yang Telah Diserahkan (10 Terakhir)
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table table-custom table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Antrean</th>
                    <th>Pelanggan</th>
                    <th>Spesifikasi</th>
                    <th>Status Terkini</th>
                    <th>Diperbarui</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recent_done as $done)
                <tr>
                    <td class="fw-bold">{{ $done->queue_number }}</td>
                    <td>{{ $done->customer_name }}</td>
                    <td class="text-truncate" style="max-width: 250px;">{{ $done->specifications }}</td>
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
