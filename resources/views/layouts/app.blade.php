<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ?? 'Produtos e NCM' }}</title>
    <style>
        body{font-family:system-ui,Arial,sans-serif;margin:0;background:#f4f6f8;color:#1c2733}
        header{background:#14532d;color:#fff;padding:14px 24px;display:flex;justify-content:space-between;align-items:center}
        header b{font-size:18px}
        main{max-width:900px;margin:28px auto;padding:0 16px}
        .card{background:#fff;border-radius:10px;padding:22px;box-shadow:0 1px 4px rgba(0,0,0,.12);overflow-x:auto}
        table{width:100%;border-collapse:collapse}
        th,td{padding:10px 8px;border-bottom:1px solid #e5e9ee;text-align:left}
        input{width:100%;padding:10px;border:1px solid #c9d2dc;border-radius:8px;box-sizing:border-box}
        label{display:block;margin:14px 0 6px;font-weight:600}
        .btn{display:inline-block;background:#14532d;color:#fff;border:0;padding:10px 18px;border-radius:8px;cursor:pointer;text-decoration:none}
        .btn-sec{background:#e5e9ee;color:#1c2733}
        .btn-del{background:#b91c1c}
        .erro{color:#b91c1c;font-size:14px}
        .ok{background:#dcfce7;border:1px solid #86efac;padding:10px 14px;border-radius:8px;margin-bottom:16px}
        #sugestoes{border:1px solid #c9d2dc;border-radius:8px;margin-top:4px;display:none;max-height:240px;overflow:auto;background:#fff}
        #sugestoes div{padding:9px 12px;cursor:pointer}
        #sugestoes div:hover{background:#eef6f0}
        .acoes{display:flex;gap:8px}
        @media (max-width:640px){th,td{padding:7px 6px}table{min-width:520px}main{padding:0 12px}.card{padding:16px}}
    </style>
</head>
<body>
<header>
    <b>Produtos e NCM</b>
    @auth
        <form method="POST" action="{{ route('sair') }}">
            @csrf
            <span>{{ auth()->user()->name }}</span>
            <button class="btn btn-sec" type="submit">Sair</button>
        </form>
    @endauth
</header>
<main>
    @if (session('sucesso'))
        <div class="ok">{{ session('sucesso') }}</div>
    @endif
    @yield('conteudo')
</main>
</body>
</html>
