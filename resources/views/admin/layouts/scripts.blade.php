<!-- jQuery -->
<script src="{{ asset('admin/vendors/jquery/dist/jquery.min.js') }}"></script>

<!-- Bootstrap Core JS -->
<script src="{{ asset('admin/vendors/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>

<!-- FeatherIcons JS -->
<script src="{{ asset('admin/dist/js/feather.min.js') }}"></script>

<!-- Fancy Dropdown JS -->
<script src="{{ asset('admin/dist/js/dropdown-bootstrap-extended.js') }}"></script>

<!-- Simplebar JS -->
<script src="{{ asset('admin/vendors/simplebar/dist/simplebar.min.js') }}"></script>

<!-- Data Table JS -->
<script src="{{ asset('admin/vendors/datatables.net/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('admin/vendors/datatables.net-bs5/js/dataTables.bootstrap5.min.js') }}"></script>

<!-- Apex JS -->
<script src="{{ asset('admin/vendors/apexcharts/dist/apexcharts.min.js') }}"></script>

<!-- Init JS -->
<script src="{{ asset('admin/dist/js/init.js') }}"></script>
<script>
    // Ganti ikon feather setelah DOM siap (init.js memuatnya, ini jaring pengaman).
    if (window.feather) { feather.replace(); }
</script>
