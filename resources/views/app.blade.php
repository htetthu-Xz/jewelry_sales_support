<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jewelry Sales Supporting System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="app" data-screen="{{ $screen }}" data-internal-role="{{ auth()->user()?->internalRole() ?? '' }}" data-internal-name="{{ auth()->user()?->name ?? '' }}" data-shop-name="{{ $shopName ?? '' }}" data-token="{{ csrf_token() }}" data-email="{{ old('email') }}" data-error="{{ session('login_error', $errors->any() ? 'invalid' : '') }}" data-inventory-notice="{{ session('inventory_notice', '') }}" data-payload="{{ json_encode($payload ?? []) }}" data-field-errors="{{ json_encode($errors->messages()) }}"></div>
</body>
</html>

