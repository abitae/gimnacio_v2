<?php

use App\Domains\Analytics\Http\Controllers\AnalyticsReportController;
use App\Domains\BioTime\Http\Controllers\BioTimeDashboardController;
use App\Domains\BioTime\Http\Controllers\BioTimeHistoryController;
use App\Domains\BioTime\Http\Controllers\BioTimeMappingController;
use App\Domains\Catalog\Http\Controllers\CategoryController;
use App\Domains\Catalog\Http\Controllers\ClaseController;
use App\Domains\Catalog\Http\Controllers\MembresiaController;
use App\Domains\Catalog\Http\Controllers\ProductController;
use App\Domains\Catalog\Http\Controllers\ServiceController;
use App\Domains\Clients\Http\Controllers\ClienteController;
use App\Domains\Clients\Http\Controllers\EnrollmentController;
use App\Domains\Crm\Http\Controllers\CampaignController;
use App\Domains\Crm\Http\Controllers\LeadController;
use App\Domains\Crm\Http\Controllers\MessageController;
use App\Domains\Crm\Http\Controllers\PipelineController;
use App\Domains\Crm\Http\Controllers\RetentionController;
use App\Domains\Crm\Http\Controllers\TaskController;
use App\Domains\Hr\Http\Controllers\EmployeeController;
use App\Domains\Hr\Http\Controllers\StaffAttendanceController;
use App\Domains\Hr\Http\Controllers\StaffController;
use App\Domains\Identity\Http\Controllers\AdminDashboardController;
use App\Domains\Identity\Http\Controllers\RoleController;
use App\Domains\Identity\Http\Controllers\UserController;
use App\Domains\Operations\Http\Controllers\CajaController;
use App\Domains\Operations\Http\Controllers\CheckingController;
use App\Domains\Operations\Http\Controllers\CouponController;
use App\Domains\Operations\Http\Controllers\CxcController;
use App\Domains\Operations\Http\Controllers\PosController;
use App\Domains\Rentals\Http\Controllers\CalendarController;
use App\Domains\Rentals\Http\Controllers\RentalController;
use App\Domains\Rentals\Http\Controllers\RentalIncomeController;
use App\Domains\Rentals\Http\Controllers\SpaceController;
use App\Domains\Rentals\Http\Controllers\TodayBoardController;
use App\Domains\Shared\Http\Controllers\CompanyController;
use App\Domains\Shared\Http\Controllers\PaymentMethodController;
use App\Domains\Wellness\Http\Controllers\ClientRoutineController;
use App\Domains\Wellness\Http\Controllers\ExerciseController;
use App\Domains\Wellness\Http\Controllers\NutritionCalendarController;
use App\Domains\Wellness\Http\Controllers\NutritionEvaluationController;
use App\Domains\Wellness\Http\Controllers\NutritionGoalController;
use App\Domains\Wellness\Http\Controllers\RoutineTemplateController;
use App\Domains\Wellness\Http\Controllers\TrainingProgressController;
use App\Domains\Wellness\Http\Controllers\WorkoutController;
use App\Http\Controllers\Sucursal\SelectSucursalController;
use Illuminate\Support\Facades\Route;

// Laravel Boost registra POST /_boost/browser-logs para telemetría del navegador.
// Si alguien abre esa URL con GET (p. ej. desde la consola), evitamos la página 405 de Symfony.
Route::get('/_boost/browser-logs', fn () => redirect()->route('home'));

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('seleccionar-sucursal', [SelectSucursalController::class, 'show'])
        ->name('sucursal.select');
    Route::post('seleccionar-sucursal', [SelectSucursalController::class, 'store'])
        ->name('sucursal.set');

    Route::middleware(['sucursal.context'])->group(function () {
        Route::inertia('dashboard', 'Dashboard')->name('dashboard');

        Route::prefix('analitica')->name('analytics.')->group(function () {
            Route::get('/', [AnalyticsReportController::class, 'hub'])->name('hub');
            Route::get('/reportes/{report}', [AnalyticsReportController::class, 'show'])->name('reports.show');
            Route::get('/reportes/{report}/exportar', [AnalyticsReportController::class, 'export'])->name('reports.export');
        });

        Route::prefix('clientes')->name('clients.')->group(function () {
            Route::get('/', [ClienteController::class, 'index'])->name('index');
            Route::post('/listado', [ClienteController::class, 'updateListState'])->name('index.listado');
            Route::get('/perfil', [ClienteController::class, 'perfil'])->name('perfil');
            Route::get('/crear', [ClienteController::class, 'create'])->name('create');
            Route::post('/', [ClienteController::class, 'store'])->name('store');
            Route::get('/{cliente}', [ClienteController::class, 'show'])->whereNumber('cliente')->name('show');
            Route::post('/{cliente}/notas', [ClienteController::class, 'storeNota'])->whereNumber('cliente')->name('notas.store');
            Route::get('/{cliente}/editar', [ClienteController::class, 'edit'])->name('edit');
            Route::put('/{cliente}', [ClienteController::class, 'update'])->name('update');
        });

        Route::prefix('catalogo/membresias')->name('catalog.membresias.')->group(function () {
            Route::get('/', [MembresiaController::class, 'index'])->name('index');
            Route::get('/crear', [MembresiaController::class, 'create'])->name('create');
            Route::post('/', [MembresiaController::class, 'store'])->name('store');
            Route::get('/{membresia}/editar', [MembresiaController::class, 'edit'])->name('edit');
            Route::put('/{membresia}', [MembresiaController::class, 'update'])->name('update');
            Route::delete('/{membresia}', [MembresiaController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('catalogo/clases')->name('catalog.clases.')->group(function () {
            Route::get('/', [ClaseController::class, 'index'])->name('index');
            Route::get('/crear', [ClaseController::class, 'create'])->name('create');
            Route::post('/', [ClaseController::class, 'store'])->name('store');
            Route::get('/{clase}/editar', [ClaseController::class, 'edit'])->name('edit');
            Route::put('/{clase}', [ClaseController::class, 'update'])->name('update');
            Route::delete('/{clase}', [ClaseController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('matriculas')->name('enrollments.')->group(function () {
            Route::get('/', [EnrollmentController::class, 'index'])->name('index');
            Route::get('/crear', [EnrollmentController::class, 'create'])->name('create');
            Route::post('/', [EnrollmentController::class, 'store'])->name('store');
            Route::get('/{enrollment}', [EnrollmentController::class, 'show'])->name('show');
            Route::post('/{enrollment}/cobrar', [EnrollmentController::class, 'collectPayment'])->name('collect-payment');
        });

        Route::prefix('operaciones/caja')->name('operations.caja.')->group(function () {
            Route::get('/', [CajaController::class, 'index'])->name('index');
            Route::post('/abrir', [CajaController::class, 'open'])->name('open');
            Route::get('/pagos/{pago}/ticket', [CajaController::class, 'showPagoTicket'])->name('pagos.ticket');
            Route::post('/{caja}/cerrar', [CajaController::class, 'close'])->name('close');
            Route::post('/{caja}/movimientos', [CajaController::class, 'storeMovement'])->name('movements.store');
        });

        Route::prefix('operaciones/pos')->name('operations.pos.')->group(function () {
            Route::get('/', [PosController::class, 'index'])->name('index');
            Route::get('/buscar', [PosController::class, 'search'])->name('search');
            Route::post('/totales', [PosController::class, 'calculateTotals'])->name('totals');
            Route::post('/vender', [PosController::class, 'completeSale'])->name('complete');
            Route::get('/ventas/{venta}/ticket', [PosController::class, 'showTicket'])->name('ticket');
        });

        Route::prefix('operaciones/checking')->name('operations.checking.')->group(function () {
            Route::get('/', [CheckingController::class, 'index'])->name('index');
            Route::get('/buscar', [CheckingController::class, 'search'])->name('search');
            Route::post('/ingreso', [CheckingController::class, 'checkIn'])->name('check-in');
            Route::post('/{asistencia}/salida', [CheckingController::class, 'checkOut'])->name('check-out');
        });

        Route::prefix('operaciones/personal/asistencia')->name('operations.staff-attendance.')->group(function () {
            Route::get('/', [StaffAttendanceController::class, 'index'])->name('index');
            Route::get('/buscar', [StaffAttendanceController::class, 'search'])->name('search');
            Route::get('/reporte', [StaffAttendanceController::class, 'report'])->name('report');
            Route::post('/ingreso', [StaffAttendanceController::class, 'checkIn'])->name('check-in');
            Route::post('/{asistencia}/salida', [StaffAttendanceController::class, 'checkOut'])->name('check-out');
        });

        Route::prefix('operaciones/cxc')->name('operations.cxc.')->group(function () {
            Route::get('/', [CxcController::class, 'index'])->name('index');
            Route::post('/cobrar', [CxcController::class, 'collect'])->name('collect');
        });

        Route::prefix('operaciones/cupones')->name('operations.coupons.')->group(function () {
            Route::get('/', [CouponController::class, 'index'])->name('index');
            Route::post('/', [CouponController::class, 'store'])->name('store');
            Route::put('/{coupon}', [CouponController::class, 'update'])->name('update');
            Route::delete('/{coupon}', [CouponController::class, 'destroy'])->name('destroy');
            Route::post('/validar', [CouponController::class, 'validateCoupon'])->name('validate');
        });

        Route::get('admin', [AdminDashboardController::class, 'index'])
            ->name('admin.hub');

        Route::prefix('admin/personal')->name('admin.staff.')->group(function () {
            Route::get('/', [StaffController::class, 'index'])->name('index');
            Route::post('/empleados', [StaffController::class, 'storeEmpleado'])->name('employees.store');
            Route::put('/empleados/{empleado}', [StaffController::class, 'updateEmpleado'])->name('employees.update');
            Route::delete('/empleados/{empleado}', [StaffController::class, 'destroyEmpleado'])->name('employees.destroy');
            Route::post('/usuarios', [StaffController::class, 'storeUser'])->name('users.store');
            Route::put('/usuarios/{user}', [StaffController::class, 'updateUser'])->name('users.update');
            Route::delete('/usuarios/{user}', [StaffController::class, 'destroyUser'])->name('users.destroy');
        });

        Route::prefix('admin/usuarios')->name('admin.users.')->group(function () {
            Route::get('/', fn () => redirect()->route('admin.staff.index'))->name('index');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('admin/roles')->name('admin.roles.')->group(function () {
            Route::get('/', [RoleController::class, 'index'])->name('index');
            Route::put('/{role}', [RoleController::class, 'update'])->name('update');
        });

        Route::prefix('admin/empleados')->name('admin.employees.')->group(function () {
            Route::get('/', [EmployeeController::class, 'index'])->name('index');
            Route::post('/', [EmployeeController::class, 'store'])->name('store');
            Route::put('/{empleado}', [EmployeeController::class, 'update'])->name('update');
            Route::delete('/{empleado}', [EmployeeController::class, 'destroy'])->name('destroy');
            Route::post('/asistencia/entrada', [EmployeeController::class, 'checkIn'])->name('attendance.check-in');
            Route::post('/asistencia/{asistencia}/salida', [EmployeeController::class, 'checkOut'])->name('attendance.check-out');
        });

        Route::prefix('admin/empresa')->name('admin.company.')->group(function () {
            Route::get('/', [CompanyController::class, 'index'])->name('index');
            Route::put('/{empresa}', [CompanyController::class, 'updateEmpresa'])->name('update');
            Route::post('/sucursales', [CompanyController::class, 'storeSucursal'])->name('sucursales.store');
            Route::put('/sucursales/{sucursal}', [CompanyController::class, 'updateSucursal'])->name('sucursales.update');
            Route::post('/comprobantes', [CompanyController::class, 'storeComprobanteConfig'])->name('comprobantes.store');
            Route::put('/comprobantes/{comprobanteConfig}', [CompanyController::class, 'updateComprobanteConfig'])->name('comprobantes.update');
        });

        Route::prefix('admin/metodos-pago')->name('admin.payment-methods.')->group(function () {
            Route::get('/', [PaymentMethodController::class, 'index'])->name('index');
            Route::post('/', [PaymentMethodController::class, 'store'])->name('store');
            Route::put('/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('update');
            Route::delete('/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('catalogo/productos')->name('catalog.products.')->group(function () {
            Route::get('/', [ProductController::class, 'index'])->name('index');
            Route::post('/', [ProductController::class, 'store'])->name('store');
            Route::put('/{producto}', [ProductController::class, 'update'])->name('update');
            Route::delete('/{producto}', [ProductController::class, 'destroy'])->name('destroy');
            Route::post('/{producto}/stock', [ProductController::class, 'adjustStock'])->name('stock');
        });

        Route::prefix('catalogo/categorias')->name('catalog.categories.')->group(function () {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::post('/', [CategoryController::class, 'store'])->name('store');
            Route::put('/{categoria}', [CategoryController::class, 'update'])->name('update');
            Route::delete('/{categoria}', [CategoryController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('biotime')->name('biotime.')->group(function () {
            Route::get('/', [BioTimeDashboardController::class, 'index'])->name('dashboard');
            Route::put('/sedes/{sucursal}', [BioTimeDashboardController::class, 'updateSetting'])->name('settings.update');
            Route::post('/sedes/{sucursal}/token', [BioTimeDashboardController::class, 'regenerateToken'])->name('settings.token');
            Route::post('/sedes/{sucursal}/reconcile', [BioTimeDashboardController::class, 'reconcile'])->name('reconcile');
            Route::get('/mapeos', [BioTimeMappingController::class, 'index'])->name('mappings');
            Route::put('/dispositivos/{device}', [BioTimeMappingController::class, 'updateDevice'])->name('devices.update');
            Route::post('/mapeos', [BioTimeMappingController::class, 'updateMapping'])->name('mappings.update');
            Route::get('/historial', [BioTimeHistoryController::class, 'index'])->name('history');
        });

        Route::prefix('catalogo/servicios')->name('catalog.services.')->group(function () {
            Route::get('/', [ServiceController::class, 'index'])->name('index');
            Route::post('/', [ServiceController::class, 'store'])->name('store');
            Route::put('/{servicio}', [ServiceController::class, 'update'])->name('update');
            Route::delete('/{servicio}', [ServiceController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('bienestar')->name('wellness.')->group(function () {
            Route::prefix('nutricion')->name('nutrition.')->group(function () {
                Route::get('/evaluaciones', [NutritionEvaluationController::class, 'index'])->name('evaluations.index');
                Route::post('/evaluaciones', [NutritionEvaluationController::class, 'store'])->name('evaluations.store');
                Route::get('/objetivos', [NutritionGoalController::class, 'index'])->name('goals.index');
                Route::post('/objetivos', [NutritionGoalController::class, 'store'])->name('goals.store');
                Route::post('/objetivos/{goal}/progreso', [NutritionGoalController::class, 'storeProgress'])->name('goals.progress');
                Route::get('/calendario', [NutritionCalendarController::class, 'index'])->name('calendar.index');
                Route::post('/calendario', [NutritionCalendarController::class, 'store'])->name('calendar.store');
            });

            Route::prefix('entrenamiento')->name('training.')->group(function () {
                Route::get('/ejercicios', [ExerciseController::class, 'index'])->name('exercises.index');
                Route::post('/ejercicios', [ExerciseController::class, 'store'])->name('exercises.store');
                Route::put('/ejercicios/{exercise}', [ExerciseController::class, 'update'])->name('exercises.update');
                Route::get('/plantillas', [RoutineTemplateController::class, 'index'])->name('templates.index');
                Route::post('/plantillas', [RoutineTemplateController::class, 'store'])->name('templates.store');
                Route::get('/rutinas-cliente', [ClientRoutineController::class, 'index'])->name('client-routines.index');
                Route::post('/rutinas-cliente', [ClientRoutineController::class, 'store'])->name('client-routines.store');
                Route::get('/sesiones', [WorkoutController::class, 'index'])->name('workouts.index');
                Route::post('/sesiones', [WorkoutController::class, 'store'])->name('workouts.store');
                Route::get('/progreso', [TrainingProgressController::class, 'index'])->name('progress.index');
            });
        });

        Route::prefix('crm')->name('crm.')->group(function () {
            Route::get('/pipeline', [PipelineController::class, 'index'])->name('pipeline');
            Route::post('/pipeline/{lead}/mover', [PipelineController::class, 'moveStage'])->name('pipeline.move');

            Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
            Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
            Route::post('/leads/{lead}/convertir', [LeadController::class, 'convert'])->name('leads.convert');
            Route::post('/leads/{lead}/mover', [LeadController::class, 'moveStage'])->name('leads.move');

            Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
            Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
            Route::post('/tasks/{task}/completar', [TaskController::class, 'complete'])->name('tasks.complete');

            Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
            Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
            Route::post('/campaigns/{campaign}/targets', [CampaignController::class, 'generateTargets'])->name('campaigns.targets');

            Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
            Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');

            Route::get('/retencion', [RetentionController::class, 'index'])->name('retention.index');
            Route::post('/retencion/tareas', [RetentionController::class, 'generateTasks'])->name('retention.tasks');
            Route::post('/retencion/{enrollment}/renovar', [RetentionController::class, 'renew'])->name('retention.renew');
        });

        Route::prefix('alquileres')->name('rentals.')->group(function () {
            Route::get('/espacios', [SpaceController::class, 'index'])->name('spaces.index');
            Route::post('/espacios', [SpaceController::class, 'store'])->name('spaces.store');
            Route::put('/espacios/{space}', [SpaceController::class, 'update'])->name('spaces.update');
            Route::delete('/espacios/{space}', [SpaceController::class, 'destroy'])->name('spaces.destroy');

            Route::get('/calendario', [CalendarController::class, 'index'])->name('calendar.index');

            Route::get('/reservas/crear', [RentalController::class, 'create'])->name('reservations.create');
            Route::post('/reservas', [RentalController::class, 'store'])->name('reservations.store');
            Route::get('/reservas/{rental}', [RentalController::class, 'show'])->name('reservations.show');
            Route::post('/reservas/{rental}/pago', [RentalController::class, 'collectPayment'])->name('reservations.collect');

            Route::get('/operaciones/hoy', [TodayBoardController::class, 'index'])->name('operations.today');
            Route::get('/ingresos', [RentalIncomeController::class, 'index'])->name('income.index');
        });
    });
});

require __DIR__.'/settings.php';
