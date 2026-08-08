<?php

namespace App\Domains\Analytics\Support;

use App\Domains\Analytics\Services\AttendanceReportService;
use App\Domains\Analytics\Services\CashRegisterReportService;
use App\Domains\Analytics\Services\ClientReportService;
use App\Domains\Analytics\Services\CrmReportService;
use App\Domains\Analytics\Services\DebtReportService;
use App\Domains\Analytics\Services\EnrollmentReportService;
use App\Domains\Analytics\Services\FinanceReportService;
use App\Domains\Analytics\Services\InstallmentReportService;
use App\Domains\Analytics\Services\ProductReportService;
use App\Domains\Analytics\Services\RentalReportService;
use App\Domains\Analytics\Services\SalesReportService;

final class ReportCatalog
{
    /**
     * @return array<string, array{
     *     title: string,
     *     permission: string,
     *     service: class-string,
     *     component: string,
     *     columns: list<array{key: string, label: string}>
     * }>
     */
    public static function definitions(): array
    {
        return [
            'sales' => [
                'title' => 'Ventas',
                'permission' => 'reporte.ventas',
                'service' => SalesReportService::class,
                'component' => 'Analytics/Reports/Sales',
                'columns' => [
                    ['key' => 'numero_venta', 'label' => 'N° venta'],
                    ['key' => 'fecha', 'label' => 'Fecha'],
                    ['key' => 'cliente', 'label' => 'Cliente'],
                    ['key' => 'total', 'label' => 'Total'],
                    ['key' => 'estado', 'label' => 'Estado'],
                ],
            ],
            'debt' => [
                'title' => 'Cuentas por cobrar',
                'permission' => 'reporte.cuentas_por_cobrar',
                'service' => DebtReportService::class,
                'component' => 'Analytics/Reports/Debt',
                'columns' => [
                    ['key' => 'cliente', 'label' => 'Cliente'],
                    ['key' => 'documento', 'label' => 'Documento'],
                    ['key' => 'deuda', 'label' => 'Deuda'],
                    ['key' => 'items', 'label' => 'Ítems'],
                ],
            ],
            'finance' => [
                'title' => 'Financiero',
                'permission' => 'reporte.financiero',
                'service' => FinanceReportService::class,
                'component' => 'Analytics/Reports/Finance',
                'columns' => [
                    ['key' => 'concepto', 'label' => 'Concepto'],
                    ['key' => 'ingresos', 'label' => 'Ingresos'],
                    ['key' => 'egresos', 'label' => 'Egresos'],
                    ['key' => 'neto', 'label' => 'Neto'],
                ],
            ],
            'cash-registers' => [
                'title' => 'Cajas',
                'permission' => 'reporte.cajas',
                'service' => CashRegisterReportService::class,
                'component' => 'Analytics/Reports/ReportPage',
                'columns' => [
                    ['key' => 'caja', 'label' => 'Caja'],
                    ['key' => 'usuario', 'label' => 'Usuario'],
                    ['key' => 'apertura', 'label' => 'Apertura'],
                    ['key' => 'ingresos', 'label' => 'Ingresos'],
                    ['key' => 'estado', 'label' => 'Estado'],
                ],
            ],
            'enrollments' => [
                'title' => 'Matrículas',
                'permission' => 'reporte.matriculas',
                'service' => EnrollmentReportService::class,
                'component' => 'Analytics/Reports/ReportPage',
                'columns' => [
                    ['key' => 'estado', 'label' => 'Estado'],
                    ['key' => 'cantidad', 'label' => 'Cantidad'],
                    ['key' => 'total', 'label' => 'Total'],
                ],
            ],
            'clients' => [
                'title' => 'Clientes',
                'permission' => 'reporte.clientes',
                'service' => ClientReportService::class,
                'component' => 'Analytics/Reports/ReportPage',
                'columns' => [
                    ['key' => 'estado', 'label' => 'Estado'],
                    ['key' => 'cantidad', 'label' => 'Cantidad'],
                ],
            ],
            'products' => [
                'title' => 'Productos y servicios',
                'permission' => 'reporte.productos_servicios',
                'service' => ProductReportService::class,
                'component' => 'Analytics/Reports/ReportPage',
                'columns' => [
                    ['key' => 'nombre', 'label' => 'Producto'],
                    ['key' => 'cantidad', 'label' => 'Cantidad vendida'],
                    ['key' => 'total', 'label' => 'Total'],
                ],
            ],
            'attendance' => [
                'title' => 'Asistencia',
                'permission' => 'reporte.gimnasio',
                'service' => AttendanceReportService::class,
                'component' => 'Analytics/Reports/Attendance',
                'columns' => [
                    ['key' => 'fecha', 'label' => 'Fecha'],
                    ['key' => 'ingresos', 'label' => 'Ingresos'],
                    ['key' => 'en_curso', 'label' => 'En curso'],
                ],
            ],
            'installments' => [
                'title' => 'Cuotas vencidas',
                'permission' => 'reporte.cuotas_vencidas',
                'service' => InstallmentReportService::class,
                'component' => 'Analytics/Reports/ReportPage',
                'columns' => [
                    ['key' => 'cliente', 'label' => 'Cliente'],
                    ['key' => 'cuota', 'label' => 'Cuota'],
                    ['key' => 'vencimiento', 'label' => 'Vencimiento'],
                    ['key' => 'saldo', 'label' => 'Saldo'],
                ],
            ],
            'rentals' => [
                'title' => 'Alquileres',
                'permission' => 'reporte.ver',
                'service' => RentalReportService::class,
                'component' => 'Analytics/Reports/ReportPage',
                'columns' => [
                    ['key' => 'espacio', 'label' => 'Espacio'],
                    ['key' => 'reservas', 'label' => 'Reservas'],
                    ['key' => 'ingresos', 'label' => 'Ingresos'],
                ],
            ],
            'crm' => [
                'title' => 'CRM',
                'permission' => 'reporte.ver',
                'service' => CrmReportService::class,
                'component' => 'Analytics/Reports/ReportPage',
                'columns' => [
                    ['key' => 'etapa', 'label' => 'Etapa'],
                    ['key' => 'leads', 'label' => 'Leads'],
                ],
            ],
        ];
    }

    /**
     * @return array{title: string, permission: string, service: class-string, component: string, columns: list<array{key: string, label: string}>}
     */
    public static function find(string $key): array
    {
        $definitions = self::definitions();

        if (! isset($definitions[$key])) {
            abort(404);
        }

        return $definitions[$key];
    }

    public static function permissionFor(string $key): string
    {
        return self::find($key)['permission'];
    }
}
