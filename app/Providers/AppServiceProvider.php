<?php

namespace App\Providers;

use App\Domains\Analytics\AnalyticsGate;
use App\Domains\Analytics\Policies\AnalyticsPolicy;
use App\Domains\BioTime\BioTimeGate;
use App\Domains\BioTime\Policies\BioTimePolicy;
use App\Domains\Catalog\Models\Clase;
use App\Domains\Catalog\Models\Membresia;
use App\Domains\Catalog\Policies\CategoriaProductoPolicy;
use App\Domains\Catalog\Policies\ClasePolicy;
use App\Domains\Catalog\Policies\MembresiaPolicy;
use App\Domains\Catalog\Policies\ProductPolicy;
use App\Domains\Catalog\Policies\ServicioPolicy;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Policies\ClientePolicy;
use App\Domains\Clients\Policies\EnrollmentPolicy;
use App\Domains\Crm\Contracts\MessagingGateway;
use App\Domains\Crm\Gateways\MockMessagingGateway;
use App\Domains\Crm\Gateways\TwilioMessagingGateway;
use App\Domains\Crm\Models\Campaign;
use App\Domains\Crm\Models\CrmMessage;
use App\Domains\Crm\Models\CrmTask;
use App\Domains\Crm\Models\Lead;
use App\Domains\Crm\Policies\CampaignPolicy;
use App\Domains\Crm\Policies\CrmMessagePolicy;
use App\Domains\Crm\Policies\CrmTaskPolicy;
use App\Domains\Crm\Policies\LeadPolicy;
use App\Domains\Hr\Models\Empleado;
use App\Domains\Hr\Models\EmpleadoAsistencia;
use App\Domains\Hr\Policies\EmpleadoAsistenciaPolicy;
use App\Domains\Hr\Policies\EmpleadoPolicy;
use App\Domains\Identity\Policies\RolePolicy;
use App\Domains\Identity\Policies\UserPolicy;
use App\Domains\Identity\Support\PermissionCatalog;
use App\Domains\Operations\Models\Asistencia;
use App\Domains\Operations\Models\Caja;
use App\Domains\Operations\Models\CategoriaProducto;
use App\Domains\Operations\Models\ClientDebt;
use App\Domains\Operations\Models\DiscountCoupon;
use App\Domains\Operations\Models\Producto;
use App\Domains\Operations\Models\Servicio;
use App\Domains\Operations\Models\Venta;
use App\Domains\Operations\Policies\AsistenciaPolicy;
use App\Domains\Operations\Policies\CajaPolicy;
use App\Domains\Operations\Policies\ClientDebtPolicy;
use App\Domains\Operations\Policies\DiscountCouponPolicy;
use App\Domains\Operations\Policies\VentaPolicy;
use App\Domains\Rentals\Policies\RentalPolicy;
use App\Domains\Rentals\RentalGate;
use App\Domains\Shared\Models\ComprobanteConfig;
use App\Domains\Shared\Models\Empresa;
use App\Domains\Shared\Models\PaymentMethod;
use App\Domains\Shared\Policies\ComprobanteConfigPolicy;
use App\Domains\Shared\Policies\EmpresaPolicy;
use App\Domains\Shared\Policies\PaymentMethodPolicy;
use App\Domains\Wellness\NutritionGate;
use App\Domains\Wellness\Policies\NutritionPolicy;
use App\Domains\Wellness\Policies\TrainingPolicy;
use App\Domains\Wellness\TrainingGate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MessagingGateway::class, function () {
            return match (config('crm.messaging.driver', 'mock')) {
                'twilio' => $this->app->make(TwilioMessagingGateway::class),
                default => $this->app->make(MockMessagingGateway::class),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->registerPolicies();
        $this->configureRateLimiting();

        Gate::before(function ($user, $ability) {
            return method_exists($user, 'hasRole')
                && $user->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME)
                ? true
                : null;
        });
    }

    protected function registerPolicies(): void
    {
        Gate::policy(AnalyticsGate::class, AnalyticsPolicy::class);
        Gate::policy(BioTimeGate::class, BioTimePolicy::class);
        Gate::policy(Cliente::class, ClientePolicy::class);
        Gate::policy(Enrollment::class, EnrollmentPolicy::class);
        Gate::policy(Membresia::class, MembresiaPolicy::class);
        Gate::policy(Clase::class, ClasePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Empleado::class, EmpleadoPolicy::class);
        Gate::policy(EmpleadoAsistencia::class, EmpleadoAsistenciaPolicy::class);
        Gate::policy(Producto::class, ProductPolicy::class);
        Gate::policy(CategoriaProducto::class, CategoriaProductoPolicy::class);
        Gate::policy(Servicio::class, ServicioPolicy::class);
        Gate::policy(PaymentMethod::class, PaymentMethodPolicy::class);
        Gate::policy(Empresa::class, EmpresaPolicy::class);
        Gate::policy(ComprobanteConfig::class, ComprobanteConfigPolicy::class);
        Gate::policy(Caja::class, CajaPolicy::class);
        Gate::policy(Asistencia::class, AsistenciaPolicy::class);
        Gate::policy(ClientDebt::class, ClientDebtPolicy::class);
        Gate::policy(DiscountCoupon::class, DiscountCouponPolicy::class);
        Gate::policy(Venta::class, VentaPolicy::class);
        Gate::policy(Lead::class, LeadPolicy::class);
        Gate::policy(CrmTask::class, CrmTaskPolicy::class);
        Gate::policy(Campaign::class, CampaignPolicy::class);
        Gate::policy(CrmMessage::class, CrmMessagePolicy::class);
        Gate::policy(NutritionGate::class, NutritionPolicy::class);
        Gate::policy(TrainingGate::class, TrainingPolicy::class);
        Gate::policy(RentalGate::class, RentalPolicy::class);
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('biotime-sync', function (Request $request) {
            $key = $request->bearerToken() ?: $request->header('X-BioTime-Secret') ?: $request->ip();

            return Limit::perMinute(120)->by(sha1((string) $key));
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
