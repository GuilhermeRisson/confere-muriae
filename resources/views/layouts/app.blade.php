<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Confere Muriaé</title>
    {{-- CSS simples e grande de propósito: o público inclui gente mais velha. --}}
    <style>
        body { font-family: system-ui, sans-serif; font-size: 20px; max-width: 640px; margin: 0 auto; padding: 24px; color: #1a1a1a; }
        h1 { font-size: 28px; }
        input, button { font-size: 20px; padding: 12px; width: 100%; box-sizing: border-box; margin-top: 8px; }
        button { background: #1d4ed8; color: #fff; border: 0; border-radius: 8px; cursor: pointer; }
        .caixa { padding: 16px; border-radius: 8px; margin: 16px 0; }
        .oficial { background: #dcfce7; } .parecido, .suspenso { background: #fee2e2; }
        .nao_consta, .invalido { background: #fef9c3; }
        a { color: #1d4ed8; }
    </style>
</head>
<body>
    <h1><a href="{{ route('inicio') }}" style="text-decoration:none;color:inherit">Confere Muriaé</a></h1>
    @yield('conteudo')
</body>
</html>
