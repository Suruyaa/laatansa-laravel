@extends('base')

@section('title', 'Tambah Pesanan Baru')
@section('header_title', 'Pendaftaran Pesanan Produksi')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9 col-xl-8">
        <div class="card card-custom">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fs-5 fw-bold" style="color: var(--primary-color);">
                    <i class="bi bi-file-earmark-plus-fill me-2"></i>Formulir Pesanan Baru
                </span>
                <a href="{{ route('orders.history') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Kembali
                </a>
            </div>

            <div class="card-body p-4">
                <form method="POST" action="{{ route('orders.create') }}">
                    <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">

                    <!-- Informasi Pelanggan -->
                    <div class="mb-4">
                        <h6 class="fw-bold pb-2 border-bottom" style="color: var(--secondary-color);">
                            <i class="bi bi-person-lines-fill me-2 text-primary-brand"></i>Data Pelanggan
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="customer_name" class="form-label fw-semibold">Nama Pelanggan / Instansi <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="customer_name" name="customer_name" placeholder="Contoh: PT. Sumber Makmur atau Bpk. Hendra" required>
                            </div>
                            <div class="col-md-5">
                                <label for="customer_phone" class="form-label fw-semibold">Nomor WhatsApp Pelanggan</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-whatsapp text-success"></i></span>
                                    <input type="text" class="form-control" id="customer_phone" name="customer_phone" placeholder="0812xxxxxxxx">
                                </div>
                                <div class="form-text">Digunakan untuk mengirim tautan QR Code tracking.</div>
                            </div>
                        </div>
                    </div>

                    <!-- Spesifikasi Pesanan -->
                    <div class="mb-4">
                        <h6 class="fw-bold pb-2 border-bottom" style="color: var(--secondary-color);">
                            <i class="bi bi-printer-fill me-2 text-primary-brand"></i>Spesifikasi Produk Cetak
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="product_type" class="form-label fw-semibold">Divisi / Jenis Produk <span class="text-danger">*</span></label>
                                <select class="form-select" id="product_type" name="product_type" required>
                                    <option value="" disabled selected>-- Pilih Jenis Produk --</option>
                                    @foreach($product_choices as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                    {{-- Nilai sentinel harus sama dengan Order.PRODUCT_CUSTOM_SENTINEL --}}
                                    <option value="__custom__">Custom</option>
                                </select>
                                <div class="form-text">Pesanan divisi bawaan otomatis masuk ke antrean operator terkait, sedangkan produk Custom ditangani oleh Karyawan Custom.</div>
                            </div>

                            <div class="col-12 d-none" id="manualProductWrapper">
                                <label for="custom_product_type" class="form-label fw-semibold">Nama Produk Custom <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="custom_product_type" name="custom_product_type"
                                       placeholder="Contoh: Akrilik, Neon Box, Huruf Timbul, Undangan, Brosur, Kartu Nama">
                                <div class="form-text">Tuliskan nama produk Custom secara bebas. Pesanan akan otomatis masuk ke dashboard Karyawan Custom.</div>
                            </div>

                            <div class="col-md-6">
                                <label for="quantity" class="form-label fw-semibold">Jumlah (Qty) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="quantity" name="quantity" min="1" value="1" required>
                                    <span class="input-group-text bg-light">Pcs / Lembar / Meter</span>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="specifications" class="form-label fw-semibold">Rincian Spesifikasi Teknis <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="specifications" name="specifications" rows="3" placeholder="Contoh: Ukuran 3x1 meter, Bahan Flexi Korea 440gr, Mata ayam 4 sudut keliling, Lipat samping rapi." required></textarea>
                                <div class="form-text">Tuliskan ukuran panjang x lebar, jenis bahan, dan finishing secara rinci.</div>
                            </div>

                            <div class="col-12">
                                <label for="notes" class="form-label fw-semibold">Catatan Tambahan (Opsional)</label>
                                <input type="text" class="form-control" id="notes" name="notes" placeholder="Contoh: Deadline jam 16:00, file desain sudah fix siap cetak">
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-light border d-flex align-items-center gap-2 mb-4" style="background-color: var(--primary-subtle); border-color: var(--primary-border) !important;">
                        <i class="bi bi-info-circle-fill fs-5 text-primary-brand"></i>
                        <div class="small">
                            Sistem akan secara otomatis menerbitkan <strong>Nomor Antrean</strong> harian, <strong>Kode Pesanan</strong>, dan <strong>QR Code</strong> pelacakan unik begitu formulir ini disimpan.
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('orders.history') }}" class="btn btn-outline-secondary px-4">Batal</a>
                        <button type="submit" class="btn btn-brand px-4">
                            <i class="bi bi-check-circle-fill me-1"></i>Simpan & Buat QR Code
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('extra_js')
<script>
    (function () {
        // Nilai sentinel harus sama dengan Order.PRODUCT_CUSTOM_SENTINEL
        const MANUAL_VALUE = '__custom__';
        const productSelect = document.getElementById('product_type');
        const manualWrapper = document.getElementById('manualProductWrapper');
        const manualInput = document.getElementById('custom_product_type');

        function toggleManualProduct() {
            if (!productSelect || !manualWrapper) return;
            const isManual = productSelect.value === MANUAL_VALUE;
            manualWrapper.classList.toggle('d-none', !isManual);
            if (manualInput) {
                manualInput.required = isManual;
                if (!isManual) {
                    manualInput.value = '';
                }
            }
        }

        if (productSelect) {
            productSelect.addEventListener('change', toggleManualProduct);
            toggleManualProduct();
        }
    })();
</script>
@endsection
