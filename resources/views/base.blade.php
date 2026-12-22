@php($currentUser = auth()->user())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Informasi Monitoring Pesanan') - Laatansa Agung Digital Printing</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="{{ asset('static/images/logo-laatansa.png') }}">
    <!-- Custom Style -->
    <link rel="stylesheet" href="{{ asset('static/css/style.css') }}">
    @yield('extra_css')
</head>
<body>

@if($currentUser)
    <!-- ================= DASHBOARD LAYOUT UNTUK PEGAWAI ================= -->
    <div class="dashboard-wrapper">
        <!-- Sidebar Backdrop for Mobile -->
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <!-- Sidebar Navigation -->
        <aside class="sidebar" id="sidebar">
            <a href="{{ $currentUser->role == 'custom' ? route('custom.dashboard') : route('main.dashboard') }}" class="sidebar-brand">
                <img src="{{ asset('static/images/logo-laatansa.png') }}" alt="Logo Laatansa Agung Digital Printing" class="sidebar-logo">
                <div class="sidebar-brand-text">
                    <h5>Laatansa</h5>
                    <small>Agung Digital Printing</small>
                </div>
            </a>

            <div class="sidebar-nav">
                <div class="sidebar-section-title">Menu Utama</div>
                <a href="{{ $currentUser->role == 'custom' ? route('custom.dashboard') : route('main.dashboard') }}" class="nav-link-custom {{ request()->routeIs('main.dashboard', 'admin.dashboard', 'custom.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>

                <!-- Menu Tim Online & Admin -->
                @if(in_array($currentUser->role, ['admin', 'online'], true))
                <div class="sidebar-section-title">Layanan Pesanan</div>
                <a href="{{ route('orders.create') }}" class="nav-link-custom {{ request()->routeIs('orders.create') ? 'active' : '' }}">
                    <i class="bi bi-plus-circle-fill"></i>
                    <span>Tambah Pesanan</span>
                </a>
                <a href="{{ route('orders.history') }}" class="nav-link-custom {{ (request()->routeIs('orders.history', 'orders.detail', 'orders.edit') && request()->query('from') != 'custom') ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i>
                    <span>Riwayat Pesanan</span>
                </a>
                @endif

                <!-- Menu Operator Produksi -->
                @if($currentUser->role == 'operator' or $currentUser->role == 'admin')
                <div class="sidebar-section-title">Antrean Produksi</div>
                    @if($currentUser->role == 'admin' or $currentUser->product_type == 'spanduk')
                    <a href="{{ route('operators.queue', ['productType' => 'spanduk']) }}" class="nav-link-custom {{ (request()->routeIs('operators.queue') && request()->route('productType') == 'spanduk') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-easel"></i>
                        <span>Spanduk / Banner</span>
                    </a>
                    @endif

                    @if($currentUser->role == 'admin' or $currentUser->product_type == 'stiker')
                    <a href="{{ route('operators.queue', ['productType' => 'stiker']) }}" class="nav-link-custom {{ (request()->routeIs('operators.queue') && request()->route('productType') == 'stiker') ? 'active' : '' }}">
                        <i class="bi bi-sticky-fill"></i>
                        <span>Stiker Meteran</span>
                    </a>
                    @endif

                    @if($currentUser->role == 'admin' or $currentUser->product_type == 'a3')
                    <a href="{{ route('operators.queue', ['productType' => 'a3']) }}" class="nav-link-custom {{ (request()->routeIs('operators.queue') && request()->route('productType') == 'a3') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-richtext"></i>
                        <span>Cetak A3+</span>
                    </a>
                    @endif

                    @if($currentUser->role == 'admin')
                    <a href="{{ route('custom.queue') }}" class="nav-link-custom {{ request()->routeIs('custom.queue') ? 'active' : '' }}">
                        <i class="bi bi-easel2-fill"></i>
                        <span>Antrean Produksi Custom</span>
                    </a>
                    @endif
                @endif

                <!-- Menu Riwayat Pesanan untuk Operator Produksi -->
                @if($currentUser->role == 'operator')
                <div class="sidebar-section-title">Riwayat</div>
                <a href="{{ route('operators.history') }}" class="nav-link-custom {{ request()->routeIs('operators.history') ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i>
                    <span>Riwayat Pesanan</span>
                </a>
                @endif

                <!-- Menu Quality Control (QC) -->
                @if(in_array($currentUser->role, ['admin', 'qc'], true))
                <div class="sidebar-section-title">Quality Control</div>
                <a href="{{ route('qc.dashboard') }}" class="nav-link-custom {{ request()->routeIs('qc.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-shield-check"></i>
                    <span>Antrean QC</span>
                </a>
                @if($currentUser->role == 'qc')
                <a href="{{ route('qc.history') }}" class="nav-link-custom {{ request()->routeIs('qc.history') ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i>
                    <span>Riwayat QC</span>
                </a>
                @endif
                @endif

                <!-- Menu Karyawan Custom -->
                @if($currentUser->role == 'custom')
                <div class="sidebar-section-title">Pesanan Custom</div>
                <a href="{{ route('custom.history') }}" class="nav-link-custom {{ request()->routeIs('custom.history') ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i>
                    <span>Riwayat Pesanan</span>
                </a>
                @endif

                <!-- Menu Administrator -->
                @if($currentUser->role == 'admin')
                <div class="sidebar-section-title">Administrasi</div>
                <a href="{{ route('admin.users') }}" class="nav-link-custom {{ request()->routeIs('admin.users') ? 'active' : '' }}">
                    <i class="bi bi-people-fill"></i>
                    <span>Kelola Pegawai</span>
                </a>
                <a href="{{ route('admin.history') }}" class="nav-link-custom {{ request()->routeIs('admin.history') ? 'active' : '' }}">
                    <i class="bi bi-journal-text"></i>
                    <span>Log Status Sistem</span>
                </a>
                @endif
            </div>

            <div class="sidebar-user">
                <div class="d-flex align-items-center gap-2">
                    <div class="sidebar-user-avatar">
                        {{ strtoupper(mb_substr($currentUser->name, 0, 2)) }}
                    </div>
                    <div style="line-height: 1.2;">
                        <div class="fw-bold text-truncate" style="max-width: 130px; font-size: 0.85rem;">{{ $currentUser->name }}</div>
                        <small class="text-muted" style="font-size: 0.72rem;">
                            @if($currentUser->role == 'admin')Administrator
                            @elseif($currentUser->role == 'online')Tim Online
                            @elseif($currentUser->role == 'qc')Operator QC
                            @elseif($currentUser->role == 'custom')Karyawan Custom
                            @elseif($currentUser->role == 'operator')
                                Operator {{ ucfirst($currentUser->product_type) }}
                            @else{{ $currentUser->role }}
                            @endif
                        </small>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="main-wrapper">
            <header class="top-navbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="sidebar-toggler" id="sidebarToggler" aria-label="Toggle menu">
                        <i class="bi bi-list"></i>
                    </button>
                    <span class="fw-bold d-none d-md-inline" style="color: var(--primary-color);">
                        @yield('header_title', 'Dashboard')
                    </span>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="badge rounded-pill bg-light text-dark border px-3 py-2 d-none d-sm-inline">
                        <i class="bi bi-calendar3 me-1 text-primary-brand"></i>
                        <span id="currentDateFormatted">{{ $current_date }}</span>
                    </span>
                    <a href="{{ route('auth.logout') }}" class="btn btn-sm btn-brand-outline">
                        <i class="bi bi-box-arrow-right me-1"></i>Logout
                    </a>
                </div>
            </header>

            <main class="content-container">
                <!-- Flash Alert Messages -->
                @php($messages = \App\Support\Flash::pull())
                @if(count($messages))
                    @foreach($messages as $flash)
                        @php($category = $flash['category'])
                        <div class="alert alert-{{ $category != 'message' ? $category : 'info' }} alert-dismissible fade show card-custom border-0 shadow-sm mb-4" role="alert">
                            <div class="d-flex align-items-center gap-2">
                                @if($category == 'success')
                                    <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                                @elseif($category == 'danger')
                                    <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
                                @elseif($category == 'warning')
                                    <i class="bi bi-exclamation-circle-fill fs-5 text-warning"></i>
                                @else
                                    <i class="bi bi-info-circle-fill fs-5 text-info"></i>
                                @endif
                                <div>{{ $flash['message'] }}</div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endforeach
                @endif

                @yield('content')
            </main>
        </div>
    </div>
@else
    <!-- ================= LAYOUT PUBLIK (CUSTOMER / TAMU) ================= -->
    @section('public_header')
    <nav class="navbar navbar-expand-lg public-navbar sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('main.lacak') }}">
                <img src="{{ asset('static/images/logo-laatansa.png') }}" alt="Logo Laatansa Agung Digital Printing" class="brand-logo">
                <div>
                    <span class="fw-bold d-block" style="color: var(--primary-color); font-size: 1.15rem; line-height: 1.2;">Laatansa Monitoring</span>
                    <div style="font-size: 0.72rem; color: var(--text-muted); line-height: 1;">Laatansa Agung Digital Printing</div>
                </div>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="publicNav">
                <ul class="navbar-nav ms-auto align-items-center gap-2">
                    <li class="nav-item">
                        <a class="nav-link fw-semibold" href="{{ route('main.lacak') }}">Lacak Pesanan</a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-brand btn-sm px-3" href="{{ route('auth.login') }}">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Portal Pegawai
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    @show

    <main>
        <!-- Flash Alert Messages for Public Views -->
        <div class="container mt-3">
            @php($messages = \App\Support\Flash::pull())
            @if(count($messages))
                @foreach($messages as $flash)
                    @php($category = $flash['category'])
                    <div class="alert alert-{{ $category != 'message' ? $category : 'info' }} alert-dismissible fade show card-custom border-0 shadow-sm mb-3" role="alert">
                        <div class="d-flex align-items-center gap-2">
                            @if($category == 'success')
                                <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                            @elseif($category == 'danger')
                                <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
                            @else
                                <i class="bi bi-info-circle-fill fs-5 text-info"></i>
                            @endif
                            <div>{{ $flash['message'] }}</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endforeach
            @endif
        </div>

        @if(isset($error_title) && $error_title)
        <div class="container py-4">
            <div class="row justify-content-center">
                <div class="col-12 col-md-8 col-lg-6">
                    <div class="card card-custom p-4 text-center shadow-sm">
                        <i class="bi bi-exclamation-triangle-fill fs-1 text-warning mb-2"></i>
                        <h5 class="fw-bold mb-2" style="color: var(--primary-color);">{{ $error_title }}</h5>
                        <p class="text-muted mb-4">{{ $error_message }}</p>
                        <div>
                            <a href="{{ route('main.lacak') }}" class="btn btn-brand">
                                <i class="bi bi-qr-code-scan me-1"></i>Lacak Pesanan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        @yield('public_content')
    </main>

    <footer class="py-4 mt-5 text-center" style="background-color: #FFFFFF; border-top: 1px solid var(--border-color);">
        <div class="container">
            <p class="mb-1 fw-semibold text-muted-custom" style="font-size: 0.9rem;">
                &copy; {{ $current_year }} Laatansa Agung Digital Printing. Hak cipta dilindungi undang-undang.
            </p>
            <small class="text-muted" style="font-size: 0.8rem;">
                Sistem Informasi Monitoring Antrean Produksi & Quality Control Pesanan Cetak
            </small>
        </div>
    </footer>
@endif

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<!-- Custom Main JS -->
<script src="{{ asset('static/js/main.js') }}"></script>
@yield('extra_js')
</body>
</html>
