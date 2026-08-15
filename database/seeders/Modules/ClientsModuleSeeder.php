<?php

namespace Database\Seeders\Modules;

use App\Domains\Catalog\Models\Clase;
use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CollectEnrollmentPaymentAction;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Actions\SyncClienteEstadoAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Models\EnrollmentInstallment;
use App\Domains\Clients\Services\ClienteCodigoGenerator;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Shared\Models\PaymentMethod;
use App\Domains\Shared\Support\Money;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\SeedsEachSucursal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class ClientsModuleSeeder extends Seeder
{
    use SeedsEachSucursal;

    private CreateEnrollmentAction $createEnrollment;

    private CollectEnrollmentPaymentAction $collectPayment;

    private SyncClienteEstadoAction $syncClienteEstado;

    private ClienteCodigoGenerator $codigoGenerator;

    public function run(): void
    {
        $this->createEnrollment = app(CreateEnrollmentAction::class);
        $this->collectPayment = app(CollectEnrollmentPaymentAction::class);
        $this->syncClienteEstado = app(SyncClienteEstadoAction::class);
        $this->codigoGenerator = app(ClienteCodigoGenerator::class);

        $vendedor = User::query()->where('email', 'vendedor@open9.dev')->first();
        $trainer = User::query()->where('email', 'trainer@open9.dev')->first();
        $nutricionista = User::query()->where('email', 'nutricionista@open9.dev')->first();
        $caja = User::query()->where('email', 'caja@open9.dev')->first();
        $cajero = $caja ?? $vendedor;

        if ($cajero) {
            Auth::login($cajero);
        }

        $this->eachSucursal(function ($sucursal) use ($vendedor, $trainer, $nutricionista, $caja, $cajero): void {
            if ($cajero && ! app(CajaService::class)->obtenerCajaAbiertaPorUsuario()) {
                app(CajaService::class)->abrirCaja([
                    'saldo_inicial' => 0,
                    'sucursal_id' => $sucursal->id,
                ]);
            }

            $catalogo = $this->catalogo($sucursal);

            if ($catalogo === null) {
                return;
            }

            [
                'mensual' => $mensual,
                'trimestral' => $trimestral,
                'anual' => $anual,
                'clase' => $clase,
                'pago' => $pago,
            ] = $catalogo;

            $hoy = CarbonImmutable::today();
            $cobradoPor = $caja?->id ?? $vendedor?->id;

            $ana = $this->cliente($sucursal, '001', 'Ana', 'Torres', 'ana.torres.demo@open9.dev', $vendedor, $trainer, $nutricionista);
            $this->contadoPagado($ana, $mensual, $hoy->startOfMonth(), $pago, $cobradoPor, 'Demo: contado pagado, sin deuda.');

            $luis = $this->cliente($sucursal, '002', 'Luis', 'Ramírez', 'luis.ramirez.demo@open9.dev', $vendedor, $trainer, $nutricionista);
            $this->contadoPagado($luis, $mensual, $hoy->startOfMonth(), $pago, $cobradoPor, 'Demo: contado pagado, plan vigente.');

            $this->cliente($sucursal, '003', 'Sofía', 'Vega', 'sofia.vega.demo@open9.dev', $vendedor, $trainer, $nutricionista);

            $marco = $this->cliente($sucursal, '004', 'Marco', 'Ríos', 'marco.rios.demo@open9.dev', $vendedor, $trainer, $nutricionista);
            $this->contadoConDeuda($marco, $mensual, $hoy->subDays(5), $vendedor?->id, 'Demo: contado con deuda total.');

            $elena = $this->cliente($sucursal, '005', 'Elena', 'Castro', 'elena.castro.demo@open9.dev', $vendedor, $trainer, $nutricionista);
            $this->cuotasVencidasSinPagar($elena, $trimestral, $hoy->subDays(75), $vendedor?->id, 'Demo: cuotas vencidas sin pagar.');

            $diego = $this->cliente($sucursal, '006', 'Diego', 'Paredes', 'diego.paredes.demo@open9.dev', $vendedor, $trainer, $nutricionista);
            $this->cuotasPagadasYVencidas($diego, $anual, $hoy->subMonths(2), $pago, $cobradoPor, $vendedor?->id, 'Demo: una cuota pagada y otra vencida.');

            $valeria = $this->cliente($sucursal, '007', 'Valeria', 'Soto', 'valeria.soto.demo@open9.dev', $vendedor, $trainer, $nutricionista);
            $this->cuotasTodasPagadas($valeria, $mensual, $hoy->startOfMonth(), $pago, $cobradoPor, $vendedor?->id, 'Demo: cuotas al día, sin deuda.');

            $camila = $this->cliente($sucursal, '008', 'Camila', 'Núñez', 'camila.nunez.demo@open9.dev', $vendedor, $trainer, $nutricionista);
            $this->cuotaParcial($camila, $trimestral, $hoy->subDays(20), $pago, $cobradoPor, $vendedor?->id, 'Demo: primera cuota parcial.');

            $roberto = $this->cliente($sucursal, '009', 'Roberto', 'Díaz', 'roberto.diaz.demo@open9.dev', $vendedor, $trainer, $nutricionista);
            $this->membresiaVencidaConDeuda($roberto, $mensual, $hoy->subDays(45), $vendedor?->id, 'Demo: membresía vencida con saldo.');

            $patricia = $this->cliente($sucursal, '010', 'Patricia', 'León', 'patricia.leon.demo@open9.dev', $vendedor, $trainer, $nutricionista);
            $this->congeladaYActiva($patricia, $mensual, $trimestral, $hoy, $pago, $cobradoPor, $vendedor?->id);

            $jorge = $this->cliente($sucursal, '011', 'Jorge', 'Medina', 'jorge.medina.demo@open9.dev', $vendedor, $trainer, $nutricionista);
            $this->clasePagada($jorge, $clase, $hoy, $pago, $cobradoPor, $vendedor?->id, 'Demo: clase pagada, sin deuda.');

            $lucia = $this->cliente($sucursal, '012', 'Lucía', 'Herrera', 'lucia.herrera.demo@open9.dev', $vendedor, $trainer, $nutricionista);
            $this->claseConDeuda($lucia, $clase, $hoy, $vendedor?->id, 'Demo: clase con saldo pendiente.');

            $andres = $this->cliente($sucursal, '013', 'Andrés', 'Peña', 'andres.pena.demo@open9.dev', $vendedor, $trainer, $nutricionista);
            if ($andres->enrollments()->doesntExist()) {
                $andres->update(['estado' => 'inactivo']);
            }

            $monica = $this->cliente($sucursal, '014', 'Mónica', 'Salazar', 'monica.salazar.demo@open9.dev', $vendedor, $trainer, $nutricionista);
            $this->contadoPagado($monica, $mensual, $hoy->subDays(23), $pago, $cobradoPor, 'Demo: plan por vencer, sin deuda.');
        });

        Auth::logout();
    }

    /**
     * @return array{mensual: Membresia, trimestral: Membresia, anual: Membresia, clase: Clase, pago: PaymentMethod}|null
     */
    private function catalogo(object $sucursal): ?array
    {
        $mensual = Membresia::query()
            ->where('sucursal_id', $sucursal->id)
            ->where('nombre', 'Mensual')
            ->first();
        $trimestral = Membresia::query()
            ->where('sucursal_id', $sucursal->id)
            ->where('nombre', 'Trimestral')
            ->first();
        $anual = Membresia::query()
            ->where('sucursal_id', $sucursal->id)
            ->where('nombre', 'Anual')
            ->first();
        $clase = Clase::query()
            ->where('sucursal_id', $sucursal->id)
            ->where('nombre', 'Yoga matutino')
            ->first();
        $pago = PaymentMethod::query()
            ->where('sucursal_id', $sucursal->id)
            ->where('codigo', 'efectivo')
            ->first();

        if ($mensual === null || $trimestral === null || $anual === null || $clase === null || $pago === null) {
            return null;
        }

        return compact('mensual', 'trimestral', 'anual', 'clase', 'pago');
    }

    private function cliente(
        object $sucursal,
        string $suffix,
        string $nombres,
        string $apellidos,
        string $email,
        ?User $vendedor,
        ?User $trainer,
        ?User $nutricionista,
    ): Cliente {
        $cliente = Cliente::query()->firstOrCreate(
            [
                'sucursal_id' => $sucursal->id,
                'numero_documento' => 'CLI-'.$sucursal->codigo.'-'.$suffix,
            ],
            [
                'tipo_documento' => 'dni',
                'codigo_cliente' => $this->codigoGenerator->generate(),
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'email' => $email,
                'telefono' => '999000'.$suffix,
                'estado' => 'activo',
                'origen' => 'demo',
                'vendedor_id' => $vendedor?->id,
                'trainer_id' => $trainer?->id,
                'nutricionista_id' => $nutricionista?->id,
            ],
        );

        if ($cliente->vendedor_id === null && $vendedor !== null) {
            $cliente->update([
                'vendedor_id' => $vendedor->id,
                'trainer_id' => $trainer?->id,
                'nutricionista_id' => $nutricionista?->id,
            ]);
        }

        return $cliente;
    }

    private function contadoPagado(
        Cliente $cliente,
        Membresia $membresia,
        CarbonImmutable $inicio,
        PaymentMethod $pago,
        ?int $userId,
        string $notas,
    ): void {
        $enrollment = $this->matricularSiFalta($cliente, [
            'plan_type' => 'membresia',
            'membresia_id' => $membresia->id,
            'fecha_inicio' => $inicio->toDateString(),
            'modalidad_pago' => 'contado',
            'vendido_por' => $cliente->vendedor_id,
            'notas' => $notas,
        ]);

        if ($enrollment !== null) {
            $this->cobrarSaldo($enrollment, $pago, $userId);
        }
    }

    private function contadoConDeuda(
        Cliente $cliente,
        Membresia $membresia,
        CarbonImmutable $inicio,
        ?int $vendedorId,
        string $notas,
    ): void {
        $enrollment = $this->matricularSiFalta($cliente, [
            'plan_type' => 'membresia',
            'membresia_id' => $membresia->id,
            'fecha_inicio' => $inicio->toDateString(),
            'modalidad_pago' => 'contado',
            'vendido_por' => $vendedorId,
            'notas' => $notas,
        ]);

        if ($enrollment !== null) {
            $this->syncClienteEstado->execute($cliente);
        }
    }

    private function cuotasVencidasSinPagar(
        Cliente $cliente,
        Membresia $membresia,
        CarbonImmutable $inicio,
        ?int $vendedorId,
        string $notas,
    ): void {
        $enrollment = $this->matricularSiFalta($cliente, [
            'plan_type' => 'membresia',
            'membresia_id' => $membresia->id,
            'fecha_inicio' => $inicio->toDateString(),
            'modalidad_pago' => 'cuotas',
            'numero_cuotas' => 3,
            'vendido_por' => $vendedorId,
            'notas' => $notas,
        ]);

        if ($enrollment !== null) {
            $this->syncClienteEstado->execute($cliente);
        }
    }

    private function cuotasPagadasYVencidas(
        Cliente $cliente,
        Membresia $membresia,
        CarbonImmutable $inicio,
        PaymentMethod $pago,
        ?int $userId,
        ?int $vendedorId,
        string $notas,
    ): void {
        $enrollment = $this->matricularSiFalta($cliente, [
            'plan_type' => 'membresia',
            'membresia_id' => $membresia->id,
            'fecha_inicio' => $inicio->toDateString(),
            'modalidad_pago' => 'cuotas',
            'numero_cuotas' => 4,
            'vendido_por' => $vendedorId,
            'notas' => $notas,
        ]);

        if ($enrollment === null) {
            return;
        }

        $primera = $this->cuota($enrollment, 1);

        if ($primera !== null) {
            $this->cobrarCuota($enrollment, $primera, $primera->saldo_pendiente, $pago, $userId);
        }

        $this->syncClienteEstado->execute($cliente->fresh());
    }

    private function cuotasTodasPagadas(
        Cliente $cliente,
        Membresia $membresia,
        CarbonImmutable $inicio,
        PaymentMethod $pago,
        ?int $userId,
        ?int $vendedorId,
        string $notas,
    ): void {
        $enrollment = $this->matricularSiFalta($cliente, [
            'plan_type' => 'membresia',
            'membresia_id' => $membresia->id,
            'fecha_inicio' => $inicio->toDateString(),
            'modalidad_pago' => 'cuotas',
            'numero_cuotas' => 2,
            'vendido_por' => $vendedorId,
            'notas' => $notas,
        ]);

        if ($enrollment !== null) {
            $this->cobrarTodasLasCuotas($enrollment, $pago, $userId);
        }
    }

    private function cuotaParcial(
        Cliente $cliente,
        Membresia $membresia,
        CarbonImmutable $inicio,
        PaymentMethod $pago,
        ?int $userId,
        ?int $vendedorId,
        string $notas,
    ): void {
        $enrollment = $this->matricularSiFalta($cliente, [
            'plan_type' => 'membresia',
            'membresia_id' => $membresia->id,
            'fecha_inicio' => $inicio->toDateString(),
            'modalidad_pago' => 'cuotas',
            'numero_cuotas' => 3,
            'vendido_por' => $vendedorId,
            'notas' => $notas,
        ]);

        if ($enrollment === null) {
            return;
        }

        $primera = $this->cuota($enrollment, 1);

        if ($primera !== null) {
            $mitad = Money::round(((float) $primera->monto) / 2);
            $this->cobrarCuota($enrollment, $primera, $mitad, $pago, $userId);
        }

        $this->syncClienteEstado->execute($cliente->fresh());
    }

    private function membresiaVencidaConDeuda(
        Cliente $cliente,
        Membresia $membresia,
        CarbonImmutable $inicio,
        ?int $vendedorId,
        string $notas,
    ): void {
        $enrollment = $this->matricularSiFalta($cliente, [
            'plan_type' => 'membresia',
            'membresia_id' => $membresia->id,
            'fecha_inicio' => $inicio->toDateString(),
            'modalidad_pago' => 'contado',
            'vendido_por' => $vendedorId,
            'notas' => $notas,
        ]);

        if ($enrollment !== null) {
            $this->syncClienteEstado->execute($cliente);
        }
    }

    private function congeladaYActiva(
        Cliente $cliente,
        Membresia $mensual,
        Membresia $trimestral,
        CarbonImmutable $hoy,
        PaymentMethod $pago,
        ?int $userId,
        ?int $vendedorId,
    ): void {
        if ($cliente->enrollments()->exists()) {
            return;
        }

        $anterior = $this->createEnrollment->execute([
            'sucursal_id' => $cliente->sucursal_id,
            'cliente_id' => $cliente->id,
            'plan_type' => 'membresia',
            'membresia_id' => $mensual->id,
            'fecha_inicio' => $hoy->subDays(10)->toDateString(),
            'modalidad_pago' => 'contado',
            'estado' => 'activo',
            'vendido_por' => $vendedorId,
            'notas' => 'Demo: membresía anterior, se congela al matricular otra.',
        ]);

        $this->cobrarSaldo($anterior, $pago, $userId);

        $nueva = $this->createEnrollment->execute([
            'sucursal_id' => $cliente->sucursal_id,
            'cliente_id' => $cliente->id,
            'plan_type' => 'membresia',
            'membresia_id' => $trimestral->id,
            'fecha_inicio' => $hoy->toDateString(),
            'modalidad_pago' => 'contado',
            'estado' => 'activo',
            'vendido_por' => $vendedorId,
            'notas' => 'Demo: membresía activa tras congelar la anterior.',
        ]);

        $this->cobrarSaldo($nueva, $pago, $userId);
    }

    private function clasePagada(
        Cliente $cliente,
        Clase $clase,
        CarbonImmutable $inicio,
        PaymentMethod $pago,
        ?int $userId,
        ?int $vendedorId,
        string $notas,
    ): void {
        $enrollment = $this->matricularSiFalta($cliente, [
            'plan_type' => 'clase',
            'clase_id' => $clase->id,
            'fecha_inicio' => $inicio->toDateString(),
            'modalidad_pago' => 'contado',
            'vendido_por' => $vendedorId,
            'notas' => $notas,
        ]);

        if ($enrollment !== null) {
            $this->cobrarSaldo($enrollment, $pago, $userId);
        }
    }

    private function claseConDeuda(
        Cliente $cliente,
        Clase $clase,
        CarbonImmutable $inicio,
        ?int $vendedorId,
        string $notas,
    ): void {
        $enrollment = $this->matricularSiFalta($cliente, [
            'plan_type' => 'clase',
            'clase_id' => $clase->id,
            'fecha_inicio' => $inicio->toDateString(),
            'modalidad_pago' => 'contado',
            'vendido_por' => $vendedorId,
            'notas' => $notas,
        ]);

        if ($enrollment !== null) {
            $this->syncClienteEstado->execute($cliente);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function matricularSiFalta(Cliente $cliente, array $data): ?Enrollment
    {
        if ($cliente->enrollments()->exists()) {
            return null;
        }

        return $this->createEnrollment->execute([
            'sucursal_id' => $cliente->sucursal_id,
            'cliente_id' => $cliente->id,
            'estado' => 'activo',
            ...$data,
        ]);
    }

    private function cobrarSaldo(Enrollment $enrollment, PaymentMethod $pago, ?int $userId): void
    {
        $enrollment->refresh();

        if ((float) $enrollment->saldo_pendiente <= 0) {
            return;
        }

        $this->collectPayment->execute($enrollment, [
            'monto' => $enrollment->saldo_pendiente,
            'payment_method_id' => $pago->id,
            'user_id' => $userId,
            'paid_at' => $enrollment->fecha_inicio?->toDateString() ?? now(),
        ]);
    }

    private function cobrarTodasLasCuotas(Enrollment $enrollment, PaymentMethod $pago, ?int $userId): void
    {
        $cuotas = $enrollment->fresh(['installmentPlan.installments'])
            ?->installmentPlan
            ?->installments
            ?->sortBy('numero') ?? collect();

        foreach ($cuotas as $cuota) {
            if ((float) $cuota->saldo_pendiente <= 0) {
                continue;
            }

            $this->cobrarCuota($enrollment->fresh(), $cuota, $cuota->saldo_pendiente, $pago, $userId);
        }
    }

    private function cobrarCuota(
        Enrollment $enrollment,
        EnrollmentInstallment $cuota,
        string $monto,
        PaymentMethod $pago,
        ?int $userId,
    ): void {
        $this->collectPayment->execute($enrollment->fresh(), [
            'monto' => $monto,
            'installment_id' => $cuota->id,
            'payment_method_id' => $pago->id,
            'user_id' => $userId,
            'paid_at' => $cuota->fecha_vencimiento?->toDateString() ?? now(),
        ]);
    }

    private function cuota(Enrollment $enrollment, int $numero): ?EnrollmentInstallment
    {
        return $enrollment->fresh(['installmentPlan.installments'])
            ?->installmentPlan
            ?->installments
            ?->firstWhere('numero', $numero);
    }
}
