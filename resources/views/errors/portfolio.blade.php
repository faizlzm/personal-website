<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $code }} — {{ $heading }} | Faiz Portfolio</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#faf9f6;color:#142338;font:16px/1.6 system-ui,sans-serif;min-height:100vh;display:grid;place-items:center;padding:24px}main{width:min(100%,580px);border:1px solid #e8e3dc;border-radius:18px;background:#fff;padding:clamp(24px,6vw,54px)}.brand{font-size:25px;font-weight:850;letter-spacing:-1px}.accent,.code{color:#a84118}.code{font:700 14px/1.4 monospace;letter-spacing:2px;margin:36px 0 8px}h1{font-size:clamp(30px,6vw,46px);line-height:1.1;letter-spacing:-.04em;margin:0 0 14px}p{color:#596477}a{display:inline-block;background:#142338;color:#fff;padding:12px 18px;border-radius:8px;text-decoration:none;font-weight:650;margin-top:16px}a:focus-visible{outline:3px solid #a84118;outline-offset:4px}
    </style>
</head>
<body><main>
    <div class="brand">faiz<span class="accent">.</span></div>
    <p class="code">ERROR {{ $code }}</p>
    <h1>{{ $heading }}</h1>
    <p>{{ $description }}</p>
    <a href="{{ url('/') }}">Back to home</a>
</main></body>
</html>
