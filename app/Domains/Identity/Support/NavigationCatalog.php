<?php

namespace App\Domains\Identity\Support;

use App\Models\User;

final class NavigationCatalog
{
    private const ADMIN_GROUP_TITLE = 'Administración';

    /**
     * @return list<array{title: string, icon: string, items: list<array{title: string, permission: string|null, href: string, enabled: bool, icon: string, section?: string, super_only?: bool}>}>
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
                    self::itemEnabled('Asistencia personal', 'asistencia_empleado.ver', 'user-check', '/operaciones/personal/asistencia'),
                    self::itemEnabled('Caja', 'caja.ver', 'wallet', '/operaciones/caja'),
                    self::itemEnabled('POS', 'punto_venta.ver', 'shopping-cart', '/operaciones/pos'),
                    self::itemEnabled('CxC', 'punto_venta.ver', 'receipt', '/operaciones/cxc'),
                    self::itemEnabled('BioTime', 'biotime.ver', 'fingerprint', '/biotime'),
                ],
            ],
            [
                'title' => 'Clientes',
                'icon' => 'users',
                'items' => [
                    self::itemEnabled('Perfil', 'cliente.ver', 'user-circle', '/clientes/perfil'),
                    self::itemEnabled('Clientes', 'cliente.ver', 'users', '/clientes'),
                    self::itemEnabled('Matrículas', 'matricula_cliente.ver', 'clipboard-list', '/matriculas'),
                ],
            ],
            [
                'title' => 'Bienestar',
                'icon' => 'heart-pulse',
                'items' => [
                    self::itemEnabled('Nutrición', 'gestion_nutricional.ver', 'heart-pulse', '/bienestar/nutricion/evaluaciones'),
                    self::itemEnabled('Entrenamiento', 'ejercicio_rutina.ver', 'dumbbell', '/bienestar/entrenamiento/sesiones'),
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
                'title' => 'Alquileres',
                'icon' => 'building',
                'items' => [
                    self::itemEnabled('Calendario', 'alquiler.ver', 'calendar-days', '/alquileres/calendario'),
                    self::itemEnabled('Operaciones hoy', 'alquiler.ver', 'clipboard-list', '/alquileres/operaciones/hoy'),
                    self::itemEnabled('Ingresos', 'alquiler.ver', 'bar-chart-3', '/alquileres/ingresos'),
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
                'title' => self::ADMIN_GROUP_TITLE,
                'icon' => 'shield',
                'items' => [],
            ],
        ];
    }

    /**
     * @return list<array{title: string, icon: string, items: list<array{title: string, permission: string|null, href: string, enabled: bool, icon: string, section?: string, super_only?: bool}>}>
     */
    public static function forUser(User $user): array
    {
        $isSuperAdmin = $user->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME);

        $groups = [];

        foreach (self::groups() as $group) {
            if ($group['title'] === self::ADMIN_GROUP_TITLE) {
                if (! AdminCatalog::userHasAccess($user)) {
                    continue;
                }

                $groups[] = [
                    'title' => $group['title'],
                    'icon' => $group['icon'],
                    'items' => [
                        [
                            'title' => 'Panel',
                            'permission' => null,
                            'href' => '/admin',
                            'enabled' => true,
                            'icon' => 'shield',
                        ],
                    ],
                ];

                continue;
            }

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
     * @return array{title: string, permission: string, href: string, enabled: bool, icon: string, super_only: bool}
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
     * @return array{title: string, permission: string, href: string, enabled: bool, icon: string, super_only: bool}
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
