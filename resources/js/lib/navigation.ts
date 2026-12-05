import { type Can, type NavGroup, type NavItem, type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { CalendarDays, Contact, House, ScrollText, Settings2, Tags, Users, Wallet } from 'lucide-react';

interface NavEntry extends NavItem {
    /** Permiso necesario para ver la opción (si no se indica, la ven todos). */
    can?: keyof Can;
}

interface NavGroupEntry {
    title: string;
    items: NavEntry[];
}

/**
 * Menú de la barra lateral. Cada módulo agrega aquí sus opciones al terminarse.
 * Las opciones se filtran según los permisos del usuario (auth.can).
 */
const groups: NavGroupEntry[] = [
    {
        title: 'Principal',
        items: [
            { title: 'Inicio', href: '/dashboard', icon: House },
            { title: 'Agenda', href: '/agenda', icon: CalendarDays },
            { title: 'Pacientes', href: '/pacientes', icon: Contact },
            { title: 'Caja', href: '/caja', icon: Wallet },
        ],
    },
    {
        title: 'Administración',
        items: [
            { title: 'Usuarios', href: '/admin/usuarios', icon: Users, can: 'manageUsers' },
            { title: 'Catálogo', href: '/admin/catalogo', icon: Tags, can: 'manageCatalog' },
            { title: 'Configuración', href: '/admin/configuracion', icon: Settings2, can: 'manageSettings' },
            { title: 'Auditoría', href: '/admin/auditoria', icon: ScrollText, can: 'viewAudit' },
        ],
    },
];

export function useNavGroups(): NavGroup[] {
    const { can } = usePage<SharedData>().props.auth;

    return groups
        .map((group) => ({
            title: group.title,
            items: group.items
                .filter((item) => !item.can || can?.[item.can])
                .map((item): NavItem => ({ title: item.title, href: item.href, icon: item.icon })),
        }))
        .filter((group) => group.items.length > 0);
}

/** Todas las opciones visibles, sin agrupar (menú superior / móvil). */
export function useNavItems(): NavItem[] {
    return useNavGroups().flatMap((group) => group.items);
}
