import { FilterSelect } from '@/components/filter-select';
import { PageHeader } from '@/components/page-header';
import { PaymentItem } from '@/components/payments/payment-item';
import { type PaymentRow } from '@/components/payments/types';
import { ReasonDialog } from '@/components/reason-dialog';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFilters } from '@/hooks/use-filters';
import AppLayout from '@/layouts/app-layout';
import { formatCents, formatDate } from '@/lib/format';
import { type BreadcrumbItem, type Option } from '@/types';
import { Head } from '@inertiajs/react';
import { useState } from 'react';

interface Props {
    filters: { desde: string; hasta: string; metodo: string };
    payments: PaymentRow[];
    totals: {
        total_cents: number;
        count: number;
        voided: number;
        by_method: { method: string; label: string; count: number; total_cents: number }[];
    };
    methods: Option[];
    can: { range: boolean };
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Caja', href: '/caja' }];

export default function Cash({ filters: initial, payments, totals, methods, can }: Props) {
    const { filters, setFilter } = useFilters(initial);
    const [voiding, setVoiding] = useState<PaymentRow | null>(null);
    const single = filters.desde === filters.hasta || !can.range;
    const period = single ? formatDate(filters.desde) : `${formatDate(filters.desde)} al ${formatDate(filters.hasta)}`;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Caja" />
            <div className="flex flex-col gap-4 p-4">
                <PageHeader
                    title="Caja"
                    description={can.range ? 'Pagos e ingresos por día o por rango de fechas.' : 'Pagos registrados en el día (cierre de caja).'}
                />

                <div className="grid gap-2 sm:grid-cols-3 lg:max-w-3xl lg:items-end">
                    <div className="grid gap-1">
                        <Label htmlFor="desde" className="text-muted-foreground text-xs">
                            {can.range ? 'Desde' : 'Día'}
                        </Label>
                        <Input
                            id="desde"
                            type="date"
                            value={filters.desde}
                            onChange={(e) => {
                                setFilter('desde', e.target.value);
                                if (!can.range) setFilter('hasta', e.target.value);
                            }}
                        />
                    </div>
                    {can.range && (
                        <div className="grid gap-1">
                            <Label htmlFor="hasta" className="text-muted-foreground text-xs">
                                Hasta
                            </Label>
                            <Input id="hasta" type="date" value={filters.hasta} onChange={(e) => setFilter('hasta', e.target.value)} />
                        </div>
                    )}
                    <FilterSelect value={filters.metodo} onChange={(v) => setFilter('metodo', v)} options={methods} allLabel="Todos los métodos" />
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>Total cobrado · {period}</CardDescription>
                            <CardTitle className="text-2xl tabular-nums">{formatCents(totals.total_cents)}</CardTitle>
                        </CardHeader>
                        <CardContent className="text-muted-foreground text-xs">
                            {totals.count} pago(s) vigentes{totals.voided > 0 ? ` · ${totals.voided} anulado(s), no suman` : ''}
                        </CardContent>
                    </Card>
                    <Card className="lg:col-span-2">
                        <CardHeader className="pb-2">
                            <CardDescription>Por método</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <dl className="grid grid-cols-2 gap-x-6 gap-y-1 text-sm sm:grid-cols-3">
                                {totals.by_method.map((m) => (
                                    <div key={m.method} className="flex justify-between gap-2">
                                        <dt className="text-muted-foreground">
                                            {m.label} ({m.count})
                                        </dt>
                                        <dd className="font-medium tabular-nums">{formatCents(m.total_cents)}</dd>
                                    </div>
                                ))}
                            </dl>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Pagos</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {payments.length === 0 && <p className="text-muted-foreground text-sm">No hay pagos en este periodo.</p>}
                        {payments.map((p) => (
                            <PaymentItem key={p.id} payment={p} onVoid={() => setVoiding(p)} showPatient />
                        ))}
                    </CardContent>
                </Card>
            </div>
            {voiding && voiding.patient && (
                <ReasonDialog
                    url={route('patients.payments.void', [voiding.patient.id, voiding.id])}
                    title={`Anular pago ${voiding.number}`}
                    description="El pago queda registrado como anulado y deja de contar para los saldos y la caja."
                    confirmLabel="Anular pago"
                    onClose={() => setVoiding(null)}
                />
            )}
        </AppLayout>
    );
}
