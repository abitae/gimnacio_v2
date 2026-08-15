<?php

namespace App\Domains\Operations\Support;

use App\Domains\Clients\Models\Pago;
use App\Domains\Operations\Models\Venta;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Http\Response;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

final class TicketPdfRenderer
{
    public function pago(Pago $pago): Response
    {
        return $this->response(
            view: 'tickets.pago',
            ticket: app(PagoTicketPresenter::class)->present($pago),
            sucursalId: $pago->sucursal_id,
            filename: 'ticket-pago-'.$pago->id.'.pdf',
        );
    }

    public function venta(Venta $venta): Response
    {
        return $this->response(
            view: 'tickets.venta',
            ticket: app(VentaTicketPresenter::class)->present($venta),
            sucursalId: $venta->sucursal_id,
            filename: 'ticket-venta-'.$venta->id.'.pdf',
        );
    }

    public function pagoUrl(Pago $pago): string
    {
        return route('operations.caja.pagos.ticket', $pago, false);
    }

    public function ventaUrl(Venta $venta): string
    {
        return route('operations.pos.ticket', $venta, false);
    }

    /**
     * @param  array<string, mixed>  $ticket
     */
    private function response(string $view, array $ticket, ?int $sucursalId, string $filename): Response
    {
        $html = view($view, [
            'ticket' => $ticket,
            'encabezado' => $this->encabezado($sucursalId),
        ])->render();

        $mpdf = $this->makePdf();
        $mpdf->WriteHTML($html);

        return response($mpdf->Output($filename, Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /**
     * @return array{empresa: string|null, ruc: string|null, sucursal: string|null, direccion: string|null, telefono: string|null}
     */
    private function encabezado(?int $sucursalId): array
    {
        $sucursal = $sucursalId
            ? Sucursal::query()->with('empresa')->find($sucursalId)
            : null;

        return [
            'empresa' => $sucursal?->empresa?->razon_social,
            'ruc' => $sucursal?->empresa?->ruc,
            'sucursal' => $sucursal?->nombre,
            'direccion' => $sucursal?->direccion,
            'telefono' => $sucursal?->telefono,
        ];
    }

    private function makePdf(): Mpdf
    {
        $tempDir = storage_path('app/mpdf');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        return new Mpdf([
            'mode' => 'utf-8',
            'format' => [80, 280],
            'margin_left' => 4,
            'margin_right' => 4,
            'margin_top' => 4,
            'margin_bottom' => 6,
            'tempDir' => $tempDir,
            'default_font' => 'dejavusanscondensed',
        ]);
    }
}
