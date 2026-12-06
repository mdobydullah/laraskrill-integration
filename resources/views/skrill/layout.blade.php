<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'LaraSkrill Demo' }}</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 900px; margin: 40px auto; padding: 0 16px; color: #1f2937; }
        h1 { color: #862165; }
        form.inline { display: inline; }
        input, select, button { padding: 8px 10px; font-size: 14px; }
        button { background: #862165; color: #fff; border: 0; border-radius: 4px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; font-size: 14px; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 8px; text-align: left; }
        .alert { padding: 10px; border-radius: 4px; margin: 12px 0; }
        .error { background: #fee2e2; } .ok { background: #dcfce7; }
    </style>
</head>
<body>
    <h1><a href="{{ route('skrill.index') }}" style="color:inherit;text-decoration:none">LaraSkrill Demo</a></h1>
    @if (session('status'))<div class="alert ok">{{ session('status') }}</div>@endif
    @foreach ($errors->all() as $error)<div class="alert error">{{ $error }}</div>@endforeach
    @yield('content')
</body>
</html>
