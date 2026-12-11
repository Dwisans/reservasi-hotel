@if (isset($errors) && $errors->any())
    <div class="alert alert-danger">
        <div class="fw-medium mb-1">Periksa kembali data berikut:</div>
        <ul class="mb-0 ps-4">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
