<?php

namespace App\Domains\Identity\Support;

use App\Models\User;

final class AdminCatalog
{
    /**
     * @return list<array{title: string, items: list<array{title: string, permission: string|null, href: string, enabled: bool, icon: string, super_only?: bool}>}>
     */
    public static function sections(): array
    {
        return [
            [
                'title' => 'Plataforma',
                'items' => [
                    self::item('Personal y accesos', 'empleado.ver', 'users-round', '/admin/personal'),
                    self::item('Roles', 'rol.ver', 'shield-check', '/admin/roles'),
                    self::item('Métodos de pago', 'metodo_pago.ver', 'credit-card', '/admin/metodos-pago'),
                    self::itemSuperAdmin('Empresa', 'building-2', '/admin/empresa'),
                    self::item('Importación', 'importacion.ver', 'upload', '#', false),
                ],
            ],
            [
                'title' => 'Catálogo comercial',
                'items' => [
                    self::item('Membresías', 'membresia.ver', 'credit-card', '/catalogo/membresias'),
                    self::item('Clases', 'clase.ver', 'calendar-days', '/catalogo/clases'),
                ],
            ],
            [
                'title' => 'Inventario',
                'items' => [
                    self::item('Productos', 'producto.ver', 'package', '/catalogo/productos'),
                    self::item('Categorías', 'categoria_producto.ver', 'tags', '/catalogo/categorias'),
                    self::item('Servicios', 'servicio.ver', 'wrench', '/catalogo/servicios'),
                    self::item('Cupones', 'cupon.ver', 'ticket', '/operaciones/cupones'),
                ],
            ],
            [
                'title' => 'Alquileres',
                'items' => [
                    self::item('Espacios', 'alquiler.ver', 'building', '/alquileres/espacios'),
                ],
            ],
            [
                'title' => 'Bienestar',
                'items' => [
                    self::item('Ejercicios', 'ejercicio_rutina.ver', 'dumbbell', '/bienestar/entrenamiento/ejercicios'),
                    self::item('Plantillas', 'ejercicio_rutina.ver', 'layout-template', '/bienestar/entrenamiento/plantillas'),
                ],
            ],
            [
                'title' => 'BioTime',
                'items' => [
                    self::item('Configuración', 'biotime.ver', 'fingerprint', '/biotime'),
                    self::item('Mapeos', 'biotime.ver', 'map', '/biotime/mapeos'),
                ],
            ],
        ];
    }

    /**
     * @return list<array{title: string, items: list<array{title: string, permission: string|null, href: string, enabled: bool, icon: string, super_only?: bool}>}>
     */
    public static function forUser(User $user): array
    {
        $isSuperAdmin = $user->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME);
        $sections = [];

        foreach (self::sections() as $section) {
            $items = [];

            foreach ($section['items'] as $item) {
                if (($item['super_only'] ?? false) && ! $isSuperAdmin) {
                    continue;
                }

                $permission = $item['permission'];

                if ($permission !== null && ! $isSuperAdmin && ! $user->can($permission)) {
                    continue;
                }

                $items[] = $item;
            }

            if ($items === []) {
                continue;
            }

            $sections[] = [
                'title' => $section['title'],
                'items' => $items,
            ];
        }

        return $sections;
    }

    public static function userHasAccess(User $user): bool
    {
        return self::forUser($user) !== [];
    }

    /**
     * @return array{title: string, permission: string|null, href: string, enabled: bool, icon: string, super_only: bool}
     */
    private static function item(
        string $title,
        string $permission,
        string $icon,
        string $href,
        bool $enabled = true,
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
}
