{{-- Avoids the database and session, so it still renders when those are the problem. --}}
@props(['code', 'title', 'message'])

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - CareNest</title>
    <x-brand.head />
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f8fafc; color: #1e293b; font: 16px/1.6 system-ui, sans-serif; text-align: center; }
        main { padding: 2rem; max-width: 28rem; }
        h1 { color: #0f172a; font-size: 1.75rem; margin: 1rem 0 .5rem; }
        p { color: #475569; margin: 0 0 1.5rem; }
        a { display: inline-block; padding: .8rem 1.5rem; border-radius: .75rem; background: #0f2a5f; color: #fff; font-weight: 700; text-decoration: none; }
        a:focus-visible { outline: 2px solid #0f2a5f; outline-offset: 3px; }
        .code { color: #0f2a5f; font-weight: 700; margin: 1rem 0 0; }
    </style>
</head>
<body>
    <main>
        <img src="{{ asset('favicon.svg') }}" alt="CareNest" width="64" height="64">
        <p class="code">{{ $code }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <a href="{{ url('/') }}">Back to CareNest</a>
    </main>
</body>
</html>
