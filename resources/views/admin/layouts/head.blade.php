<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Hotel Nusantara — Panel Operasional')</title>
    <meta name="description" content="Panel operasional Hotel Nusantara: admin, resepsionis, dan housekeeping." />

    <link rel="shortcut icon" href="{{ asset('admin/favicon.ico') }}">
    <link rel="icon" href="{{ asset('admin/favicon.ico') }}" type="image/x-icon">

    <link href="{{ asset('admin/vendors/daterangepicker/daterangepicker.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin/vendors/datatables.net-bs5/css/dataTables.bootstrap5.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin/vendors/datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin/vendors/sweetalert2/dist/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin/dist/css/style.css') }}" rel="stylesheet" type="text/css">

    @stack('styles')
</head>
