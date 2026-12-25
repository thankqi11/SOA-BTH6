@if (session('error') || $errors->any())
    <p role="alert" class="error">{{ session('error') ?? $errors->first() }}</p>
@endif
