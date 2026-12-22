@extends('base')

@section('title', 'Lacak Pesanan - Laatansa Agung Digital Printing')

@section('public_content')
<!-- Halaman khusus pelacakan pesanan customer -->
<section class="tracking-hero">
    <div class="container py-3">
        <div class="row justify-content-center text-center">
            <div class="col-lg-7">
                <span class="badge px-3 py-2 rounded-pill mb-3 d-inline-flex align-items-center gap-2" style="background-color: var(--primary-subtle); color: var(--primary-color); font-weight: 700; border: 1px solid var(--primary-border);">
                    <img src="{{ asset('static/images/logo-laatansa.png') }}" alt="Logo Laatansa" style="height: 18px; width: auto; object-fit: contain;">
                    <span>Laatansa Agung Digital Printing</span>
                </span>
                <h1 class="h3 fw-bold mb-2">Lacak Pesanan Anda</h1>
                <p class="text-muted-custom mb-4 mx-auto" style="max-width: 520px;">
                    Buka tautan tracking yang dikirim melalui WhatsApp atau pindai QR Code pada nota pesanan Anda.
                </p>
                <div class="card card-custom p-3 p-md-4 mx-auto shadow-sm" style="max-width: 560px;">
                    <div class="d-flex align-items-center justify-content-center gap-2 text-muted">
                        <i class="bi bi-qr-code-scan fs-4 text-primary-brand"></i>
                        <span>Nomor antrean tidak digunakan untuk mencari pesanan publik.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Informasi Tahapan Produksi -->
<section class="py-4">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="h5 fw-bold mb-1">Tahapan Produksi Pesanan</h2>
            <p class="text-muted-custom small mb-0">Setiap pesanan melewati tahapan berikut hingga selesai</p>
        </div>

        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <div class="card card-custom h-100 text-center p-3">
                    <div class="stat-icon stat-icon-primary mx-auto mb-3" style="width: 56px; height: 56px; font-size: 1.5rem;">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <h6 class="fw-bold mb-1">1. Registrasi Pesanan</h6>
                    <p class="text-muted-custom small mb-0">Pesanan dicatat dan nomor antrean serta QR Code diterbitkan.</p>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card card-custom h-100 text-center p-3">
                    <div class="stat-icon stat-icon-info mx-auto mb-3" style="width: 56px; height: 56px; font-size: 1.5rem;">
                        <i class="bi bi-gear-wide-connected"></i>
                    </div>
                    <h6 class="fw-bold mb-1">2. Antrean Operator</h6>
                    <p class="text-muted-custom small mb-0">Operator mencetak sesuai spesifikasi pesanan.</p>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card card-custom h-100 text-center p-3">
                    <div class="stat-icon stat-icon-warning mx-auto mb-3" style="width: 56px; height: 56px; font-size: 1.5rem;">
                        <i class="bi bi-patch-check"></i>
                    </div>
                    <h6 class="fw-bold mb-1">3. Quality Control</h6>
                    <p class="text-muted-custom small mb-0">Pemeriksaan mutu sebelum pesanan dinyatakan selesai.</p>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="card card-custom h-100 text-center p-3">
                    <div class="stat-icon stat-icon-success mx-auto mb-3" style="width: 56px; height: 56px; font-size: 1.5rem;">
                        <i class="bi bi-bag-check-fill"></i>
                    </div>
                    <h6 class="fw-bold mb-1">4. Selesai & Ambil</h6>
                    <p class="text-muted-custom small mb-0">Pesanan siap diserahkan kepada customer.</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
