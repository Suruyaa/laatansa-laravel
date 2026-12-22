@extends('base')

@section('title', 'QR Code & WhatsApp Pesanan #'.$order->queue_number)
@section('header_title', 'QR Code & Notifikasi WhatsApp')

@section('content')
<div class="row g-4 justify-content-center">
    <!-- Kolom Kiri: Kartu QR Code, Unduh PNG, & Lembar Cetak -->
    <div class="col-lg-5 col-xl-4">
        <div class="card card-custom text-center p-4 h-100 shadow-sm d-flex flex-column">
            <div class="mb-3">
                <span class="badge px-3 py-2 rounded-pill d-inline-flex align-items-center gap-1" style="background-color: var(--primary-subtle); color: var(--primary-color); font-weight: 700;">
                    <img src="{{ asset('static/images/logo-laatansa.png') }}" alt="Logo Laatansa" style="height: 18px; width: auto; object-fit: contain;">
                    <span>Laatansa Agung Digital Printing</span>
                </span>
                <h4 class="fw-bold mt-2 mb-1" style="color: var(--primary-color);">Antrean #{{ $order->queue_number }}</h4>
                <div class="text-muted small">
                    <strong>{{ $order->customer_name }}</strong> &bull; {{ $order->product_type_label }}
                </div>
            </div>

            <!-- Box Tampilan Gambar QR Code -->
            <div class="qr-preview-box my-2 mx-auto p-2 bg-white rounded border shadow-sm" style="max-width: 250px;">
                <img src="{{ asset('static/qrcodes/'.$order->qr_filename) }}" 
                     alt="QR Code Tracking Antrean #{{ $order->queue_number }}" 
                     class="img-fluid" 
                     style="width: 220px; height: 220px;">
                <div class="small fw-semibold text-muted mt-2" style="font-size: 0.78rem;">
                    <i class="bi bi-file-earmark-image me-1"></i>QR-{{ $order->queue_number }}.png
                </div>
            </div>

            <!-- Tautan Pelacakan & Tombol Salin -->
            <div class="mt-3 mb-3 text-start">
                <label class="form-label small fw-bold text-muted mb-1">Tautan Tracking Pelanggan:</label>
                <div class="input-group input-group-sm">
                    <input type="text" class="form-control bg-light" value="{{ $tracking_url }}" readonly id="trackingUrlInput">
                    <button class="btn btn-outline-secondary btn-copy-url" type="button" data-url="{{ $tracking_url }}" title="Salin Tautan">
                        <i class="bi bi-clipboard me-1"></i>Salin
                    </button>
                </div>
            </div>

            <!-- Tombol Aksi Unduh & Cetak -->
            <div class="d-flex flex-column gap-2 mt-auto pt-2">
                <a href="{{ route('orders.download_qr', ['orderId' => $order->id]) }}" class="btn btn-brand py-2">
                    <i class="bi bi-download me-1"></i>Unduh Gambar QR (PNG)
                </a>
                <button onclick="window.print()" class="btn btn-outline-secondary py-2">
                    <i class="bi bi-printer me-1"></i>Cetak Lembar Antrean
                </button>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Panduan WhatsApp & Pratinjau Pesan -->
    <div class="col-lg-7 col-xl-6">
        <div class="card card-custom p-4 h-100 shadow-sm d-flex flex-column">
            <h5 class="fw-bold mb-3 d-flex align-items-center gap-2" style="color: var(--secondary-color);">
                <i class="bi bi-whatsapp text-success fs-4"></i>
                <span>Pengiriman Informasi ke WhatsApp Pelanggan</span>
            </h5>

            <!-- Informasi Kontak Pelanggan -->
            <div class="p-3 rounded bg-light border mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted d-block">Nomor WhatsApp Tujuan:</small>
                        <span class="fw-bold fs-6 text-dark">
                            @if($order->customer_phone)
                                <i class="bi bi-telephone-fill me-1 text-success"></i>{{ $order->customer_phone }}
                            @else
                                <span class="text-danger"><i class="bi bi-exclamation-circle me-1"></i>Nomor HP belum diisi</span>
                            @endif
                        </span>
                    </div>
                    <div>
                        <span class="badge bg-light text-secondary border">Tim Online</span>
                    </div>
                </div>
            </div>

            <!-- Alur Praktis Staf -->
            <div class="mb-3">
                <h6 class="fw-bold small text-muted text-uppercase mb-2">Alur Pengiriman Informasi:</h6>
                <ol class="small text-muted ps-3 mb-0" style="line-height: 1.6;">
                    <li>Klik tombol <strong>"Unduh Gambar QR (PNG)"</strong> di sebelah kiri untuk menyimpan file gambar.</li>
                    <li>Klik tombol hijau <strong>"Buka Chat WhatsApp Pelanggan"</strong> di bawah untuk membuka WhatsApp dengan pesan yang sudah terisi otomatis.</li>
                    <li>Lampirkan (*attach*) berkas QR Code PNG yang telah diunduh ke dalam ruang obrolan WhatsApp pelanggan.</li>
                    <li>Periksa kembali isi pesan, lalu tekan <strong>Kirim</strong> secara manual di WhatsApp.</li>
                </ol>
            </div>

            <!-- Tombol Aksi Utama WhatsApp -->
            <div class="mb-4">
                @if($whatsapp_link)
                    <a href="{{ $whatsapp_link }}" target="_blank" class="btn btn-success py-2 px-3 fw-bold w-100 shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-whatsapp fs-5"></i>
                        <span>Buka Chat WhatsApp Pelanggan</span>
                    </a>
                @else
                    <div class="alert alert-warning border-0 py-2 small mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-exclamation-triangle-fill fs-5 text-warning flex-shrink-0"></i>
                        <div>
                            Nomor WhatsApp pelanggan tidak diisi saat pesanan didaftarkan. Anda dapat mengedit pesanan untuk melengkapi nomor WhatsApp.
                        </div>
                    </div>
                @endif
            </div>

            <!-- Pratinjau Teks Pesan WhatsApp -->
            <div class="mt-auto">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label small fw-bold text-muted mb-0">Pratinjau Pesan WhatsApp:</label>
                    <button class="btn btn-sm btn-outline-secondary btn-copy-text" type="button" data-target="#whatsappMessageRaw" data-text="{{ $whatsapp_message }}">
                        <i class="bi bi-clipboard me-1"></i>Salin Teks Pesan
                    </button>
                </div>
                <!-- WhatsApp Chat Bubble Mockup -->
                <div class="p-3 rounded border shadow-sm" id="whatsappMessageBubble" style="background-color: #E7FCE8; border-color: #C4E8C6 !important; font-size: 0.88rem; line-height: 1.5; white-space: pre-wrap; font-family: system-ui, -apple-system, sans-serif;">{{ $whatsapp_message }}</div>
                <!-- Raw textarea untuk memastikan penyalinan teks mempertahankan baris baru (\n) tanpa terpotong atau terformat ulang -->
                <textarea id="whatsappMessageRaw" class="d-none" readonly>{{ $whatsapp_message }}</textarea>
            </div>
        </div>
    </div>
</div>

<div class="row justify-content-center mt-4">
    <div class="col-lg-12 col-xl-10 d-flex justify-content-between">
        <a href="{{ route('orders.detail', ['orderId' => $order->id]) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Rincian Pesanan
        </a>
        <a href="{{ route('orders.history') }}" class="btn btn-sm btn-brand-outline">
            <i class="bi bi-clock-history me-1"></i>Riwayat Pesanan
        </a>
    </div>
</div>
@endsection
