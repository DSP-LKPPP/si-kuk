<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} — {{ $title }}</title>
    <style>
        :root{color-scheme:light;--enc-primary:#7367f0;--enc-bg:#f8fafc;--enc-text:#111827;--enc-muted:#64748b;--enc-card:#fff;--enc-border:#e5e7eb}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(circle at 50% -10%,rgba(115,103,240,.12),transparent 42%),var(--enc-bg);font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--enc-text)}
        .enc-error{min-height:100vh;display:grid;place-items:center;padding:32px}.enc-error-card{width:min(680px,100%);text-align:center}.enc-mark{width:72px;height:72px;margin:0 auto 28px;border-radius:22px;display:grid;place-items:center;background:rgba(115,103,240,.1);color:var(--enc-primary);font-weight:800;font-size:20px;box-shadow:0 14px 30px rgba(15,23,42,.08)}
        .enc-code{font-size:clamp(76px,16vw,150px);line-height:.9;letter-spacing:-.08em;font-weight:800;color:var(--enc-primary);opacity:.92}.enc-title{margin:24px 0 8px;font-size:clamp(24px,4vw,34px);letter-spacing:-.03em}.enc-message{margin:0 auto;max-width:520px;color:var(--enc-muted);font-size:15px;line-height:1.7}.enc-action{display:inline-flex;align-items:center;justify-content:center;margin-top:28px;padding:11px 18px;border-radius:12px;background:var(--enc-primary);color:#fff;text-decoration:none;font-size:14px;font-weight:650;box-shadow:0 8px 18px rgba(115,103,240,.22);transition:transform .15s ease,box-shadow .15s ease}.enc-action:hover{transform:translateY(-1px);box-shadow:0 12px 24px rgba(115,103,240,.28)}
        @media(prefers-color-scheme:dark){:root{color-scheme:dark;--enc-bg:#0f172a;--enc-text:#f8fafc;--enc-muted:#94a3b8;--enc-card:#111827;--enc-border:#1f2937}body{background:radial-gradient(circle at 50% -10%,rgba(115,103,240,.18),transparent 42%),var(--enc-bg)}}
    </style>
</head>
<body><main class="enc-error"><div class="enc-error-card"><div class="enc-mark">ENC</div><div class="enc-code">{{ $code }}</div><h1 class="enc-title">{{ $title }}</h1><p class="enc-message">{{ $message }}</p><a class="enc-action" href="{{ url('/') }}">{{ __('Kembali ke beranda') }}</a></div></main></body>
</html>
