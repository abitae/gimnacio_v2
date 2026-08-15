@extends('tickets.layout')

@section('content')
    <div class="center title">TICKET DE VENTA</div>
    <div class="center muted">{{ strtoupper((string) $ticket['tipo_comprobante']) }}</div>

    <table>
        <tr>
            <td>N° venta</td>
            <td class="right">{{ $ticket['numero_venta'] }}</td>
        </tr>
        <tr>
            <td>Comprobante</td>
            <td class="right">{{ $ticket['comprobante'] ?: '—' }}</td>
        </tr>
        @if (! empty($ticket['fecha_venta']))
            <tr>
                <td>Fecha</td>
                <td class="right">{{ \Illuminate\Support\Carbon::parse($ticket['fecha_venta'])->format('d/m/Y H:i') }}</td>
            </tr>
        @endif
        @if (! empty($ticket['cliente']['nombre_completo']))
            <tr>
                <td>Cliente</td>
                <td class="right">{{ $ticket['cliente']['nombre_completo'] }}</td>
            </tr>
        @elseif (! empty($ticket['empleado']['nombre_completo']))
            <tr>
                <td>Empleado</td>
                <td class="right">{{ $ticket['empleado']['nombre_completo'] }}</td>
            </tr>
        @else
            <tr>
                <td>Cliente</td>
                <td class="right">Público general</td>
            </tr>
        @endif
        @if (! empty($ticket['cliente']['numero_documento']))
            <tr>
                <td>Doc.</td>
                <td class="right">{{ $ticket['cliente']['numero_documento'] }}</td>
            </tr>
        @elseif (! empty($ticket['empleado']['documento_numero']))
            <tr>
                <td>Doc.</td>
                <td class="right">{{ $ticket['empleado']['documento_numero'] }}</td>
            </tr>
        @endif
        @if (! empty($ticket['vendedor']))
            <tr>
                <td>Vendedor</td>
                <td class="right">{{ $ticket['vendedor'] }}</td>
            </tr>
        @endif
    </table>

    <div class="line"></div>
    <table>
        @foreach ($ticket['items'] as $item)
            <tr>
                <td>{{ $item['cantidad'] }}× {{ $item['nombre'] }}</td>
                <td class="right">S/ {{ number_format((float) $item['subtotal'], 2, '.', ',') }}</td>
            </tr>
        @endforeach
    </table>
    <div class="line"></div>
    <table>
        <tr>
            <td>Subtotal</td>
            <td class="right">S/ {{ number_format((float) $ticket['subtotal'], 2, '.', ',') }}</td>
        </tr>
        @if ((float) $ticket['descuento'] > 0)
            <tr>
                <td>Descuento</td>
                <td class="right">- S/ {{ number_format((float) $ticket['descuento'], 2, '.', ',') }}</td>
            </tr>
        @endif
        @if ((float) $ticket['monto_descuento_cupon'] > 0)
            <tr>
                <td>Cupón</td>
                <td class="right">- S/ {{ number_format((float) $ticket['monto_descuento_cupon'], 2, '.', ',') }}</td>
            </tr>
        @endif
        <tr>
            <td>IGV</td>
            <td class="right">S/ {{ number_format((float) $ticket['igv'], 2, '.', ',') }}</td>
        </tr>
        <tr class="total">
            <td>TOTAL</td>
            <td class="right">S/ {{ number_format((float) $ticket['total'], 2, '.', ',') }}</td>
        </tr>
    </table>

    @if (! empty($ticket['pagos']))
        <div class="line"></div>
        <table>
            @foreach ($ticket['pagos'] as $pago)
                <tr>
                    <td>{{ $pago['metodo'] ?? 'Pago' }}</td>
                    <td class="right">S/ {{ number_format((float) $pago['monto'], 2, '.', ',') }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if (! empty($ticket['es_credito']))
        <div class="center muted" style="margin-top: 6px;">Venta a crédito</div>
    @endif
@endsection
