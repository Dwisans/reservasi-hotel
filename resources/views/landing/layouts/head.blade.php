<head>
    <title>@yield('title', 'The Manuk — Reservasi Langsung & Tarif Resmi')</title>
    <link rel="icon" href="{{ asset('landing/images/logo-the-manuk-biru.webp') }}" type="image/webp">
    <meta content="text/html;charset=utf-8" http-equiv="Content-Type">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Reservasi langsung The Manuk. Pilih kamar nyaman dengan tarif resmi transparan, fasilitas indoor & outdoor lengkap, dan pelayanan resepsionis 24 jam." name="description">
    <meta content="hotel, reservasi hotel, booking kamar, The Manuk" name="keywords">
    <meta content="The Manuk" name="author">
    <!-- Token CSRF untuk fetch JSON (validasi voucher & price quote). -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <!-- CSS Files
    ================================================== -->
    <link href="{{ asset('landing/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" id="bootstrap">
    <link href="{{ asset('landing/css/plugins.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('landing/css/style.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('landing/css/coloring.css') }}" rel="stylesheet" type="text/css">
    <!-- color scheme -->
    <link id="colors" href="{{ asset('landing/css/colors/scheme-01.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('admin/dist/fonts/bootstrap-icons/font/bootstrap-icons.css') }}" rel="stylesheet" type="text/css">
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

        /* Perbaikan konsistensi tombol di semua state (:visited, :focus, :hover, bfcache) */
        a.btn-main,
        a.btn-main:link,
        a.btn-main:visited,
        a.btn-main:focus,
        a.btn-main:active,
        button.btn-main,
        input[type=button].btn-main,
        input[type=submit].btn-main {
            background: var(--primary-color);
            color: #ffffff;
            border: 1.5px solid var(--primary-color);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            position: relative;
            overflow: hidden;
            transition: background-color .22s ease, border-color .22s ease, color .22s ease, opacity .22s ease;
        }
        a.btn-main:not(.btn-line):hover,
        a.btn-main:not(.btn-line):focus-visible,
        button.btn-main:not(.btn-line):hover,
        button.btn-main:not(.btn-line):focus-visible {
            background: #057485;
            border-color: #057485;
            color: #ffffff;
        }
        a.btn-main.btn-line,
        a.btn-main.btn-line:link,
        a.btn-main.btn-line:visited,
        button.btn-main.btn-line {
            background: transparent !important;
            color: var(--primary-color) !important;
            border: 1.5px solid var(--primary-color) !important;
        }
        a.btn-main.btn-line:hover,
        a.btn-main.btn-line:focus-visible,
        a.btn-main.btn-line:active,
        button.btn-main.btn-line:hover,
        button.btn-main.btn-line:focus-visible,
        button.btn-main.btn-line:active {
            background: var(--primary-color) !important;
            color: #ffffff !important;
            border-color: var(--primary-color) !important;
        }
        .text-light a.btn-main.btn-line,
        .text-light a.btn-main.btn-line:visited,
        footer.section-dark a.btn-main.btn-line,
        footer.section-dark a.btn-main.btn-line:visited,
        .bg-color a.btn-main.btn-line,
        .bg-color a.btn-main.btn-line:visited {
            background: transparent !important;
            color: #ffffff !important;
            border: 1.5px solid rgba(255, 255, 255, 0.78) !important;
        }
        .text-light a.btn-main.btn-line:hover,
        footer.section-dark a.btn-main.btn-line:hover,
        .bg-color a.btn-main.btn-line:hover {
            background: #ffffff !important;
            color: var(--primary-color) !important;
            border-color: #ffffff !important;
        }
        .btn-main:disabled,
        button.btn-main:disabled {
            opacity: .65;
            cursor: not-allowed;
        }
        .btn-main.fx-slide span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            position: relative;
            color: inherit;
            transition: transform .25s ease, opacity .25s ease;
        }
        .btn-main.fx-slide:before {
            color: inherit;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            top: 0;
            height: 100%;
            left: 0;
            width: 100%;
            pointer-events: none;
        }
        .btn-main.fx-slide:not([data-hover]):hover span {
            opacity: 1 !important;
            transform: none !important;
        }
        button.btn-main.fx-slide[data-hover]:hover span {
            transform: translate(0, 40px);
            opacity: 0;
        }
        button.btn-main.fx-slide[data-hover]:before {
            content: attr(data-hover);
            position: absolute;
            left: 0;
            width: 100%;
            opacity: 0;
            transform: translate(0, -100%);
            transition: all .3s ease-in-out;
        }
        button.btn-main.fx-slide[data-hover]:hover:before {
            opacity: 1;
            transform: translate(0, 0);
        }
        .tm-brand-logo {
            height: 44px;
            width: auto;
            display: block;
            object-fit: contain;
        }
        .tm-footer-logo {
            height: 52px;
            width: auto;
            display: block;
            object-fit: contain;
        }
        .tm-search-form .tm-search-control {
            height: 46px !important;
            min-height: 46px !important;
            background-color: #ffffff !important;
            border: 1px solid #ced4da !important;
            border-radius: 6px !important;
            color: #212529 !important;
            padding: 8px 12px !important;
            font-size: 14px !important;
            margin-bottom: 0 !important;
        }
        .tm-search-form select.tm-search-control {
            padding-right: 32px !important;
        }
        .tm-search-form .tm-search-control:focus {
            border-color: var(--primary-color) !important;
            box-shadow: 0 0 0 0.2rem rgba(6, 141, 160, 0.15) !important;
            background-color: #ffffff !important;
        }
        .tm-search-form .tm-search-btn {
            height: 46px !important;
            padding: 0 16px !important;
            border-radius: 6px !important;
            font-size: 14px !important;
        }
        .tm-search-form .tm-search-btn span {
            white-space: nowrap;
        }
        /* Pastikan konten teratas di halaman publik/tamu tidak tertutup header transparan/float (~120px) */
        main > section.pt-100 {
            padding-top: 148px !important;
        }
        /* Override aturan marquee style.css yang menimpa .d-flex global dengan white-space: nowrap */
        .d-flex {
            white-space: normal;
        }
        .de-marquee-list,
        .de-marquee-list.d-flex {
            white-space: nowrap;
        }
    </style>
    @stack('styles')
</head>
