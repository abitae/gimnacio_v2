@extends('tickets.layout')

@section('content')
    <div class="center title">TICKET DE PAGO</div>

    <table>
        @if (! empty($ticket['fecha']))
            <tr>
                <td>Fecha</td>
                <td class="right">{{ \Illuminate\Support\Carbon::parse($ticket['fecha'])->format('d/m/Y H:i') }}</td>
            </tr>
        @endif
        @if (! empty($ticket['cliente']['nombre_completo']))
            <tr>
                <td>Cliente</td>
                <td class="right">{{ $ticket['cliente']['nombre_completo'] }}</td>
            </tr>
        @endif
        @if (! empty($ticket['cliente']['numero_documento']))
            <tr>
                <td>Doc.</td>
                <td class="right">{{ $ticket['cliente']['numero_documento'] }}</td>
            </tr>
        @endif
        @if (! empty($ticket['cajero']))
            <tr>
                <td>Cajero</td>
                <td class="right">{{ $ticket['cajero'] }}</td>
            </tr>
        @endif
        @if (! empty($ticket['plan']))
            <tr>
                <td>Plan</td>
                <td class="right">{{ $ticket['plan'] }}</td>
            </tr>
        @endif
        @if (! empty($ticket['cuota']))
            <tr>
                <td>Cuota</td>
                <td class="right">{{ $ticket['cuota'] }}</td>
            </tr>
        @endif
    </table>

    <div class="line"></div>
    <div>{{ $ticket['concepto'] }}</div>
    <div class="line"></div>

    <table>
        @foreach ($ticket['metodos'] as $linea)
            <tr>
                <td>{{ $linea['metodo'] ?? 'Pago' }}</td>
                <td class="right">S/ {{ number_format((float) $linea['monto'], 2, '.', ',') }}</td>
            </tr>
        @endforeach
        <tr class="total">
            <td>TOTAL</td>
            <td class="right">S/ {{ number_format((float) $ticket['total'], 2, '.', ',') }}</td>
        </tr>
    </table>
@endsection
