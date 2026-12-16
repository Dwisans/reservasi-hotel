<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'The Manuk — Panel Operasional')</title>
    <meta name="description" content="Panel operasional The Manuk: admin, resepsionis, dan housekeeping." />
    <link rel="shortcut icon" href="{{ asset('landing/images/logo-the-manuk-biru.webp') }}">
    <link rel="icon" href="{{ asset('landing/images/logo-the-manuk-biru.webp') }}" type="image/webp">

    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link href="{{ asset('admin/vendors/bootstrap/dist/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin/dist/css/bootstrap-icons.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin/vendors/simplebar/dist/simplebar.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin/vendors/sweetalert2/dist/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin/dist/css/style.css') }}" rel="stylesheet" type="text/css">

    @stack('styles')
</head>
