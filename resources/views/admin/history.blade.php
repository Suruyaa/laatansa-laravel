@extends('base')

@section('title', 'Log Status Sistem')
@section('header_title', 'Administrator • Log Riwayat Status Pesanan')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-color);">Audit Log Status Sistem</h4>
        <p class="text-muted small mb-0">Catatan lengkap seluruh pergerakan status pesanan di seluruh lini percetakan</p>
    </div>
    <div>
        <a href="{{ route('main.dashboard') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
        </a>
    </div>
</div>

<div class="card card-custom">
    <div class="table-responsive">
        <table class="table table-custom align-middle mb-0">
            <thead>
                <tr>
                    <th>Waktu Kejadian</th>
                    <th>No. Antrean</th>
                    <th>Pelanggan & Produk</th>
                    <th>Perubahan Status</th>
                    <th>Oleh Pengguna</th>
                    <th>Catatan Sistem / Operator</th>
                </tr>
            </thead>
            <tbody>
                @if(count($history_logs))
                    @foreach($history_logs as $log)
                    <tr>
                        <td>
                            <div class="small fw-semibold">{{ $log->created_at->format('d/m/Y') }}</div>
                            <small class="text-muted">{{ $log->created_at->format('H:i:s') }} WIB</small>
                        </td>
                        <td>
                            @if($log->order)
                                <a href="{{ route('orders.detail', ['orderId' => $log->order->id]) }}" class="fw-bold text-decoration-none" style="color: var(--primary-color);">
                                    {{ $log->order->queue_number }}
                                </a>
                                <div class="small text-muted">{{ $log->order->order_code }}</div>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if($log->order)
                                <div class="fw-semibold">{{ $log->order->customer_name }}</div>
                                <span class="badge bg-light text-dark border" style="font-size: 0.72rem;">{{ $log->order->product_type_label }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-1 small">
                                <span class="text-muted">{{ $log->old_status ?: 'Baru Dibuat' }}</span>
                                <i class="bi bi-arrow-right text-primary-brand"></i>
                                <span class="badge-status {{ $log->order ? $log->order->status_badge_class : 'badge-secondary' }}" style="padding: 0.2rem 0.5rem; font-size: 0.75rem;">
                                    {{ $log->new_status }}
                                </span>
                            </div>
                        </td>
                        <td>
                            <div class="small fw-bold">{{ $log->user ? $log->user->name : 'Sistem' }}</div>
                            <small class="text-muted">{{ $log->user ? $log->user->role_label : '-' }}</small>
                        </td>
                        <td>
                            <div class="small text-secondary" style="max-width: 320px;">
                                {{ $log->note ?: '-' }}
                            </div>
                        </td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-journal-x fs-1 d-block mb-2 text-secondary"></i>
                            Belum ada catatan riwayat perubahan status.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
@endsection
