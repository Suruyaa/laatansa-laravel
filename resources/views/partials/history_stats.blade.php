{{-- Ringkasan statistik pesanan pada periode terpilih (mengikuti hak akses role) --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <small class="text-muted fw-bold d-block">Total Pesanan</small>
                <div class="fs-4 fw-extrabold text-dark">{{ $stats['total'] }}</div>
            </div>
            <div class="stat-icon stat-icon-primary">
                <i class="bi bi-receipt"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <small class="text-muted fw-bold d-block">Menunggu Produksi</small>
                <div class="fs-4 fw-extrabold text-status-menunggu">{{ $stats['menunggu_produksi'] }}</div>
            </div>
            <div class="stat-icon stat-icon-warning">
                <i class="bi bi-hourglass-split"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <small class="text-muted fw-bold d-block">Sedang Diproduksi</small>
                <div class="fs-4 fw-extrabold text-info">{{ $stats['sedang_diproduksi'] }}</div>
            </div>
            <div class="stat-icon stat-icon-info">
                <i class="bi bi-gear-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <small class="text-muted fw-bold d-block">Menunggu QC</small>
                <div class="fs-4 fw-extrabold text-primary">{{ $stats['menunggu_qc'] }}</div>
            </div>
            <div class="stat-icon stat-icon-info" style="background-color: var(--status-menungguqc-bg); color: var(--status-menungguqc-text);">
                <i class="bi bi-shield-check"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <small class="text-muted fw-bold d-block">Perlu Revisi</small>
                <div class="fs-4 fw-extrabold text-danger">{{ $stats['perlu_perbaikan'] }}</div>
            </div>
            <div class="stat-icon stat-icon-danger">
                <i class="bi bi-exclamation-octagon"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <small class="text-muted fw-bold d-block">Selesai</small>
                <div class="fs-4 fw-extrabold text-success">{{ $stats['selesai'] }}</div>
            </div>
            <div class="stat-icon stat-icon-success">
                <i class="bi bi-check-circle-fill"></i>
            </div>
        </div>
    </div>
</div>
