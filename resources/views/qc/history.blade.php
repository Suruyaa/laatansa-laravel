@extends('base')

@section('title', 'Riwayat Pemeriksaan QC')
@section('header_title', 'Quality Control • Riwayat Pemeriksaan')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-color);">Riwayat Pemeriksaan Mutu (QC)</h4>
        <p class="text-muted small mb-0">Catatan historis seluruh pemeriksaan hasil cetak di Laatansa Agung</p>
    </div>
    <div>
        <a href="{{ route('qc.dashboard') }}" class="btn btn-brand">
            <i class="bi bi-shield-check me-1"></i>Kembali ke Antrean QC
        </a>
    </div>
</div>

<div class="card card-custom">
    <div class="table-responsive">
        <table class="table table-custom align-middle mb-0">
            <thead>
                <tr>
                    <th>Waktu Periksa</th>
                    <th>No. Antrean</th>
                    <th>Pelanggan</th>
                    <th>Produk</th>
                    <th>Hasil QC</th>
                    <th>Pemeriksa</th>
                    <th>Catatan QC</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @if(count($inspections))
                    @foreach($inspections as $item)
                    <tr>
                        <td>
                            <div class="fw-semibold small">{{ $item->inspected_at->format('d/m/Y') }}</div>
                            <small class="text-muted">{{ $item->inspected_at->format('H:i') }} WIB</small>
                        </td>
                        <td>
                            <div class="fw-bold" style="color: var(--primary-color);">{{ $item->order ? $item->order->queue_number : '-' }}</div>
                            <small class="text-muted">{{ $item->order ? $item->order->order_code : '-' }}</small>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $item->order ? $item->order->customer_name : '-' }}</div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $item->order ? $item->order->product_type_label : '-' }}</span>
                        </td>
                        <td>
                            @if($item->result == 'Lolos QC')
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                    <i class="bi bi-check-circle-fill me-1"></i>Lolos QC
                                </span>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>Perlu Perbaikan
                                </span>
                            @endif
                        </td>
                        <td>
                            <div class="small fw-semibold">{{ $item->inspector ? $item->inspector->name : '-' }}</div>
                        </td>
                        <td>
                            <div class="small text-secondary" style="max-width: 280px;">
                                {{ $item->notes ?: '-' }}
                            </div>
                        </td>
                        <td class="text-center">
                            @if($item->order)
                            <a href="{{ route('orders.detail', ['orderId' => $item->order->id]) }}" class="btn btn-sm btn-outline-secondary" title="Detail Pesanan">
                                <i class="bi bi-eye"></i>
                            </a>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-journal-x fs-1 d-block mb-2 text-secondary"></i>
                            Belum ada catatan riwayat pemeriksaan QC.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
@endsection
