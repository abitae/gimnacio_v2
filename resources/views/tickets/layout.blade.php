<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: dejavusanscondensed, sans-serif;
            font-size: 9pt;
            color: #111;
        }
        .center { text-align: center; }
        .muted { color: #555; font-size: 8pt; }
        .title { font-size: 11pt; font-weight: bold; margin: 4px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 1px 0; }
        .right { text-align: right; }
        .line { border-top: 1px dashed #333; margin: 6px 0; }
        .total td { font-size: 10pt; font-weight: bold; padding-top: 4px; }
        .footer { margin-top: 10px; font-size: 8pt; }
    </style>
</head>
<body>
    <div class="center">
        <div class="title">{{ $encabezado['empresa'] ?? 'Gimnasio' }}</div>
        @if (! empty($encabezado['sucursal']))
            <div>{{ $encabezado['sucursal'] }}</div>
        @endif
        @if (! empty($encabezado['ruc']))
            <div class="muted">RUC {{ $encabezado['ruc'] }}</div>
        @endif
        @if (! empty($encabezado['direccion']))
            <div class="muted">{{ $encabezado['direccion'] }}</div>
        @endif
        @if (! empty($encabezado['telefono']))
            <div class="muted">Tel. {{ $encabezado['telefono'] }}</div>
        @endif
    </div>
    <div class="line"></div>
    @yield('content')
    <div class="line"></div>
    <div class="center footer">Gracias por su preferencia</div>
</body>
</html>
