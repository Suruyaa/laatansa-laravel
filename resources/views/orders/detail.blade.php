@extends('base')

@section('title', 'Detail Pesanan #'.$order->queue_number)
@section('header_title', 'Detail Pesanan Produksi')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h4 class="fw-bold mb-0" style="color: var(--primary-color);">Antrean #{{ $order->queue_number }}</h4>
            <span class="badge-status {{ $order->status_badge_class }}">
                <i class="bi bi-circle-fill" style="font-size: 0.5rem;"></i>
                {{ $order->status }}
            </span>
        </div>
        <p class="text-muted small mb-0">Kode Pesanan: <code>{{ $order->order_code }}</code></p>
    </div>
    <div class="d-flex gap-2">
        @if(in_array(auth()->user()->role, ['admin', 'online'], true))
            @if($order->is_editable)
                <a href="{{ route('orders.edit', ['orderId' => $order->id]) }}" class="btn btn-brand">
                    <i class="bi bi-pencil-square me-1"></i>Edit Spesifikasi
                </a>
            @else
                <button class="btn btn-outline-secondary" disabled title="Spesifikasi telah dikunci sejak produksi dimulai">
                    <i class="bi bi-lock-fill me-1"></i>Spesifikasi Terkunci
                </button>
            @endif
            <a href="{{ route('orders.qr', ['orderId' => $order->id]) }}" class="btn btn-brand">
                <i class="bi bi-qr-code me-1"></i>QR Code & WhatsApp
            </a>
        @endif
        @if(request()->query('from') == 'history')
            <a href="{{ route('orders.history') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Riwayat
            </a>
        @elseif(request()->query('from') == 'queue')
            <a href="{{ route('custom.queue') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Antrean Custom
            </a>
        @elseif(request()->query('from') == 'custom')
            <a href="{{ route('custom.history') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Riwayat
            </a>
        @elseif(auth()->user()->role == 'custom')
            <a href="{{ route('custom.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        @else
            <a href="{{ route('orders.history') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Riwayat
            </a>
        @endif
    </div>
</div>

<div class="row g-4">
    <!-- Kolom Kiri: Detail Pesanan & Spesifikasi -->
    <div class="col-lg-8">
        <!-- Informasi Utama -->
        <div class="card card-custom mb-4">
            <div class="card-header bg-white">
                <h6 class="fw-bold mb-0" style="color: var(--secondary-color);">
                    <i class="bi bi-info-circle-fill me-2 text-primary-brand"></i>Informasi & Spesifikasi Pesanan
                </h6>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Nama Pelanggan</small>
                        <span class="fw-bold fs-6">{{ $order->customer_name }}</span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Nomor WhatsApp</small>
                        @if($order->customer_phone)
                            <span class="fw-bold"><i class="bi bi-whatsapp text-success me-1"></i>{{ $order->customer_phone }}</span>
                            @if($whatsapp_link)
                                <a href="{{ $whatsapp_link }}" target="_blank" class="btn btn-sm btn-outline-success ms-2 py-0 px-2">
                                    <i class="bi bi-send me-1"></i>Kirim WA
                                </a>
                            @endif
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Divisi / Jenis Produk</small>
                        <span class="badge bg-light text-dark border fs-6 mt-1">{{ $order->product_type_label }}</span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Jumlah (Qty)</small>
                        <span class="fw-bold fs-6">{{ $order->quantity }} unit</span>
                    </div>
                </div>

                <div class="p-3 rounded mb-3" style="background-color: var(--bg-cream); border: 1px solid var(--border-color);">
                    <small class="text-muted d-block fw-bold mb-1">Rincian Spesifikasi Cetak:</small>
                    <div style="white-space: pre-line; font-size: 0.95rem;">{{ $order->specifications }}</div>
                </div>

                @if($order->notes)
                <div class="p-2 px-3 rounded bg-light border small text-muted">
                    <strong>Catatan Khusus:</strong> {{ $order->notes }}
                </div>
                @endif

                <hr class="my-3">

                <div class="row g-2 text-muted small">
                    <div class="col-sm-4">
                        <i class="bi bi-person me-1"></i>Didaftarkan oleh: <strong>{{ $order->creator ? $order->creator->name : 'Sistem' }}</strong>
                    </div>
                    <div class="col-sm-4">
                        <i class="bi bi-clock me-1"></i>Dibuat: {{ $order->created_at->format('d/m/Y H:i') }}
                    </div>
                    <div class="col-sm-4">
                        <i class="bi bi-gear me-1"></i>Mulai Produksi: 
                        <strong>{{ $order->production_started_at ? $order->production_started_at->format('d/m/Y H:i') : 'Belum Dimulai' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Riwayat Pemeriksaan QC -->
        <div class="card card-custom mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0" style="color: var(--secondary-color);">
                    <i class="bi bi-shield-check me-2 text-primary-brand"></i>Riwayat Pemeriksaan Quality Control (QC)
                </h6>
                <span class="badge bg-light text-dark border">{{ $order->qcInspections->count() }} Pemeriksaan</span>
            </div>
            <div class="card-body">
                @if($order->qcInspections->count())
                    <div class="list-group list-group-flush">
                        @foreach($order->qcInspections as $qc)
                        <div class="list-group-item px-0 py-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div>
                                    @if($qc->result == 'Lolos QC')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                            <i class="bi bi-check-circle-fill me-1"></i>Lolos QC
                                        </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Perlu Perbaikan
                                        </span>
                                    @endif
                                    <span class="ms-2 small text-muted">oleh <strong>{{ $qc->inspector->name }}</strong></span>
                                </div>
                                <small class="text-muted">{{ $qc->inspected_at->format('d/m/Y H:i') }} WIB</small>
                            </div>
                            @if($qc->notes)
                                <div class="small mt-2 p-2 rounded bg-light text-secondary">
                                    <strong>Catatan Pemeriksaan:</strong> {{ $qc->notes }}
                                </div>
                            @endif
                        </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-4 text-muted small">
                        <i class="bi bi-shield-slash fs-2 d-block mb-1 text-secondary"></i>
                        Belum ada pemeriksaan Quality Control untuk pesanan ini.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Timeline Riwayat Status & QR Code Mini -->
    <div class="col-lg-4">
        <!-- QR Code Card Mini -->
        <div class="card card-custom text-center p-3 mb-4">
            <h6 class="fw-bold mb-2" style="color: var(--secondary-color);">QR Code Pelacakan</h6>
            <div class="p-2 d-inline-block bg-white rounded border mx-auto mb-2">
                <img src="{{ asset('static/qrcodes/'.$order->qr_filename) }}" alt="QR Code" style="width: 150px; height: 150px;">
            </div>
            <div class="d-grid gap-2">
                <a href="{{ route('orders.download_qr', ['orderId' => $order->id]) }}" class="btn btn-sm btn-brand-outline">
                    <i class="bi bi-download me-1"></i>Unduh Gambar QR
                </a>
            </div>
        </div>

        <!-- Timeline Log Status -->
        <div class="card card-custom">
            <div class="card-header bg-white">
                <h6 class="fw-bold mb-0" style="color: var(--secondary-color);">
                    <i class="bi bi-clock-history me-2 text-primary-brand"></i>Riwayat Status Pesanan
                </h6>
            </div>
            <div class="card-body p-3">
                <div class="timeline mt-2">
                    @foreach($order->statusHistory as $hist)
                    <div class="timeline-item">
                        <div class="timeline-dot {{ $hist->new_status == 'Selesai' ? 'success' : ($hist->new_status == 'Perlu Perbaikan' ? 'danger' : '') }}"></div>
                        <div class="fw-bold small">{{ $hist->new_status }}</div>
                        <div class="text-muted" style="font-size: 0.78rem;">
                            {{ $hist->created_at->format('d/m/Y H:i') }}
                            @if($hist->user)
                                &bull; {{ $hist->user->name }}
                            @endif
                        </div>
                        @if($hist->note)
                            <div class="small text-secondary mt-1 p-1 px-2 rounded bg-light" style="font-size: 0.78rem;">
                                {{ $hist->note }}
                            </div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
