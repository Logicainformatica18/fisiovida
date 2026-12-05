import { STATUS_TONE, type AppointmentItem } from '@/components/agenda/types';
import { IncomeChart, type DailyIncome } from '@/components/dashboard/income-chart';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { formatCents, formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { CalendarDays, Contact, Wallet } from 'lucide-react';
import { type ReactNode } from 'react';

interface Props {
    active_patients: { count: number; days: number; total: number };
    today: {
        date: string;
        total: number;
        pending: number;
        attended: number;
        no_show: number;
        appointments: (AppointmentItem & { mine: boolean })[];
    };
    pending_payments: {
        total_cents: number;
        patients: number;
        top: { patient_id: number; name: string | null; code: string | null; debt_cents: number }[];
    };
    income: {
        month: string;
        total_cents: number;
        count: number;
        previous_total_cents: number;
        by_method: { method: string; label: string; total_cents: number }[];
        daily: DailyIncome[];
    } | null;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Inicio', href: '/dashboard' }];

const MONTHS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

function Tile({ label, value, children, icon }: { label: string; value: ReactNode; children?: ReactNode; icon: ReactNode }) {
    return (
        <Card>
            <CardHeader className="pb-2">
                <CardDescription className="flex items-center gap-2">
                    {icon}
                    {label}
                </CardDescription>
                <CardTitle className="text-3xl tabular-nums">{value}</CardTitle>
            </CardHeader>
            {children && <CardContent className="text-muted-foreground text-xs">{children}</CardContent>}
        </Card>
    );
}

export default function Dashboard({ active_patients, today, pending_payments, income }: Props) {
    const { auth } = usePage<SharedData>().props;
    const monthName = income ? MONTHS[Number(income.month.slice(5, 7)) - 1] : '';
    const change =
        income && income.previous_total_cents > 0
            ? Math.round(((income.total_cents - income.previous_total_cents) / income.previous_total_cents) * 100)
            : null;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Inicio" />
            <div className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-4 p-4">
                <div>
                    <h1 className="text-2xl font-semibold">Hola, {auth.user.name}</h1>
                    <p className="text-muted-foreground text-sm">Resumen del {formatDate(today.date)}.</p>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <Tile label="Pacientes activos" value={active_patients.count} icon={<Contact className="size-4" />}>
                        Con citas en los últimos {active_patients.days} días o próximas · {active_patients.total} registrados
                    </Tile>
                    <Tile label="Sesiones de hoy" value={today.total} icon={<CalendarDays className="size-4" />}>
                        {today.pending} por atender · {today.attended} atendidas · {today.no_show} no asistió
                    </Tile>
                    <Tile label="Pagos pendientes" value={formatCents(pending_payments.total_cents)} icon={<Wallet className="size-4" />}>
                        {pending_payments.patients} paciente(s) con saldo
                    </Tile>
                </div>

                {income && (
                    <Card>
                        <CardHeader>
                            <CardDescription>Ingresos de {monthName} (solo administrador)</CardDescription>
                            <CardTitle className="flex flex-wrap items-baseline gap-x-3 text-3xl tabular-nums">
                                {formatCents(income.total_cents)}
                                <span className="text-muted-foreground text-sm font-normal">
                                    {income.count} pago(s) · mes anterior {formatCents(income.previous_total_cents)}
                                    {change !== null && ` (${change >= 0 ? '+' : ''}${change} %)`}
                                </span>
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-6 lg:grid-cols-[1fr_16rem]">
                            <IncomeChart data={income.daily} />
                            <dl className="space-y-1 text-sm">
                                {income.by_method.map((m) => (
                                    <div key={m.method} className="flex justify-between gap-2">
                                        <dt className="text-muted-foreground">{m.label}</dt>
                                        <dd className="font-medium tabular-nums">{formatCents(m.total_cents)}</dd>
                                    </div>
                                ))}
                            </dl>
                        </CardContent>
                    </Card>
                )}

                <div className="grid gap-4 lg:grid-cols-[2fr_1fr]">
                    <Card>
                        <CardHeader className="flex-row items-center justify-between space-y-0">
                            <CardTitle className="text-base">Citas de hoy</CardTitle>
                            <Button variant="outline" size="sm" asChild>
                                <Link href={route('agenda.index')}>Abrir agenda</Link>
                            </Button>
                        </CardHeader>
                        <CardContent>
                            {today.appointments.length === 0 ? (
                                <p className="text-muted-foreground text-sm">No hay citas para hoy.</p>
                            ) : (
                                <ul className="divide-y">
                                    {today.appointments.map((a) => (
                                        <li
                                            key={a.id}
                                            className={cn('flex flex-wrap items-center gap-x-3 gap-y-1 py-2 text-sm', a.mine && 'font-medium')}
                                        >
                                            <span className="w-24 tabular-nums">
                                                {a.start}–{a.end}
                                            </span>
                                            <span className="min-w-0 flex-1">
                                                <Link
                                                    href={route('patients.appointments', a.patient.id)}
                                                    className="underline-offset-4 hover:underline"
                                                >
                                                    {a.patient.name ?? 'Paciente'}
                                                </Link>
                                                <span className="text-muted-foreground block text-xs font-normal">
                                                    {a.service ?? '—'} · {a.professional ?? '—'}
                                                    {a.mine && ' (tú)'}
                                                </span>
                                            </span>
                                            <StatusBadge tone={STATUS_TONE[a.status]}>{a.status_label}</StatusBadge>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Mayores saldos pendientes</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {pending_payments.top.length === 0 ? (
                                <p className="text-muted-foreground text-sm">No hay saldos pendientes.</p>
                            ) : (
                                <ul className="divide-y">
                                    {pending_payments.top.map((p) => (
                                        <li key={p.patient_id} className="flex items-center justify-between gap-2 py-2 text-sm">
                                            <Link
                                                href={route('patients.payments.index', p.patient_id)}
                                                className="min-w-0 truncate underline-offset-4 hover:underline"
                                            >
                                                {p.name ?? p.code}
                                            </Link>
                                            <span className="font-medium tabular-nums">{formatCents(p.debt_cents)}</span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
