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
                    self::item('Checking', 'checking.ver', 'scan-line'),
                    self::item('Caja', 'caja.ver', 'wallet'),
                    self::item('POS', 'punto_venta.ver', 'shopping-cart'),
                    self::item('Cupones', 'cupon.ver', 'ticket'),
                    self::item('BioTime', 'biotime.ver', 'fingerprint'),
                ],
            ],
            [
                'title' => 'Clientes',
                'icon' => 'users',
                'items' => [
                    self::item('Clientes', 'cliente.ver', 'users'),
                    self::item('Membresías', 'membresia.ver', 'credit-card'),
                    self::item('Matrículas', 'matricula_cliente.ver', 'clipboard-list'),
                    self::item('Clases', 'clase.ver', 'calendar-days'),
                ],
            ],
            [
                'title' => 'Bienestar',
                'icon' => 'heart-pulse',
                'items' => [
                    self::item('Nutrición', 'gestion_nutricional.ver', 'heart-pulse'),
                    self::item('Ejercicios/Rutinas', 'ejercicio_rutina.ver', 'dumbbell'),
                ],
            ],
            [
                'title' => 'Comercial',
                'icon' => 'kanban',
                'items' => [
                    self::item('CRM', 'crm.ver', 'kanban'),
                    self::item('Mensajes', 'crm_mensaje.ver', 'message-circle'),
                ],
            ],
            [
                'title' => 'Recursos',
                'icon' => 'package',
                'items' => [
                    self::item('Productos', 'producto.ver', 'package'),
                    self::item('Servicios', 'servicio.ver', 'wrench'),
                    self::item('Categorías', 'categoria_producto.ver', 'tags'),
                    self::item('Alquileres', 'alquiler.ver', 'building'),
                ],
            ],
            [
                'title' => 'Analítica',
                'icon' => 'bar-chart-3',
                'items' => [
                    self::item('Reportes', 'reporte.ver', 'bar-chart-3'),
                ],
            ],
            [
                'title' => 'Administración',
                'icon' => 'shield',
                'items' => [
                    self::item('Usuarios', 'usuario.ver', 'user-cog'),
                    self::item('Roles', 'rol.ver', 'shield-check'),
                    self::item('Empleados', 'empleado.ver', 'user-round'),
                    self::item('Métodos de pago', 'metodo_pago.ver', 'credit-card'),
                ],
            ],
            [
                'title' => 'Super administración',
                'icon' => 'crown',
                'items' => [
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
    private static function item(string $title, string $permission, string $icon): array
    {
        return [
            'title' => $title,
            'permission' => $permission,
            'href' => '#',
            'enabled' => false,
            'icon' => $icon,
        ];
    }
}
