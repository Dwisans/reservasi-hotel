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

<!-- SweetAlert2 JS -->
<script src="{{ asset('admin/vendors/sweetalert2/dist/sweetalert2.min.js') }}"></script>

<!-- Apex JS -->
<script src="{{ asset('admin/vendors/apexcharts/dist/apexcharts.min.js') }}"></script>

<!-- Init JS -->
<script src="{{ asset('admin/dist/js/init.js') }}"></script>
<script>
    // Ganti ikon feather setelah DOM siap (init.js memuatnya, ini jaring pengaman).
    if (window.feather) { feather.replace(); }

    // Handler konfirmasi global SweetAlert2 untuk seluruh form ber-atribut [data-confirm].
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.dataset || !form.dataset.confirm || form.dataset.confirmed === '1') {
            return;
        }
        if (typeof Swal === 'undefined') {
            return;
        }
        event.preventDefault();

        Swal.fire({
            title: form.dataset.confirmTitle || 'Konfirmasi Tindakan',
            text: form.dataset.confirm,
            icon: form.dataset.confirmIcon || 'warning',
            showCancelButton: true,
            confirmButtonText: form.dataset.confirmBtn || 'Ya, Lanjutkan',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            confirmButtonColor: form.dataset.confirmDanger === '0' ? '#007D88' : '#dc3545',
            cancelButtonColor: '#6c757d',
        }).then(function (result) {
            if (result.isConfirmed) {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });
    });
</script>
