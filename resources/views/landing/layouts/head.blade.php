<head>
    <title>@yield('title', 'Hotel Nusantara — Reservasi Langsung & Tarif Resmi')</title>
    <link rel="icon" href="{{ asset('landing/images/icon.webp') }}" type="image/gif" sizes="16x16">
    <meta content="text/html;charset=utf-8" http-equiv="Content-Type">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Reservasi langsung Hotel Nusantara. Pilih kamar nyaman dengan harga resmi, konfirmasi instan, dan pelayanan resepsionis 24 jam." name="description">
    <meta content="hotel, reservasi hotel, booking kamar, Hotel Nusantara" name="keywords">
    <meta content="Hotel Nusantara" name="author">
    <!-- Token CSRF untuk fetch JSON (validasi voucher & price quote). -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- CSS Files
    ================================================== -->
    <link href="{{ asset('landing/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" id="bootstrap">
    <link href="{{ asset('landing/css/plugins.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('landing/css/style.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('landing/css/coloring.css') }}" rel="stylesheet" type="text/css">
    <!-- color scheme -->
    <link id="colors" href="{{ asset('landing/css/colors/scheme-01.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('admin/vendors/sweetalert2/dist/sweetalert2.min.css') }}" rel="stylesheet" type="text/css">
    <style>
        .hn-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            line-height: 1.1;
        }
        .hn-brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 8px;
            background: var(--primary-color);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        .hn-brand-text {
            display: flex;
            flex-direction: column;
        }
        .hn-brand-title {
            font-weight: 700;
            font-size: 17px;
            letter-spacing: -0.01em;
            color: #1b1f23;
        }
        .hn-brand-sub {
            font-size: 10px;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--primary-color);
            font-weight: 600;
        }
        footer.section-dark .hn-brand-title {
            color: #fff;
        }
        #mainmenu > li > a.active {
            color: var(--primary-color) !important;
        }
        .hn-thumb-btn {
            border: 2px solid transparent;
            padding: 0;
            background: transparent;
            transition: border-color .2s ease, transform .2s ease;
            cursor: pointer;
        }
        .hn-thumb-btn.is-active,
        .hn-thumb-btn:hover {
            border-color: var(--primary-color);
        }
        .hn-choice-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 14px 16px;
            cursor: pointer;
            transition: border-color .2s ease, background-color .2s ease;
        }
        .hn-choice-card:has(input:checked) {
            border-color: var(--primary-color);
            background-color: rgba(var(--primary-color-rgb), 0.06);
        }
        .hn-step-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
            background: #fff;
            color: #6c757d;
            border: 1px solid #e9ecef;
        }
        .hn-step-pill.is-done {
            color: var(--primary-color);
            border-color: rgba(var(--primary-color-rgb), 0.35);
            background: rgba(var(--primary-color-rgb), 0.08);
        }
        .hn-step-pill.is-current {
            background: var(--primary-color);
            color: #fff;
            border-color: var(--primary-color);
        }
    </style>
    @stack('styles')
</head>
