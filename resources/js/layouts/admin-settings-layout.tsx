import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type NavItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { type PropsWithChildren } from 'react';

const items: NavItem[] = [
    { title: 'Datos de la clínica', href: '/admin/configuracion/clinica' },
    { title: 'Horario de atención', href: '/admin/configuracion/horario' },
    { title: 'Feriados y cierres', href: '/admin/configuracion/feriados' },
    { title: 'Consentimiento', href: '/admin/configuracion/consentimiento' },
    { title: 'Servidor', href: '/admin/configuracion/servidor' },
];

/** Administración > Configuración: sub-navegación + contenido. */
export default function AdminSettingsLayout({ title, children }: PropsWithChildren<{ title: string }>) {
    const { url } = usePage();
    const current = items.find((item) => url.startsWith(item.href));

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Configuración', href: '/admin/configuracion' },
        ...(current ? [{ title: current.title, href: current.href }] : []),
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={title} />
            <div className="px-4 py-6">
                <Heading title="Configuración de la clínica" description="Datos generales, horario, feriados, consentimiento y estado del servidor" />

                <div className="flex flex-col space-y-8 lg:flex-row lg:space-y-0 lg:space-x-12">
                    <aside className="w-full lg:w-52">
                        <nav className="flex flex-row flex-wrap gap-1 lg:flex-col">
                            {items.map((item) => (
                                <Button
                                    key={item.href}
                                    size="sm"
                                    variant="ghost"
                                    asChild
                                    className={cn('justify-start lg:w-full', { 'bg-muted': current?.href === item.href })}
                                >
                                    <Link href={item.href} prefetch>
                                        {item.title}
                                    </Link>
                                </Button>
                            ))}
                        </nav>
                    </aside>

                    <Separator className="my-2 lg:hidden" />

                    <div className="min-w-0 flex-1 lg:max-w-3xl">{children}</div>
                </div>
            </div>
        </AppLayout>
    );
}
