import type { LucideIcon } from '@lucide/vue';
import {
    BarChart3,
    Briefcase,
    Building,
    Building2,
    CalendarDays,
    ClipboardList,
    CreditCard,
    Crown,
    Dumbbell,
    Fingerprint,
    HeartPulse,
    Kanban,
    LayoutGrid,
    MessageCircle,
    Package,
    ScanLine,
    Shield,
    ShieldCheck,
    ShoppingCart,
    Tags,
    Ticket,
    Upload,
    UserCog,
    UserRound,
    Users,
    Wallet,
    Wrench,
} from '@lucide/vue';

/** Iconos del sidebar (claves = NavigationCatalog PHP). */
export const navIcons: Record<string, LucideIcon> = {
    'layout-grid': LayoutGrid,
    briefcase: Briefcase,
    users: Users,
    'heart-pulse': HeartPulse,
    'trending-up': Kanban,
    package: Package,
    'bar-chart-3': BarChart3,
    shield: Shield,
    crown: Crown,
    'scan-line': ScanLine,
    wallet: Wallet,
    'shopping-cart': ShoppingCart,
    ticket: Ticket,
    fingerprint: Fingerprint,
    'credit-card': CreditCard,
    'clipboard-list': ClipboardList,
    'calendar-days': CalendarDays,
    dumbbell: Dumbbell,
    kanban: Kanban,
    'message-circle': MessageCircle,
    wrench: Wrench,
    tags: Tags,
    building: Building,
    'user-cog': UserCog,
    'shield-check': ShieldCheck,
    'user-round': UserRound,
    upload: Upload,
    building2: Building2,
};

export function resolveNavIcon(name?: string | null): LucideIcon | undefined {
    if (! name) {
        return undefined;
    }

    return navIcons[name];
}
