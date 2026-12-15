<!DOCTYPE html>
<html lang="id">

@include('landing.layouts.head')

<body>
    <div id="wrapper">
        <a href="#" id="back-to-top"></a>

        <!-- page preloader begin -->
        <div id="de-loader"></div>
        <!-- page preloader close -->

        <!-- header begin -->
        @include('landing.layouts.header')
        <!-- header close -->

        <!-- content begin -->
        @yield('content')
        <!-- content close -->

        <!-- footer begin -->
        @include('landing.layouts.footer')
        <!-- footer close -->
    </div>

    <!-- Javascript Files
    ================================================== -->
    @include('landing.layouts.scripts')
    @stack('scripts')

</body>

</html>
