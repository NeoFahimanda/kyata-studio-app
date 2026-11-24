@if (session('success'))
    <div class="alert-success">{{ session('success') }}</div>
@endif
@if (session('warning'))
    <div class="alert-warning">{{ session('warning') }}</div>
@endif
@if (session('error'))
    <div class="alert-warning">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="alert-warning">{{ $errors->first() }}</div>
@endif