import { type PatientHeader } from '@/components/patients/types';
import { StatusBadge } from '@/components/status-badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { AlertTriangle } from 'lucide-react';
import { type PropsWithChildren, type ReactNode } from 'react';

interface Tab {
    title: string;
    href: string;
    /** Prefijos de URL que marcan la pestaña como activa. */
    match: string;
}

/**
 * Ficha del paciente: cabecera + pestañas. Cada módulo agrega aquí su pestaña
 * (Historia clínica, Evolución, Citas, Pagos, Fotos y videos…).
 */
export default function PatientLayout({
    patient,
    title,
    actions,
    children,
}: PropsWithChildren<{ patient: PatientHeader; title: string; actions?: ReactNode }>) {
    const { url, props } = usePage<SharedData>();
    const can = props.auth.can;
    const base = `/pacientes/${patient.id}`;

    const tabs: Tab[] = [
        { title: 'Datos', href: base, match: base },
        ...(can.viewClinical
            ? [
                  { title: 'Historia clínica', href: `${base}/historia`, match: `${base}/historia` },
                  { title: 'Evolución', href: `${base}/evolucion`, match: `${base}/evolucion` },
                  { title: 'Fotos y videos', href: `${base}/fotos-videos`, match: `${base}/fotos-videos` },
              ]
            : []),
        { title: 'Citas', href: `${base}/citas`, match: `${base}/citas` },
        { title: 'Paquetes', href: `${base}/paquetes`, match: `${base}/paquetes` },
        { title: 'Pagos', href: `${base}/pagos`, match: `${base}/pagos` },
        { title: 'Consentimiento', href: `${base}/consentimiento`, match: `${base}/consentimiento` },
    ];
    const path = url.split('?')[0];
    const active = [...tabs].sort((a, b) => b.match.length - a.match.length).find((t) => path === t.match || path.startsWith(t.match + '/'));

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Pacientes', href: '/pacientes' },
        { title: patient.full_name, href: base },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`${title} · ${patient.code}`} />

            <div className="flex flex-col gap-4 p-4">
                <header className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div className="space-y-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-xl font-semibold tracking-tight">{patient.full_name}</h1>
                            {patient.is_minor && <StatusBadge tone="warning">Menor de edad</StatusBadge>}
                            {!patient.has_consent && <StatusBadge tone="danger">Sin consentimiento</StatusBadge>}
                        </div>
                        <p className="text-muted-foreground text-sm">
                            {patient.code} · {patient.document} · {patient.age} años ({formatDate(patient.birth_date)}) · {patient.sex_label}
                            {patient.phone && <> · {patient.phone}</>}
                        </p>
                    </div>
                    {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
                </header>

                {!patient.has_consent && active?.title !== 'Consentimiento' && (
                    <Alert>
                        <AlertTriangle />
                        <AlertDescription>
                            <span>
                                Este paciente no tiene un consentimiento vigente.{' '}
                                <Link href={`${base}/consentimiento`} className="font-medium underline underline-offset-4">
                                    Registrar consentimiento
                                </Link>
                            </span>
                        </AlertDescription>
                    </Alert>
                )}

                <nav className="flex gap-1 overflow-x-auto border-b">
                    {tabs.map((tab) => (
                        <Link
                            key={tab.href}
                            href={tab.href}
                            prefetch
                            className={cn(
                                '-mb-px border-b-2 px-3 py-2 text-sm font-medium whitespace-nowrap transition-colors',
                                active?.href === tab.href
                                    ? 'border-primary text-foreground'
                                    : 'text-muted-foreground hover:text-foreground border-transparent',
                            )}
                        >
                            {tab.title}
                        </Link>
                    ))}
                </nav>

                <div>{children}</div>
            </div>
        </AppLayout>
    );
}
