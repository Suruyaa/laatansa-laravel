@extends('base')

@section('title', 'Status Pesanan #'.$order->queue_number)

{{-- Header Khusus Halaman Tracking Pelanggan: Bersih Tanpa Hamburger Menu & Tanpa Navigasi Internal --}}
@section('public_header')
<header class="public-navbar py-3 border-bottom shadow-sm bg-white sticky-top">
    <div class="container text-center">
        <div class="d-inline-flex align-items-center gap-2">
            <img src="{{ asset('static/images/logo-laatansa.png') }}" alt="Logo Laatansa Agung Digital Printing" class="brand-logo">
            <div class="text-start">
                <span class="fw-bold fs-6 d-block" style="color: var(--primary-color); line-height: 1.1;">Laatansa Monitoring</span>
                <small class="text-muted" style="font-size: 0.72rem;">Laatansa Agung Digital Printing</small>
            </div>
        </div>
    </div>
</header>
@endsection

@section('public_content')
<div class="container py-3 py-md-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-10 col-lg-8 col-xl-7">
            <!-- Header Brand Card -->
            <div class="card card-custom text-center p-3 p-md-4 mb-3 mb-md-4 border-0 shadow-sm" style="background: linear-gradient(135deg, #F3F7FD 0%, #EAF1FE 100%); border-top: 5px solid var(--primary-color) !important;">
                <div class="mb-2">
                    <img src="{{ asset('static/images/logo-laatansa.png') }}" alt="Logo Laatansa Agung Digital Printing" style="height: 52px; width: auto; object-fit: contain;">
                </div>
                <h5 class="fw-bold mb-0" style="color: var(--primary-color);">Laatansa Agung Digital Printing</h5>
                <small class="text-muted">Pelacakan Status Pesanan Produksi Real-Time</small>
                
                <hr class="my-3" style="border-color: var(--border-color);">

                <div class="d-flex justify-content-center align-items-center gap-2 flex-wrap">
                    <span class="text-muted small">Nomor Antrean Anda:</span>
                    <span class="fs-4 fw-extrabold" style="color: var(--primary-color); letter-spacing: 0.05em;">
                        {{ $order->queue_number }}
                    </span>
                </div>
                <div class="mt-2">
                    <small class="text-muted">Kode Pesanan: <span class="fw-semibold text-dark">{{ $order->order_code }}</span></small>
                </div>
            </div>

            <!-- Visual Progress Stepper -->
            <div class="card card-custom p-3 p-md-4 mb-3 mb-md-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0" style="color: var(--secondary-color);">
                        <i class="bi bi-diagram-3 me-2 text-primary-brand"></i>Progres Pekerjaan
                    </h6>
                    <span class="badge-status {{ $order->status_badge_class }}">
                        <i class="bi bi-circle-fill" style="font-size: 0.5rem;"></i>
                        {{ $order->status }}
                    </span>
                </div>

                <!-- Custom Step Progress -->
                @php($step = 1)
                @if($order->status == 'Sedang Diproduksi')
                    @php($step = 2)
                @elseif(in_array($order->status, ['Menunggu QC', 'Sedang Diperiksa QC', 'Perlu Perbaikan'], true))
                    @php($step = 3)
                @elseif($order->status == 'Selesai')
                    @php($step = 4)
                @endif

                <div class="position-relative mx-3 my-4">
                    <div class="progress" style="height: 4px;">
                        <div class="progress-bar" role="progressbar" style="width: {{ ($step - 1) * 33.33 }}%; background-color: var(--primary-color);" aria-valuenow="{{ $step }}" aria-valuemin="1" aria-valuemax="4"></div>
                    </div>
                    
                    <!-- Step 1 -->
                    <div class="position-absolute top-0 start-0 translate-middle btn btn-sm rounded-pill {{ $step >= 1 ? 'btn-brand' : 'btn-secondary' }}" style="width: 2rem; height:2rem; padding: 0.2rem; font-weight: 700;">
                        1
                    </div>
                    <!-- Step 2 -->
                    <div class="position-absolute top-0 translate-middle btn btn-sm rounded-pill {{ $step >= 2 ? 'btn-brand' : 'btn-secondary' }}" style="width: 2rem; height:2rem; padding: 0.2rem; left: 33.33%; font-weight: 700;">
                        2
                    </div>
                    <!-- Step 3 -->
                    <div class="position-absolute top-0 translate-middle btn btn-sm rounded-pill {{ $step >= 3 ? 'btn-brand' : 'btn-secondary' }}" style="width: 2rem; height:2rem; padding: 0.2rem; left: 66.66%; font-weight: 700;">
                        3
                    </div>
                    <!-- Step 4 -->
                    <div class="position-absolute top-0 start-100 translate-middle btn btn-sm rounded-pill {{ $step >= 4 ? 'btn-brand' : 'btn-secondary' }}" style="width: 2rem; height:2rem; padding: 0.2rem; font-weight: 700;">
                        4
                    </div>
                </div>

                <div class="d-flex justify-content-between text-center text-muted px-1 mt-2">
                    <div style="width: 25%; font-size: clamp(0.72rem, 2.5vw, 0.85rem); font-weight: 500;">Diterima</div>
                    <div style="width: 25%; font-size: clamp(0.72rem, 2.5vw, 0.85rem); font-weight: 500;">Produksi</div>
                    <div style="width: 25%; font-size: clamp(0.72rem, 2.5vw, 0.85rem); font-weight: 500;">Pemeriksaan QC</div>
                    <div style="width: 25%; font-size: clamp(0.72rem, 2.5vw, 0.85rem); font-weight: 500;">Selesai</div>
                </div>

                <!-- Banner Keterangan Status -->
                <div class="mt-4 p-3 rounded" style="background-color: var(--bg-cream); border: 1px solid var(--border-color);">
                    @if($order->status == 'Menunggu Produksi')
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-clock-history fs-4 text-status-menunggu"></i>
                            <div>
                                <strong class="d-block text-dark">Pesanan Anda Berada dalam Antrean Produksi</strong>
                                <small class="text-muted">Operator mesin akan segera memulai proses pencetakan sesuai urutan antrean.</small>
                            </div>
                        </div>
                    @elseif($order->status == 'Sedang Diproduksi')
                        <div class="d-flex align-items-center gap-2">
                            <div class="spinner-border spinner-border-sm text-primary-brand" role="status"></div>
                            <div>
                                <strong class="d-block text-dark">Pesanan Sedang Diproduksi</strong>
                                <small class="text-muted">Operator divisi {{ $order->product_type_label }} sedang aktif mencetak pesanan Anda.</small>
                            </div>
                        </div>
                    @elseif(in_array($order->status, ['Menunggu QC', 'Sedang Diperiksa QC'], true))
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-shield-check fs-4 text-primary-brand"></i>
                            <div>
                                <strong class="d-block text-dark">Sedang Dalam Pemeriksaan Mutu (QC)</strong>
                                <small class="text-muted">Cetak fisik telah selesai dan saat ini sedang diperiksa ketajaman warna serta dimensinya.</small>
                            </div>
                        </div>
                    @elseif($order->status == 'Perlu Perbaikan')
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-arrow-repeat fs-4 text-danger"></i>
                            <div>
                                <strong class="d-block text-danger">Penyempurnaan Kualitas Cetak</strong>
                                <small class="text-muted">Tim Quality Control meminta sedikit perbaikan finishing agar hasil pesanan Anda maksimal.</small>
                            </div>
                        </div>
                    @elseif($order->status == 'Selesai')
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill fs-3 text-success"></i>
                            <div>
                                <strong class="d-block text-success fs-6">Pesanan Anda Telah Selesai & Lolos QC!</strong>
                                <small class="text-muted">Hasil cetak sudah siap diambil di kasir/outlet Laatansa Agung Digital Printing.</small>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Notifikasi Pengambilan & Hasil QC Khusus Status Selesai -->
                @if($order->status == 'Selesai')
                <div class="alert alert-success border-0 shadow-sm mt-3 mb-0 p-3" style="background-color: #EBF7EE; border-left: 4px solid #28A745 !important;">
                    <div class="d-flex align-items-start gap-2 text-start">
                        <i class="bi bi-bag-check-fill fs-4 text-success flex-shrink-0 mt-1"></i>
                        <div>
                            <strong class="d-block text-success mb-1" style="font-size: 0.95rem;">Lolos Quality Control (QC) & Siap Diambil</strong>
                            <p class="mb-1 text-dark small">
                                Pesanan Anda telah selesai diproduksi dan dinyatakan <strong>Lolos QC</strong> dengan kualitas prima. Hasil cetak sudah siap diambil di outlet percetakan.
                            </p>
                            <small class="text-muted d-block">
                                <i class="bi bi-info-circle me-1"></i>Tunjukkan nomor antrean <strong>{{ $order->queue_number }}</strong> kepada petugas kasir saat pengambilan pesanan.
                            </small>
                        </div>
                    </div>
                </div>
                @elseif(in_array($order->status, ['Menunggu QC', 'Sedang Diperiksa QC'], true))
                <div class="alert alert-info border-0 shadow-sm mt-3 mb-0 p-3" style="background-color: #EBF4FC; border-left: 4px solid #1E70BF !important;">
                    <div class="d-flex align-items-start gap-2 text-start">
                        <i class="bi bi-shield-check fs-4 text-primary-brand flex-shrink-0 mt-1"></i>
                        <div>
                            <strong class="d-block text-primary-brand mb-1" style="font-size: 0.95rem;">Tahap Pemeriksaan Mutu (QC)</strong>
                            <p class="mb-0 text-muted small">
                                Cetak fisik telah selesai. Tim Quality Control kami sedang memeriksa ketajaman warna, dimensi, dan kerapian sebelum pesanan diserahkan.
                            </p>
                        </div>
                    </div>
                </div>
                @elseif($order->status == 'Perlu Perbaikan')
                <div class="alert alert-danger border-0 shadow-sm mt-3 mb-0 p-3" style="background-color: #FDECEC; border-left: 4px solid #B02323 !important;">
                    <div class="d-flex align-items-start gap-2 text-start">
                        <i class="bi bi-tools fs-4 text-danger flex-shrink-0 mt-1"></i>
                        <div>
                            <strong class="d-block text-dark mb-1" style="font-size: 0.95rem;">Penyempurnaan Hasil Cetak</strong>
                            <p class="mb-0 text-muted small">
                                Tim Quality Control meminta sedikit perbaikan finishing agar hasil pesanan Anda maksimal. Operator sedang memprosesnya.
                            </p>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <!-- Detail Pesanan untuk Pelanggan -->
            <div class="card card-custom p-3 p-md-4 mb-3 mb-md-4">
                <h6 class="fw-bold mb-3 border-bottom pb-2" style="color: var(--secondary-color);">
                    <i class="bi bi-receipt-cutoff me-2 text-primary-brand"></i>Rincian Pesanan
                </h6>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Nama Pelanggan</small>
                        <span class="fw-bold">{{ $order->customer_name }}</span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Divisi Produk</small>
                        <span class="fw-bold">{{ $order->product_type_label }}</span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Jumlah Pesanan</small>
                        <span class="fw-bold">{{ $order->quantity }} unit</span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Tanggal Masuk</small>
                        <span class="fw-bold">{{ $order->created_at->format('d/m/Y H:i') }} WIB</span>
                    </div>
                    <div class="col-12">
                        <small class="text-muted d-block">Spesifikasi Cetak</small>
                        <div class="p-2 rounded bg-light border small mt-1" style="white-space: pre-line;">{{ $order->specifications }}</div>
                    </div>
                </div>
            </div>

            <!-- Riwayat Progres Pesanan -->
            @if($order->statusHistory->count())
            <div class="card card-custom p-3 p-md-4 mb-3 mb-md-4">
                <h6 class="fw-bold mb-3 border-bottom pb-2" style="color: var(--secondary-color);">
                    <i class="bi bi-clock-history me-2 text-primary-brand"></i>Riwayat Progres Pesanan
                </h6>
                <ul class="list-unstyled mb-0">
                    @foreach($order->statusHistory->reverse() as $h)
                    <li class="d-flex gap-3 {{ !$loop->last ? 'pb-3 mb-3 border-bottom' : '' }}" style="border-color: var(--border-color) !important;">
                        <div class="flex-shrink-0">
                            <i class="bi bi-check-circle-fill text-primary-brand"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between flex-wrap gap-1">
                                <span class="fw-semibold text-dark">{{ $h->new_status }}</span>
                                <small class="text-muted">{{ $h->created_at_wib->format('d/m/Y H:i') }} WIB</small>
                            </div>
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            <!-- Tombol Segarkan Status -->
            <div class="text-center mt-3 mb-4">
                <button onclick="window.location.reload();" class="btn btn-brand px-4 py-2 shadow-sm">
                    <i class="bi bi-arrow-clockwise me-1"></i>Segarkan Status
                </button>
                @if($order->status != 'Selesai')
                <div class="small text-muted mt-2">
                    <i class="bi bi-broadcast me-1 text-primary-brand"></i>Halaman diperbarui secara otomatis setiap 30 detik
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('extra_js')
@if($order->status != 'Selesai')
<script>
    // Pembaruan status otomatis setiap 30 detik selama pesanan belum selesai
    setTimeout(function() {
        window.location.reload();
    }, 30000);
</script>
@endif
@endsection
