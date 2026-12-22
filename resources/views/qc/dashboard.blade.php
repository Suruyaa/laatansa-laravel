@extends('base')

@section('title', 'Dashboard Quality Control (QC)')
@section('header_title', 'Quality Control • Pemeriksaan Mutu Cetak')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h4 class="fw-bold mb-0" style="color: var(--primary-color);">Antrean Quality Control (QC)</h4>
            <span class="badge bg-light text-dark border px-3 py-1">Pemeriksaan Fisik</span>
        </div>
        <p class="text-muted small mb-0">Periksa seluruh hasil cetak dari semua lini produksi sebelum dinyatakan selesai.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('qc.history') }}" class="btn btn-outline-secondary">
            <i class="bi bi-clock-history me-1"></i>Riwayat Pemeriksaan QC
        </a>
    </div>
</div>

<!-- Alert Informasi Standar QC -->
<div class="alert alert-light card-custom border mb-4" style="background-color: var(--primary-subtle); border-color: var(--primary-border) !important;">
    <div class="d-flex align-items-center gap-3">
        <i class="bi bi-shield-check fs-2 text-primary-brand"></i>
        <div>
            <h6 class="fw-bold mb-1" style="color: var(--primary-color);">Standar Pemeriksaan Mutu Laatansa</h6>
            <div class="small text-muted">
                Periksa: Ketajaman resolusi warna, akurasi dimensi ukuran, kerapian finishing (mata ayam/lipat/cutting), serta kebersihan media cetak sebelum menyatakan <strong>Lolos QC</strong>.
            </div>
        </div>
    </div>
</div>

<!-- Tabel Antrean Menunggu QC -->
<div class="card card-custom">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0" style="color: var(--secondary-color);">
            <i class="bi bi-clipboard2-check-fill me-2 text-primary-brand"></i>Daftar Pesanan Menunggu Pemeriksaan
        </h6>
        <span class="badge bg-light text-dark border">{{ count($orders) }} Pesanan Menunggu</span>
    </div>

    <div class="table-responsive">
        <table class="table table-custom align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Antrean</th>
                    <th>Pelanggan</th>
                    <th>Divisi Produk</th>
                    <th>Spesifikasi & Qty</th>
                    <th>Status</th>
                    <th class="text-center" style="min-width: 240px;">Tindakan QC</th>
                </tr>
            </thead>
            <tbody>
                @if(count($orders))
                    @foreach($orders as $order)
                    <tr>
                        <td>
                            <div class="fw-bold fs-6" style="color: var(--primary-color);">{{ $order->queue_number }}</div>
                            <small class="text-muted">{{ $order->order_code }}</small>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $order->customer_name }}</div>
                            <small class="text-muted">Masuk QC: {{ $order->updated_at->format('d/m H:i') }}</small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $order->product_type_label }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark" style="max-width: 280px; white-space: pre-line;">
                                {{ $order->specifications }}
                            </div>
                            <small class="text-muted">Jumlah: <strong>{{ $order->quantity }} unit</strong></small>
                        </td>
                        <td>
                            <div class="d-flex flex-column gap-1">
                                <span class="badge-status {{ $order->status_badge_class }}">
                                    <i class="bi bi-circle-fill" style="font-size: 0.5rem;"></i>
                                    {{ $order->status }}
                                </span>
                                @if($order->qcInspections->count())
                                    <span class="badge bg-primary-subtle text-primary border border-primary" style="font-size: 0.72rem;">
                                        <i class="bi bi-arrow-repeat me-1"></i>Pemeriksaan Ulang (Revisi Ke-{{ $order->qcInspections->count() + 1 }})
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="text-center">
                            <!-- Tombol Buka Modal Pemeriksaan -->
                            <button type="button" class="btn btn-sm btn-brand px-3" data-bs-toggle="modal" data-bs-target="#qcModal{{ $order->id }}">
                                <i class="bi bi-patch-check-fill me-1"></i>Periksa Fisik
                            </button>
                            <a href="{{ route('orders.detail', ['orderId' => $order->id]) }}" class="btn btn-sm btn-outline-secondary ms-1" title="Detail">
                                <i class="bi bi-eye"></i>
                            </a>

                            <!-- Modal Form Pemeriksaan QC -->
                            <div class="modal fade text-start" id="qcModal{{ $order->id }}" tabindex="-1" aria-labelledby="qcModalLabel{{ $order->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content card-custom border-0 shadow">
                                        <div class="modal-header border-bottom">
                                            <h5 class="modal-title fw-bold" id="qcModalLabel{{ $order->id }}" style="color: var(--primary-color);">
                                                <i class="bi bi-shield-check me-2"></i>Pemeriksaan QC #{{ $order->queue_number }}
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <form method="POST" action="{{ route('qc.submit_inspection', ['orderId' => $order->id]) }}" id="qcForm{{ $order->id }}">
                                            <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                                            
                                            <div class="modal-body p-4">
                                                <div class="p-3 rounded bg-light mb-3 border">
                                                    <div class="small text-muted">Pelanggan: <strong>{{ $order->customer_name }}</strong></div>
                                                    <div class="small text-muted">Produk: <strong>{{ $order->product_type_label }}</strong> ({{ $order->quantity }} unit)</div>
                                                    <div class="small text-muted mt-1">Spesifikasi: <em>{{ $order->specifications }}</em></div>
                                                </div>

                                                @if($order->qcInspections->count())
                                                <div class="alert alert-primary py-2 px-3 mb-3 small border border-primary">
                                                    <div class="fw-bold"><i class="bi bi-clock-history me-1"></i>Catatan Revisi Sebelumnya:</div>
                                                    <ul class="mb-0 ps-3 mt-1">
                                                        @foreach($order->qcInspections as $prev_qc)
                                                            <li>
                                                                <strong>{{ $prev_qc->result }}</strong> ({{ $prev_qc->inspected_at->format('d/m H:i') }}):
                                                                {{ $prev_qc->notes ?: '-' }}
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                                @endif

                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Keputusan Pemeriksaan Mutu <span class="text-danger">*</span></label>
                                                    
                                                    <div class="form-check p-3 rounded border mb-2" style="background-color: var(--status-selesai-bg);">
                                                        <input class="form-check-input" type="radio" name="result" id="resultPass{{ $order->id }}" value="Lolos QC" checked onchange="toggleQCNotesRequired({{ $order->id }}, false)">
                                                        <label class="form-check-label fw-bold text-success" for="resultPass{{ $order->id }}">
                                                            <i class="bi bi-check-circle-fill me-1"></i> Lolos QC (Siap Diambil / Selesai)
                                                        </label>
                                                        <div class="small text-muted ms-4">Hasil cetak presisi, rapi, dan sesuai dengan spesifikasi order.</div>
                                                    </div>

                                                    <div class="form-check p-3 rounded border" style="background-color: var(--status-perbaikan-bg);">
                                                        <input class="form-check-input" type="radio" name="result" id="resultRevise{{ $order->id }}" value="Perlu Perbaikan" onchange="toggleQCNotesRequired({{ $order->id }}, true)">
                                                        <label class="form-check-label fw-bold text-danger" for="resultRevise{{ $order->id }}">
                                                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Perlu Perbaikan (Kembalikan ke Operator)
                                                        </label>
                                                        <div class="small text-muted ms-4">Terdapat kecacatan, salah ukuran, salah potong, atau tinta bergaris.</div>
                                                    </div>
                                                </div>

                                                <div class="mb-3">
                                                    <label for="notes{{ $order->id }}" class="form-label fw-bold">
                                                        Catatan Hasil Pemeriksaan <span id="notesRequiredLabel{{ $order->id }}" class="text-danger d-none">*</span>
                                                    </label>
                                                    <textarea class="form-control" id="notes{{ $order->id }}" name="notes" rows="3" placeholder="Tuliskan catatan detail jika perlu perbaikan (misal: warna agak pudar, potong kurang rapi)..."></textarea>
                                                    <div class="form-text">Catatan ini akan langsung terlihat oleh operator cetak.</div>
                                                </div>
                                            </div>

                                            <div class="modal-footer border-top">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-brand">
                                                    <i class="bi bi-send-check-fill me-1"></i>Simpan Keputusan QC
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-patch-check fs-1 d-block mb-2 text-success"></i>
                            <div class="fw-semibold">Semua pesanan telah diperiksa QC!</div>
                            <small>Tidak ada antrean cetak yang menunggu pemeriksaan mutu saat ini.</small>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('extra_js')
<script>
function toggleQCNotesRequired(orderId, isRequired) {
    const textarea = document.getElementById('notes' + orderId);
    const label = document.getElementById('notesRequiredLabel' + orderId);
    if (textarea) {
        textarea.required = isRequired;
        if (isRequired) {
            label.classList.remove('d-none');
            textarea.placeholder = "Wajib diisi: Jelaskan bagian mana yang harus diperbaiki oleh operator...";
            textarea.focus();
        } else {
            label.classList.add('d-none');
            textarea.placeholder = "Catatan opsional jika lolos QC...";
        }
    }
}
</script>
@endsection
