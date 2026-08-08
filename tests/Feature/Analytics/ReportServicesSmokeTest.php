<?php

use App\Domains\Analytics\Services\AttendanceReportService;
use App\Domains\Analytics\Services\CashRegisterReportService;
use App\Domains\Analytics\Services\ClientReportService;
use App\Domains\Analytics\Services\CrmReportService;
use App\Domains\Analytics\Services\EnrollmentReportService;
use App\Domains\Analytics\Services\InstallmentReportService;
use App\Domains\Analytics\Services\ProductReportService;
use App\Domains\Analytics\Services\RentalReportService;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->filters = [
        'sucursal_id' => $this->sucursal->id,
        'from' => null,
        'to' => null,
    ];
});

test('report services smoke retornan summary y rows', function (string $serviceClass) {
    $report = app($serviceClass)->report($this->filters);

    expect($report)->toHaveKeys(['summary', 'rows'])
        ->and($report['summary'])->toBeArray()
        ->and($report['rows'])->toBeArray();
})->with([
    CashRegisterReportService::class,
    EnrollmentReportService::class,
    ClientReportService::class,
    ProductReportService::class,
    AttendanceReportService::class,
    InstallmentReportService::class,
    RentalReportService::class,
    CrmReportService::class,
]);
