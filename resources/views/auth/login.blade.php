@extends('base')

@section('title', 'Login Pegawai - Laatansa Agung Digital Printing')

{{-- ================== Gaya khusus HANYA untuk halaman Login Pegawai ================== --}}
@section('extra_css')
<style>
    /* Latar pemandangan alam beranimasi (Ken Burns + awan parallax + overlay biru).
       Seluruh gaya di bawah dibatasi pada kelas .login-hero / .login-navbar sehingga
       tidak memengaruhi halaman dashboard maupun halaman publik lainnya. */
    .login-hero {
        position: relative;
        isolation: isolate;
        min-height: calc(100vh - 72px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 2.5rem 0;
        overflow: hidden;
    }

    /* Lapisan 1 — Foto pemandangan + efek slow zoom (Ken Burns) */
    .login-hero__bg {
        position: absolute;
        inset: 0;
        z-index: -1;
        pointer-events: none;
        background-color: #0A1F47;
        background-image: url("{{ asset('static/images/login-bg-desktop.jpg') }}");
        background-size: cover;
        background-position: center;
        transform-origin: center;
        animation: loginKenBurns 40s ease-in-out infinite alternate;
        will-change: transform;
    }

    @media (max-width: 767.98px) {
        .login-hero__bg {
            background-image: url("{{ asset('static/images/login-bg-mobile.jpg') }}");
        }
    }

    /* Lapisan 2 — Awan bergerak lembut (efek parallax dua lapis) */
    .login-hero__clouds {
        position: absolute;
        inset: 0;
        z-index: 0;
        pointer-events: none;
        background-repeat: no-repeat;
        background-image:
            radial-gradient(closest-side, rgba(255, 255, 255, 0.50), rgba(255, 255, 255, 0)),
            radial-gradient(closest-side, rgba(255, 255, 255, 0.36), rgba(255, 255, 255, 0));
        background-position: 12% 18%, 68% 10%;
        background-size: 46vw 24vh, 58vw 28vh;
        -webkit-mask-image: linear-gradient(180deg, #000 30%, transparent 70%);
        mask-image: linear-gradient(180deg, #000 30%, transparent 70%);
        animation: loginCloudDrift 60s ease-in-out infinite alternate;
        will-change: transform;
    }

    .login-hero__clouds::after {
        content: "";
        position: absolute;
        inset: 0;
        background-repeat: no-repeat;
        background-image:
            radial-gradient(closest-side, rgba(255, 255, 255, 0.55), rgba(255, 255, 255, 0)),
            radial-gradient(closest-side, rgba(255, 255, 255, 0.34), rgba(255, 255, 255, 0));
        background-position: 45% 26%, 82% 20%;
        background-size: 34vw 18vh, 40vw 20vh;
        animation: loginCloudDriftReverse 42s ease-in-out infinite alternate;
        will-change: transform;
    }

    /* Lapisan 3 — Overlay biru transparan agar elegan dan teks tetap jelas */
    .login-hero__overlay {
        position: absolute;
        inset: 0;
        z-index: 1;
        pointer-events: none;
        background:
            radial-gradient(120% 90% at 50% 0%, rgba(10, 31, 71, 0.28) 0%, rgba(10, 31, 71, 0.52) 60%, rgba(37, 99, 235, 0.42) 100%),
            linear-gradient(180deg, rgba(10, 31, 71, 0.52) 0%, rgba(15, 42, 94, 0.34) 45%, rgba(37, 99, 235, 0.55) 100%);
    }

    .login-hero__content {
        position: relative;
        z-index: 2;
        width: 100%;
    }

    /* Navbar atas bergaya kaca (glass) khusus halaman login */
    .login-navbar {
        background-color: rgba(255, 255, 255, 0.92) !important;
        -webkit-backdrop-filter: blur(10px) saturate(140%);
        backdrop-filter: blur(10px) saturate(140%);
        border-bottom: 1px solid rgba(220, 229, 242, 0.75) !important;
    }

    /* Card login tetap putih, sudut membulat, dengan shadow lembut yang lebih tegas */
    .login-hero .login-card {
        border-radius: var(--card-radius);
        border: 1px solid rgba(255, 255, 255, 0.6);
        background-color: rgba(255, 255, 255, 0.98);
        box-shadow: 0 22px 55px rgba(10, 31, 71, 0.38);
    }

    /* Animasi lembut (hanya transform/opacity agar ringan bagi performa) */
    @keyframes loginKenBurns {
        0%   { transform: scale(1.03) translate3d(0, 0, 0); }
        100% { transform: scale(1.16) translate3d(-1.5%, -1.2%, 0); }
    }

    @keyframes loginCloudDrift {
        0%   { transform: translate3d(-5%, 0, 0); }
        100% { transform: translate3d(5%, 1.5%, 0); }
    }

    @keyframes loginCloudDriftReverse {
        0%   { transform: translate3d(6%, 1%, 0); }
        100% { transform: translate3d(-6%, 0, 0); }
    }

    /* Hormati preferensi pengguna yang tidak menginginkan animasi */
    @media (prefers-reduced-motion: reduce) {
        .login-hero__bg,
        .login-hero__clouds,
        .login-hero__clouds::after {
            animation: none !important;
            transform: none !important;
        }
    }

    /* Penyesuaian untuk layar kecil (HP) */
    @media (max-width: 575.98px) {
        .login-hero {
            min-height: calc(100vh - 60px);
            padding: 1.75rem 0;
        }
        .login-hero__clouds { background-size: 80vw 20vh, 95vw 24vh; }
        .login-hero__clouds::after { background-size: 70vw 16vh, 85vw 18vh; }
    }
</style>
@endsection

{{-- Header minimalis untuk halaman masuk sistem internal --}}
@section('public_header')
<header class="public-navbar login-navbar py-3 border-bottom shadow-sm sticky-top">
    <div class="container d-flex align-items-center justify-content-between">
        <div class="d-inline-flex align-items-center gap-2">
            <img src="{{ asset('static/images/logo-laatansa.png') }}" alt="Logo Laatansa Agung Digital Printing" class="brand-logo">
            <div class="text-start">
                <span class="fw-bold fs-6 d-block" style="color: var(--primary-color); line-height: 1.1;">Laatansa Monitoring</span>
                <small class="text-muted" style="font-size: 0.72rem;">Laatansa Agung Digital Printing</small>
            </div>
        </div>
        <a href="{{ route('main.lacak') }}" class="btn btn-sm btn-brand-outline">
            <i class="bi bi-qr-code-scan me-1"></i>Lacak Pesanan
        </a>
    </div>
</header>
@endsection

@section('public_content')
<div class="login-hero">
    <!-- Lapisan latar pemandangan alam beranimasi -->
    <div class="login-hero__bg" aria-hidden="true"></div>
    <div class="login-hero__clouds" aria-hidden="true"></div>
    <div class="login-hero__overlay" aria-hidden="true"></div>

    <div class="container login-hero__content">
        <div class="row justify-content-center">
            <div class="col-11 col-sm-9 col-md-6 col-lg-5 col-xl-4">
                <div class="card login-card border-0">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="mb-3">
                                <img src="{{ asset('static/images/logo-laatansa.png') }}"
                                     alt="Logo Laatansa Agung Digital Printing"
                                     style="height: 68px; width: auto; object-fit: contain;">
                            </div>
                            <h4 class="fw-bold mb-1" style="color: var(--primary-color);">Portal Pegawai</h4>
                            <p class="text-muted small">Masuk untuk mengelola dan memantau produksi</p>
                        </div>

                        <form method="POST" action="{{ route('auth.login') }}">
                            <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">

                            <div class="mb-3">
                                <label for="username" class="form-label fw-semibold" style="font-size: 0.9rem;">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control" id="username" name="username" placeholder="Masukkan username" required autofocus>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label fw-semibold" style="font-size: 0.9rem;">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-brand w-100 py-2 fw-bold">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                            </button>
                        </form>

                        <hr class="my-4" style="border-color: var(--border-color);">

                        <div class="text-center">
                            <a href="{{ route('main.lacak') }}" class="text-decoration-none small text-muted">
                                <i class="bi bi-qr-code-scan me-1"></i> Lacak Pesanan Customer
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
