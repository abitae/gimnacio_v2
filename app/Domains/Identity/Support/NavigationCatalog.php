<?php

namespace App\Domains\Identity\Support;

use App\Models\User;

final class NavigationCatalog
{
    /**
     * @return list<array{title: string, icon: string, items: list<array{title: string, permission: string|null, href: string, enabled: bool, icon: string}>}>
     */
    public static function groups(): array
    {
        return [
            [
                'title' => 'Inicio',
                'icon' => 'layout-grid',
                'items' => [
                    [
                        'title' => 'Dashboard',
                        'permission' => null,
                        'href' => '/dashboard',
                        'enabled' => true,
                        'icon' => 'layout-grid',
                    ],
                ],
            ],
            [
                'title' => 'Operaciones',
                'icon' => 'briefcase',
                'items' => [
                    self::itemEnabled('Checking', 'checking.ver', 'scan-line', '/operaciones/checking'),
                    self::itemEnabled('Caja', 'caja.ver', 'wallet', '/operaciones/caja'),
                    self::itemEnabled('POS', 'punto_venta.ver', 'shopping-cart', '/operaciones/pos'),
                    self::itemEnabled('CxC', 'punto_venta.ver', 'receipt', '/operaciones/cxc'),
                    self::itemEnabled('Cupones', 'cupon.ver', 'ticket', '/operaciones/cupones'),
                    self::itemEnabled('BioTime', 'biotime.ver', 'fingerprint', '/biotime'),
                ],
            ],
            [
                'title' => 'Clientes',
                'icon' => 'users',
                'items' => [
                    self::itemEnabled('Clientes', 'cliente.ver', 'users', '/clientes'),
                    self::itemEnabled('Membresías', 'membresia.ver', 'credit-card', '/catalogo/membresias'),
                    self::itemEnabled('Matrículas', 'matricula_cliente.ver', 'clipboard-list', '/matriculas'),
                    self::itemEnabled('Clases', 'clase.ver', 'calendar-days', '/catalogo/clases'),
                ],
            ],
            [
                'title' => 'Bienestar',
                'icon' => 'heart-pulse',
                'items' => [
                    self::itemEnabled('Nutrición', 'gestion_nutricional.ver', 'heart-pulse', '/bienestar/nutricion/evaluaciones'),
                    self::itemEnabled('Ejercicios/Rutinas', 'ejercicio_rutina.ver', 'dumbbell', '/bienestar/entrenamiento/ejercicios'),
                ],
            ],
            [
                'title' => 'Comercial',
                'icon' => 'kanban',
                'items' => [
                    self::itemEnabled('CRM', 'crm.ver', 'kanban', '/crm/pipeline'),
                    self::itemEnabled('Leads', 'crm.ver', 'user-plus', '/crm/leads'),
                    self::itemEnabled('Tareas', 'crm.ver', 'list-todo', '/crm/tasks'),
                    self::itemEnabled('Campañas', 'crm.ver', 'megaphone', '/crm/campaigns'),
                    self::itemEnabled('Mensajes', 'crm_mensaje.ver', 'message-circle', '/crm/messages'),
                    self::itemEnabled('Retención', 'crm.ver', 'refresh-cw', '/crm/retencion'),
                ],
            ],
            [
                'title' => 'Recursos',
                'icon' => 'package',
                'items' => [
                    self::itemEnabled('Productos', 'producto.ver', 'package', '/catalogo/productos'),
                    self::itemEnabled('Servicios', 'servicio.ver', 'wrench', '/catalogo/servicios'),
                    self::itemEnabled('Categorías', 'categoria_producto.ver', 'tags', '/catalogo/categorias'),
                    self::itemEnabled('Alquileres', 'alquiler.ver', 'building', '/alquileres/espacios'),
                ],
            ],
            [
                'title' => 'Analítica',
                'icon' => 'bar-chart-3',
                'items' => [
                    self::itemEnabled('Reportes', 'reporte.ver', 'bar-chart-3', '/analitica'),
                ],
            ],
            [
                'title' => 'Administración',
                'icon' => 'shield',
                'items' => [
                    self::itemEnabled('Usuarios', 'usuario.ver', 'user-cog', '/admin/usuarios'),
                    self::itemEnabled('Roles', 'rol.ver', 'shield-check', '/admin/roles'),
                    self::itemEnabled('Empleados', 'empleado.ver', 'user-round', '/admin/empleados'),
                    self::itemEnabled('Métodos de pago', 'metodo_pago.ver', 'credit-card', '/admin/metodos-pago'),
                ],
            ],
            [
                'title' => 'Super administración',
                'icon' => 'crown',
                'items' => [
                    self::itemSuperAdmin('Empresa', 'building-2', '/admin/empresa'),
                    self::item('Importación', 'importacion.ver', 'upload'),
                ],
            ],
        ];
    }

    /**
     * @return list<array{title: string, icon: string, items: list<array{title: string, permission: string|null, href: string, enabled: bool, icon: string}>}>
     */
    public static function forUser(User $user): array
    {
        $isSuperAdmin = $user->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME);

        $groups = [];

        foreach (self::groups() as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                $permission = $item['permission'];

                if (($item['super_only'] ?? false) && ! $isSuperAdmin) {
                    continue;
                }

                if ($permission !== null && ! $isSuperAdmin && ! $user->can($permission)) {
                    continue;
                }

                $items[] = $item;
            }

            if ($items === []) {
                continue;
            }

            $groups[] = [
                'title' => $group['title'],
                'icon' => $group['icon'],
                'items' => $items,
            ];
        }

        return $groups;
    }

    /**
     * @return array{title: string, permission: string, href: string, enabled: bool, icon: string}
     */
    private static function item(
        string $title,
        string $permission,
        string $icon,
        string $href = '#',
        bool $enabled = false,
    ): array {
        return [
            'title' => $title,
            'permission' => $permission,
            'href' => $href,
            'enabled' => $enabled,
            'icon' => $icon,
            'super_only' => false,
        ];
    }

    /**
     * @return array{title: string, permission: null, href: string, enabled: bool, icon: string, super_only: bool}
     */
    private static function itemSuperAdmin(string $title, string $icon, string $href): array
    {
        return [
            'title' => $title,
            'permission' => null,
            'href' => $href,
            'enabled' => true,
            'icon' => $icon,
            'super_only' => true,
        ];
    }

    /**
     * @return array{title: string, permission: string, href: string, enabled: bool, icon: string}
     */
    private static function itemEnabled(
        string $title,
        string $permission,
        string $icon,
        string $href,
    ): array {
        return self::item($title, $permission, $icon, $href, true);
    }
}
