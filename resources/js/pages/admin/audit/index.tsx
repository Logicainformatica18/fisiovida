import { FilterSelect } from '@/components/filter-select';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { StatusBadge, type StatusTone } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useFilters } from '@/hooks/use-filters';
import AppLayout from '@/layouts/app-layout';
import { formatDateTime } from '@/lib/format';
import { type BreadcrumbItem, type Option, type Paginated } from '@/types';
import { Head } from '@inertiajs/react';
import { X } from 'lucide-react';

interface Log {
    id: number;
    created_at: string;
    user: string | null;
    event: string;
    event_label: string;
    type_label: string | null;
    auditable_id: number | null;
    changed_fields: string[];
    meta: Record<string, string>;
    ip_address: string | null;
}

interface Props {
    logs: Paginated<Log>;
    filters: { user: string; event: string; type: string; from: string; to: string };
    users: Option[];
    events: Option[];
    types: Option[];
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Auditoría', href: '/admin/auditoria' }];

const eventTone: Record<string, StatusTone> = {
    created: 'success',
    updated: 'info',
    deleted: 'danger',
    restored: 'warning',
    login_failed: 'danger',
};

export default function AuditIndex({ logs, filters: initialFilters, users, events, types }: Props) {
    const { filters, setFilter, reset, hasFilters } = useFilters(initialFilters);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Auditoría" />

            <div className="flex flex-col gap-4 p-4">
                <PageHeader
                    title="Auditoría"
                    description="Quién hizo qué y cuándo. Solo se registran los nombres de los campos modificados, nunca sus valores."
                />

                <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_10rem_10rem_auto] lg:items-end">
                    <FilterSelect value={filters.user} onChange={(v) => setFilter('user', v)} options={users} allLabel="Todos los usuarios" />
                    <FilterSelect value={filters.event} onChange={(v) => setFilter('event', v)} options={events} allLabel="Todas las acciones" />
                    <FilterSelect value={filters.type} onChange={(v) => setFilter('type', v)} options={types} allLabel="Todos los registros" />
                    <div className="grid gap-1">
                        <Label htmlFor="from" className="text-muted-foreground text-xs">
                            Desde
                        </Label>
                        <Input id="from" type="date" value={filters.from} onChange={(e) => setFilter('from', e.target.value)} />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="to" className="text-muted-foreground text-xs">
                            Hasta
                        </Label>
                        <Input id="to" type="date" value={filters.to} onChange={(e) => setFilter('to', e.target.value)} />
                    </div>
                    {hasFilters && (
                        <Button variant="ghost" onClick={reset}>
                            <X /> Limpiar
                        </Button>
                    )}
                </div>

                <div className="rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Usuario</TableHead>
                                <TableHead>Acción</TableHead>
                                <TableHead>Registro</TableHead>
                                <TableHead className="hidden md:table-cell">Campos / detalle</TableHead>
                                <TableHead className="hidden lg:table-cell">IP</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {logs.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={6} className="text-muted-foreground py-8 text-center">
                                        No hay registros con esos filtros.
                                    </TableCell>
                                </TableRow>
                            )}
                            {logs.data.map((log) => (
                                <TableRow key={log.id}>
                                    <TableCell className="whitespace-nowrap tabular-nums">{formatDateTime(log.created_at)}</TableCell>
                                    <TableCell>{log.user ?? <span className="text-muted-foreground">—</span>}</TableCell>
                                    <TableCell>
                                        <StatusBadge tone={eventTone[log.event] ?? 'neutral'}>{log.event_label}</StatusBadge>
                                    </TableCell>
                                    <TableCell className="whitespace-nowrap">
                                        {log.type_label ? (
                                            <>
                                                {log.type_label}
                                                {log.auditable_id && <span className="text-muted-foreground"> #{log.auditable_id}</span>}
                                            </>
                                        ) : (
                                            <span className="text-muted-foreground">—</span>
                                        )}
                                    </TableCell>
                                    <TableCell className="hidden max-w-sm md:table-cell">
                                        <span className="text-muted-foreground text-xs break-words">
                                            {[...log.changed_fields, ...Object.entries(log.meta).map(([k, v]) => `${k}: ${v}`)].join(', ') || '—'}
                                        </span>
                                    </TableCell>
                                    <TableCell className="text-muted-foreground hidden text-xs lg:table-cell">{log.ip_address ?? '—'}</TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={logs} />
            </div>
        </AppLayout>
    );
}
