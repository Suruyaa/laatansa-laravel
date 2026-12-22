@extends('base')

@section('title', 'Manajemen Akun Pegawai')
@section('header_title', 'Administrator • Manajemen Akun Pegawai')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-color);">Manajemen Akun Pegawai</h4>
        <p class="text-muted small mb-0">Kelola kredensial, hak akses, dan status keaktifan staf percetakan</p>
    </div>
    <div>
        <button type="button" class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-person-plus-fill me-1"></i>Tambah Akun Pegawai
        </button>
    </div>
</div>

<!-- Modal Tambah Akun Baru -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="addUserModalLabel" style="color: var(--primary-color);">
                    <i class="bi bi-person-plus-fill me-2"></i>Tambah Akun Pegawai Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('admin.users') }}">
                <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Nama Lengkap Pegawai <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" placeholder="Contoh: Budi Santoso" required>
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label fw-semibold">Username Login <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Contoh: budi_spanduk" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">Password Awal <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Minimal 6 karakter" required>
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label fw-semibold">Hak Akses (Role) <span class="text-danger">*</span></label>
                        <select class="form-select" id="role" name="role" required onchange="toggleProductTypeSelector(this.value)">
                            <option value="" disabled selected>-- Pilih Role Pegawai --</option>
                            <option value="online">Tim Online (Input Pesanan & QR)</option>
                            <option value="operator">Operator Produksi (Spesifik Cetak)</option>
                            <option value="qc">Operator Quality Control (QC)</option>
                            <option value="custom">Karyawan Custom</option>
                            <option value="admin">Administrator (Akses Penuh)</option>
                        </select>
                    </div>

                    <div class="mb-3 d-none" id="productTypeWrapper">
                        <label for="product_type" class="form-label fw-semibold">Divisi Produk Operator <span class="text-danger">*</span></label>
                        <select class="form-select" id="product_type" name="product_type">
                            <option value="" disabled selected>-- Pilih Divisi Cetak --</option>
                            <option value="spanduk">Spanduk / Banner</option>
                            <option value="stiker">Stiker Meteran</option>
                            <option value="a3">Cetak A3+</option>
                        </select>
                        <div class="form-text">Operator hanya akan dapat melihat antrean divisi ini.</div>
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-brand">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tabel Pegawai -->
<div class="card card-custom">
    <div class="table-responsive">
        <table class="table table-custom align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama Pegawai</th>
                    <th>Username</th>
                    <th>Role & Divisi</th>
                    <th>Status Akun</th>
                    <th>Terdaftar Sejak</th>
                    <th class="text-center" style="min-width: 180px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                <tr>
                    <td>
                        <div class="fw-bold">{{ $u->name }}</div>
                        @if($u->id == auth()->id())
                            <span class="badge bg-primary-subtle text-primary border" style="font-size: 0.7rem;">Akun Anda</span>
                        @endif
                    </td>
                    <td>
                        <code>{{ $u->username }}</code>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border px-2 py-1">
                            {{ $u->role_label }}
                        </span>
                    </td>
                    <td>
                        @if($u->is_active)
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                <i class="bi bi-check-circle-fill me-1"></i>Aktif
                            </span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                <i class="bi bi-x-circle-fill me-1"></i>Nonaktif
                            </span>
                        @endif
                    </td>
                    <td class="small text-muted">
                        {{ $u->created_at->format('d/m/Y') }}
                    </td>
                    <td class="text-center">
                        <div class="btn-group btn-group-sm">
                            <!-- Tombol Reset Password -->
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#resetModal{{ $u->id }}" title="Reset Password">
                                <i class="bi bi-key"></i>
                            </button>

                            <!-- Tombol Toggle Aktif / Nonaktif -->
                            @if($u->id != auth()->id())
                                <form method="POST" action="{{ route('admin.toggle_user', ['userId' => $u->id]) }}" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                                    @if($u->is_active)
                                        <button type="submit" class="btn btn-outline-danger" title="Nonaktifkan Akun" onclick="return confirm('Apakah Anda yakin ingin menonaktifkan akun {{ $u->username }}?')">
                                            <i class="bi bi-person-x"></i>
                                        </button>
                                    @else
                                        <button type="submit" class="btn btn-outline-success" title="Aktifkan Akun">
                                            <i class="bi bi-person-check"></i>
                                        </button>
                                    @endif
                                </form>

                                <!-- Tombol Hapus Akun (khusus Administrator) -->
                                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal{{ $u->id }}" title="Hapus Akun">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            @endif
                        </div>

                        <!-- Modal Reset Password -->
                        <div class="modal fade text-start" id="resetModal{{ $u->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content card-custom border-0 shadow">
                                    <div class="modal-header border-bottom">
                                        <h6 class="modal-title fw-bold" style="color: var(--primary-color);">
                                            Reset Password Akun: {{ $u->username }}
                                        </h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form method="POST" action="{{ route('admin.reset_password', ['userId' => $u->id]) }}">
                                        <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                                        <div class="modal-body p-4">
                                            <div class="mb-3">
                                                <label for="new_password{{ $u->id }}" class="form-label fw-semibold">Password Baru</label>
                                                <input type="password" class="form-control" id="new_password{{ $u->id }}" name="new_password" placeholder="Masukkan password baru (min. 6 karakter)" required minlength="6">
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-brand btn-sm">Simpan Password Baru</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Modal Konfirmasi Hapus Akun -->
                        @if($u->id != auth()->id())
                        <div class="modal fade text-start" id="deleteModal{{ $u->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content card-custom border-0 shadow">
                                    <div class="modal-header border-bottom">
                                        <h6 class="modal-title fw-bold text-danger">
                                            <i class="bi bi-exclamation-triangle-fill me-2"></i>Konfirmasi Hapus Akun
                                        </h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-4">
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between border-bottom py-2">
                                                <span class="text-muted small">Nama Pegawai</span>
                                                <span class="fw-bold">{{ $u->name }}</span>
                                            </div>
                                            <div class="d-flex justify-content-between border-bottom py-2">
                                                <span class="text-muted small">Username</span>
                                                <code>{{ $u->username }}</code>
                                            </div>
                                            <div class="d-flex justify-content-between py-2">
                                                <span class="text-muted small">Role / Divisi</span>
                                                <span class="fw-semibold">{{ $u->role_label }}</span>
                                            </div>
                                        </div>
                                        <div class="alert alert-danger mb-0 small">
                                            <i class="bi bi-info-circle-fill me-1"></i>
                                            Akun ini akan dihapus dan tidak dapat digunakan lagi untuk login.
                                            Seluruh data pesanan, riwayat produksi, dan hasil Quality Control
                                            tetap tersimpan sebagai arsip dan <strong>tidak akan terhapus</strong>.
                                        </div>
                                    </div>
                                    <div class="modal-footer border-top">
                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                        <form method="POST" action="{{ route('admin.delete_user', ['userId' => $u->id]) }}" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                                            <button type="submit" class="btn btn-danger">
                                                <i class="bi bi-trash-fill me-1"></i>Hapus Permanen
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('extra_js')
<script>
function toggleProductTypeSelector(role) {
    const wrapper = document.getElementById('productTypeWrapper');
    const select = document.getElementById('product_type');
    if (role === 'operator') {
        wrapper.classList.remove('d-none');
        select.required = true;
    } else {
        wrapper.classList.add('d-none');
        select.required = false;
        select.value = '';
    }
}
</script>
@endsection
