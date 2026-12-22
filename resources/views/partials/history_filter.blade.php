{{-- Komponen filter periode Riwayat Pesanan (dipakai bersama seluruh role) --}}
<div class="card card-custom mb-4">
    <div class="card-body p-3">
        <!-- Tombol pilihan periode + navigasi periode -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
            <div class="btn-group" role="group" aria-label="Filter Periode Riwayat">
                <a href="{{ \App\Support\Url::route($history_endpoint, ['period' => 'harian', 'date' => $date_param, 'order_code' => $order_code ?: null]) }}"
                   class="btn btn-sm {{ $period == 'harian' ? 'btn-brand' : 'btn-outline-secondary' }}">
                    <i class="bi bi-calendar-day me-1"></i>Harian
                </a>
                <a href="{{ \App\Support\Url::route($history_endpoint, ['period' => 'mingguan', 'date' => $date_param, 'order_code' => $order_code ?: null]) }}"
                   class="btn btn-sm {{ $period == 'mingguan' ? 'btn-brand' : 'btn-outline-secondary' }}">
                    <i class="bi bi-calendar-week me-1"></i>Mingguan
                </a>
                <a href="{{ \App\Support\Url::route($history_endpoint, ['period' => 'bulanan', 'date' => $month_value, 'order_code' => $order_code ?: null]) }}"
                   class="btn btn-sm {{ $period == 'bulanan' ? 'btn-brand' : 'btn-outline-secondary' }}">
                    <i class="bi bi-calendar-month me-1"></i>Bulanan
                </a>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ \App\Support\Url::route($history_endpoint, ['period' => $period, 'date' => $prev_date, 'order_code' => $order_code ?: null]) }}"
                   class="btn btn-sm btn-outline-secondary" title="Periode Sebelumnya">
                    <i class="bi bi-chevron-left"></i>
                </a>
                <span class="fw-semibold small text-dark px-2" style="min-width: 200px; text-align: center;">
                    <i class="bi bi-calendar3 me-1 text-primary-brand"></i>{{ $period_label }}
                </span>
                <a href="{{ \App\Support\Url::route($history_endpoint, ['period' => $period, 'date' => $next_date, 'order_code' => $order_code ?: null]) }}"
                   class="btn btn-sm btn-outline-secondary" title="Periode Berikutnya">
                    <i class="bi bi-chevron-right"></i>
                </a>
            </div>
        </div>

        <!-- Form pilih tanggal/bulan + pencarian kode pesanan -->
        <form method="GET" action="{{ route($history_endpoint) }}" class="row g-2 align-items-end no-disable">
            <input type="hidden" name="period" value="{{ $period }}">
            <div class="col-md-4">
                @if($period == 'bulanan')
                    <label class="form-label small fw-bold mb-1">Pilih Bulan &amp; Tahun</label>
                    <input type="month" name="date" class="form-control" value="{{ $month_value }}">
                @else
                    <label class="form-label small fw-bold mb-1">
                        {{ $period == 'harian' ? 'Pilih Tanggal' : 'Pilih Tanggal (dalam minggu yang dipilih)' }}
                    </label>
                    <input type="date" name="date" class="form-control" value="{{ $date_value }}">
                @endif
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-bold mb-1">Cari Pesanan</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="order_code" class="form-control" placeholder="Cari nomor antrean, kode pesanan, atau nama pelanggan..." value="{{ $order_code }}">
                </div>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-brand w-100">
                    <i class="bi bi-search me-1"></i>Cari
                </button>
                <a href="{{ route($history_endpoint) }}" class="btn btn-outline-secondary" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>
