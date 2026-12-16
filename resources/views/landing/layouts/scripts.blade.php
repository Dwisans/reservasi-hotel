<script src="{{ asset('landing/js/plugins.js') }}"></script>
<script src="{{ asset('landing/js/designesia.js') }}"></script>
<script src="{{ asset('admin/vendors/sweetalert2/dist/sweetalert2.min.js') }}"></script>
<script>
    // Handler konfirmasi SweetAlert2 untuk form tamu ber-atribut [data-confirm].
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
            title: form.dataset.confirmTitle || 'Konfirmasi',
            text: form.dataset.confirm,
            icon: form.dataset.confirmIcon || 'warning',
            showCancelButton: true,
            confirmButtonText: form.dataset.confirmBtn || 'Ya, Lanjutkan',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            confirmButtonColor: form.dataset.confirmDanger === '0' ? '#068DA0' : '#dc3545',
            cancelButtonColor: '#6c757d',
        }).then(function (result) {
            if (result && (result.isConfirmed || result.value === true)) {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });
    });
</script>
