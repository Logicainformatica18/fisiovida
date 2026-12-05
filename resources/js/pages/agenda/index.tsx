import { AppointmentDetailDialog, type AppointmentDraft, AppointmentFormDialog } from '@/components/agenda/appointment-dialogs';
import { type AppointmentItem, fromMinutes, type ServiceOption, STATUS_TONE, toMinutes } from '@/components/agenda/types';
import { FilterSelect } from '@/components/filter-select';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatWeekday, todayIso } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type Option } from '@/types';
import { Head, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Plus } from 'lucide-react';
import { useMemo, useState } from 'react';

interface Day {
    date: string;
    is_open: boolean;
    opens_at: string | null;
    closes_at: string | null;
    closure: string | null;
}

interface Professional {
    id: number;
    name: string;
    color: string | null;
}

interface Props {
    view: 'dia' | 'semana';
    date: string;
    from: string;
    days: Day[];
    professionals: Professional[];
    professionalFilter: string;
    appointments: AppointmentItem[];
    services: ServiceOption[];
    defaultMinutes: number;
    statuses: Option[];
}

interface Column {
    key: string;
    title: string;
    subtitle?: string;
    date: string;
    professionalId?: number;
    day: Day;
    items: AppointmentItem[];
}

const PX_PER_MIN = 1.2;
const breadcrumbs: BreadcrumbItem[] = [{ title: 'Agenda', href: '/agenda' }];

function shiftDate(iso: string, days: number): string {
    const d = new Date(`${iso}T12:00:00`);
    d.setDate(d.getDate() + days);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

export default function Agenda({ view, date, days, professionals, professionalFilter, appointments, services, defaultMinutes }: Props) {
    const [draft, setDraft] = useState<AppointmentDraft | null>(null);
    const [selected, setSelected] = useState<AppointmentItem | null>(null);
    const [editing, setEditing] = useState<AppointmentItem | null>(null);

    const go = (params: Partial<{ fecha: string; vista: string; profesional: string }>) =>
        router.get(
            route('agenda.index'),
            Object.fromEntries(Object.entries({ fecha: date, vista: view, profesional: professionalFilter, ...params }).filter(([, v]) => v)),
            { preserveState: true, preserveScroll: true },
        );

    const visibleProfessionals = professionalFilter ? professionals.filter((p) => String(p.id) === professionalFilter) : professionals;
    const professionalOptions: Option[] = professionals.map((p) => ({ value: String(p.id), label: p.name }));

    const columns: Column[] = useMemo(() => {
        const active = appointments.filter((a) => a.status !== 'cancelada');
        if (view === 'dia') {
            return visibleProfessionals.map((p) => ({
                key: `p${p.id}`,
                title: p.name,
                date,
                professionalId: p.id,
                day: days[0],
                items: active.filter((a) => a.professional_id === p.id),
            }));
        }
        return days.map((d) => ({
            key: d.date,
            title: formatWeekday(d.date),
            subtitle: formatDate(d.date).slice(0, 5),
            date: d.date,
            professionalId: professionalFilter ? Number(professionalFilter) : undefined,
            day: d,
            items: active.filter((a) => a.date === d.date),
        }));
    }, [appointments, view, days, date, visibleProfessionals, professionalFilter]);

    const openDays = days.filter((d) => d.is_open && d.opens_at && d.closes_at);
    const startMin = openDays.length ? Math.min(...openDays.map((d) => toMinutes(d.opens_at!))) : 8 * 60;
    const endMin = openDays.length ? Math.max(...openDays.map((d) => toMinutes(d.closes_at!))) : 20 * 60;
    const hours = Array.from({ length: Math.ceil((endMin - startMin) / 60) }, (_, i) => startMin + i * 60);
    const cancelled = appointments.filter((a) => a.status === 'cancelada');

    const newAppointment = (d?: Partial<AppointmentDraft>) =>
        setDraft({
            date: d?.date ?? (date < todayIso() ? todayIso() : date),
            time: d?.time ?? '09:00',
            professional_id: d?.professional_id ?? (professionalFilter || String(professionals[0]?.id ?? '')),
        });

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Agenda" />
            <div className="flex flex-col gap-4 p-4">
                <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            variant="outline"
                            size="icon"
                            onClick={() => go({ fecha: shiftDate(date, view === 'semana' ? -7 : -1) })}
                            title="Anterior"
                        >
                            <ChevronLeft />
                        </Button>
                        <Button variant="outline" onClick={() => go({ fecha: todayIso() })}>
                            Hoy
                        </Button>
                        <Button
                            variant="outline"
                            size="icon"
                            onClick={() => go({ fecha: shiftDate(date, view === 'semana' ? 7 : 1) })}
                            title="Siguiente"
                        >
                            <ChevronRight />
                        </Button>
                        <Input
                            type="date"
                            value={date}
                            onChange={(e) => e.target.value && go({ fecha: e.target.value })}
                            className="w-40"
                            aria-label="Fecha"
                        />
                        <h1 className="text-lg font-semibold">
                            {view === 'dia'
                                ? `${formatWeekday(date)} ${formatDate(date)}`
                                : `Semana del ${formatDate(days[0].date)} al ${formatDate(days[6].date)}`}
                        </h1>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <div className="inline-flex rounded-md border p-0.5">
                            {(['dia', 'semana'] as const).map((v) => (
                                <button
                                    key={v}
                                    type="button"
                                    onClick={() => go({ vista: v })}
                                    className={cn('rounded px-3 py-1 text-sm', view === v ? 'bg-primary text-primary-foreground' : 'hover:bg-muted')}
                                >
                                    {v === 'dia' ? 'Día' : 'Semana'}
                                </button>
                            ))}
                        </div>
                        <FilterSelect
                            value={professionalFilter}
                            onChange={(v) => go({ profesional: v })}
                            options={professionalOptions}
                            allLabel="Todos los profesionales"
                            className="w-56"
                        />
                        <Button onClick={() => newAppointment()} disabled={professionals.length === 0}>
                            <Plus /> Nueva cita
                        </Button>
                    </div>
                </div>

                {view === 'dia' && !days[0].is_open && (
                    <p className="rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">
                        {days[0].closure ? `Feriado / cierre: ${days[0].closure}.` : 'La clínica no atiende este día.'}
                    </p>
                )}

                {/* Celular: lista */}
                <div className="space-y-4 md:hidden">
                    {days.map((d) => {
                        const items = appointments.filter(
                            (a) => a.date === d.date && (!professionalFilter || String(a.professional_id) === professionalFilter),
                        );
                        if (view === 'semana' && items.length === 0) return null;
                        return (
                            <section key={d.date} className="space-y-2">
                                {view === 'semana' && (
                                    <h2 className="text-sm font-semibold">
                                        {formatWeekday(d.date)} {formatDate(d.date)}
                                    </h2>
                                )}
                                {items.length === 0 && <p className="text-muted-foreground text-sm">Sin citas.</p>}
                                {items.map((a) => (
                                    <button
                                        key={a.id}
                                        type="button"
                                        onClick={() => setSelected(a)}
                                        className={cn(
                                            'flex w-full items-center gap-3 rounded-lg border p-3 text-left',
                                            a.status === 'cancelada' && 'opacity-60',
                                        )}
                                        style={{ borderLeft: `4px solid ${a.color ?? '#94a3b8'}` }}
                                    >
                                        <div className="w-14 shrink-0 text-sm font-semibold tabular-nums">
                                            {a.start}
                                            <span className="text-muted-foreground block text-xs font-normal">{a.end}</span>
                                        </div>
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate font-medium">{a.patient.name}</p>
                                            <p className="text-muted-foreground truncate text-xs">
                                                {a.service ?? '—'} · {a.professional}
                                            </p>
                                        </div>
                                        <StatusBadge tone={STATUS_TONE[a.status]}>{a.status_label}</StatusBadge>
                                    </button>
                                ))}
                            </section>
                        );
                    })}
                    {view === 'semana' && appointments.length === 0 && <p className="text-muted-foreground text-sm">Sin citas esta semana.</p>}
                </div>

                {/* Tablet y computadora: cuadrícula */}
                <div className="hidden overflow-x-auto rounded-lg border md:block">
                    <div className="flex min-w-fit">
                        <div className="bg-background sticky left-0 z-10 w-14 shrink-0 border-r">
                            <div className="h-12 border-b" />
                            <div className="relative" style={{ height: (endMin - startMin) * PX_PER_MIN }}>
                                {hours.map((h) => (
                                    <span
                                        key={h}
                                        className="text-muted-foreground absolute right-1 -translate-y-1/2 text-xs tabular-nums"
                                        style={{ top: (h - startMin) * PX_PER_MIN }}
                                    >
                                        {fromMinutes(h)}
                                    </span>
                                ))}
                            </div>
                        </div>
                        {columns.length === 0 && <p className="text-muted-foreground p-6 text-sm">No hay profesionales que atiendan pacientes.</p>}
                        {columns.map((col) => (
                            <GridColumn
                                key={col.key}
                                column={col}
                                startMin={startMin}
                                endMin={endMin}
                                hours={hours}
                                onSelect={setSelected}
                                onEmptyClick={(time) =>
                                    newAppointment({
                                        date: col.date,
                                        time,
                                        professional_id: col.professionalId ? String(col.professionalId) : undefined,
                                    })
                                }
                                showProfessional={view === 'semana' && !professionalFilter}
                            />
                        ))}
                    </div>
                </div>

                {cancelled.length > 0 && (
                    <details className="text-sm">
                        <summary className="text-muted-foreground cursor-pointer select-none">Citas canceladas ({cancelled.length})</summary>
                        <ul className="mt-2 space-y-1">
                            {cancelled.map((a) => (
                                <li key={a.id}>
                                    <button type="button" className="hover:underline" onClick={() => setSelected(a)}>
                                        {formatDate(a.date)} {a.start} · {a.patient.name} · {a.professional} — {a.cancel_reason}
                                    </button>
                                </li>
                            ))}
                        </ul>
                    </details>
                )}
            </div>

            {(draft || editing) && (
                <AppointmentFormDialog
                    appointment={editing}
                    draft={draft ?? { date, time: '09:00', professional_id: '' }}
                    professionals={professionalOptions}
                    services={services}
                    defaultMinutes={defaultMinutes}
                    onClose={() => {
                        setDraft(null);
                        setEditing(null);
                    }}
                />
            )}
            {selected && (
                <AppointmentDetailDialog
                    appointment={selected}
                    onClose={() => setSelected(null)}
                    onEdit={() => {
                        setEditing(selected);
                        setSelected(null);
                    }}
                />
            )}
        </AppLayout>
    );
}

/** Asigna carriles a las citas que se superponen dentro de una columna. */
function layout(items: AppointmentItem[]): { item: AppointmentItem; lane: number; lanes: number }[] {
    const sorted = [...items].sort((a, b) => toMinutes(a.start) - toMinutes(b.start));
    const result: { item: AppointmentItem; lane: number; lanes: number }[] = [];
    let group: { item: AppointmentItem; lane: number; lanes: number }[] = [];
    let groupEnd = -1;
    const laneEnds: number[] = [];

    const flush = () => {
        const lanes = Math.max(1, ...group.map((g) => g.lane + 1));
        group.forEach((g) => result.push({ ...g, lanes }));
        group = [];
        laneEnds.length = 0;
    };

    for (const item of sorted) {
        const s = toMinutes(item.start);
        const e = toMinutes(item.end);
        if (s >= groupEnd && group.length) flush();
        let lane = laneEnds.findIndex((end) => end <= s);
        if (lane === -1) lane = laneEnds.length;
        laneEnds[lane] = e;
        group.push({ item, lane, lanes: 1 });
        groupEnd = Math.max(groupEnd, e);
    }
    if (group.length) flush();
    return result;
}

function GridColumn({
    column,
    startMin,
    endMin,
    hours,
    onSelect,
    onEmptyClick,
    showProfessional,
}: {
    column: Column;
    startMin: number;
    endMin: number;
    hours: number[];
    onSelect: (a: AppointmentItem) => void;
    onEmptyClick: (time: string) => void;
    showProfessional: boolean;
}) {
    const { day } = column;
    const opens = day.is_open && day.opens_at ? toMinutes(day.opens_at) : null;
    const closes = day.is_open && day.closes_at ? toMinutes(day.closes_at) : null;

    const handleClick = (e: React.MouseEvent<HTMLDivElement>) => {
        if (e.target !== e.currentTarget || opens === null || closes === null) return;
        const y = e.clientY - e.currentTarget.getBoundingClientRect().top;
        const minutes = Math.floor((startMin + y / PX_PER_MIN) / 15) * 15;
        if (minutes < opens || minutes >= closes) return;
        onEmptyClick(fromMinutes(minutes));
    };

    return (
        <div className="min-w-44 flex-1 border-r last:border-r-0">
            <div className={cn('flex h-12 flex-col justify-center border-b px-2 text-center', column.date === todayIso() && 'bg-primary/5')}>
                <span className="truncate text-sm font-medium">{column.title}</span>
                {column.subtitle && <span className="text-muted-foreground text-xs">{column.subtitle}</span>}
            </div>
            <div className="relative cursor-pointer" style={{ height: (endMin - startMin) * PX_PER_MIN }} onClick={handleClick}>
                {/* Fuera de horario */}
                {opens === null ? (
                    <div className="bg-muted/60 pointer-events-none absolute inset-0 flex items-start justify-center pt-4">
                        <span className="text-muted-foreground text-xs">{day.closure ?? 'Cerrado'}</span>
                    </div>
                ) : (
                    <>
                        {opens > startMin && (
                            <div
                                className="bg-muted/60 pointer-events-none absolute inset-x-0 top-0"
                                style={{ height: (opens - startMin) * PX_PER_MIN }}
                            />
                        )}
                        {closes! < endMin && (
                            <div
                                className="bg-muted/60 pointer-events-none absolute inset-x-0 bottom-0"
                                style={{ height: (endMin - closes!) * PX_PER_MIN }}
                            />
                        )}
                    </>
                )}
                {hours.map((h) => (
                    <div
                        key={h}
                        className="pointer-events-none absolute inset-x-0 border-t border-dashed"
                        style={{ top: (h - startMin) * PX_PER_MIN }}
                    />
                ))}
                {layout(column.items).map(({ item: a, lane, lanes }) => (
                    <button
                        key={a.id}
                        type="button"
                        onClick={() => onSelect(a)}
                        className={cn(
                            'bg-background absolute overflow-hidden rounded-md border px-1.5 py-0.5 text-left text-xs shadow-sm transition-shadow hover:z-10 hover:shadow-md',
                            a.status === 'no_asistio' && 'opacity-60',
                            a.status === 'atendida' && 'bg-muted',
                        )}
                        style={{
                            top: (toMinutes(a.start) - startMin) * PX_PER_MIN,
                            height: Math.max(18, a.duration_minutes * PX_PER_MIN - 2),
                            left: `calc(${(lane / lanes) * 100}% + 2px)`,
                            width: `calc(${100 / lanes}% - 4px)`,
                            borderLeft: `4px solid ${a.color ?? '#94a3b8'}`,
                        }}
                        title={`${a.start}–${a.end} ${a.patient.name} · ${a.status_label}`}
                    >
                        <span className="font-semibold tabular-nums">{a.start}</span> <span className="font-medium">{a.patient.name}</span>
                        <span className="text-muted-foreground block truncate">
                            {a.service ?? ''}
                            {showProfessional && ` · ${a.professional}`}
                            {a.status !== 'programada' && ` · ${a.status_label}`}
                        </span>
                    </button>
                ))}
            </div>
        </div>
    );
}
