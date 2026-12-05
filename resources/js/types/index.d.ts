import { LucideIcon } from 'lucide-react';
import type { Config } from 'ziggy-js';

export type RoleValue = 'admin' | 'fisioterapeuta' | 'recepcion';

/** Permisos para mostrar/ocultar en la interfaz. La autorización real está en el servidor. */
export interface Can {
    manageUsers: boolean;
    manageSettings: boolean;
    viewAudit: boolean;
    viewClinical: boolean;
    manageCatalog: boolean;
}

export interface Auth {
    user: User;
    can: Can;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    auth: Auth;
    ziggy: Config & { location: string };
    sidebarOpen: boolean;
    flash?: { success?: string | null; error?: string | null };
    [key: string]: unknown;
}

export interface User {
    id: number;
    name: string;
    email: string;
    role: RoleValue;
    role_label: string;
    attends_patients: boolean;
    avatar?: string;
    [key: string]: unknown;
}

/** Opción de un select (value siempre string). */
export interface Option {
    value: string;
    label: string;
}

/** Paginador de Laravel (paginate()) tal como llega a Inertia. */
export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}
