@if ($errors->any() || session('error'))
    <script id="swal-validation-payload" type="application/json">
        @json([
            'errors' => $errors->all(),
            'error' => session('error'),
        ])
    </script>
@endif

