import type { InertiaLinkProps } from '@inertiajs/vue3';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    /** Clave Lucide definida en NavigationCatalog / navIcons.ts */
    icon?: string;
    /** Submódulo dentro de un grupo (p. ej. Administración → Plataforma) */
    section?: string;
    isActive?: boolean;
    enabled?: boolean;
    permission?: string | null;
};

export type NavGroup = {
    title: string;
    /** Icono del grupo (acordeón) */
    icon?: string;
    items: NavItem[];
};

export type SucursalSummary = {
    id: number;
    nombre: string;
    codigo: string;
    empresa_id?: number;
};
