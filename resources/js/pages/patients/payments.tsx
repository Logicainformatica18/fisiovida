import { discountAmount, DiscountFields, type DiscountOption, emptyDiscount } from '@/components/discount-fields';
import { FormField } from '@/components/form-field';
import { OptionSelect } from '@/components/option-select';
import { type PatientHeader } from '@/components/patients/types';
import { PaymentItem } from '@/components/payments/payment-item';
import { type Charge, type PaymentRow } from '@/components/payments/types';
import { ReasonDialog } from '@/components/reason-dialog';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/Textarea';
import PatientLayout from '@/layouts/patient-layout';
import { formatCents, todayIso } from '@/lib/format';
import { type Option } from '@/types';
import { useForm } from '@inertiajs/react';
import { LoaderCircle, Percent, Plus } from 'lucide-react';
import { type FormEventHandler, useState } from 'react';

interface Props {
    patient: PatientHeader;
    debt_cents: number;
    charges: Charge[];
    payments: PaymentRow[];
    methods: Option[];
    discounts: DiscountOption[];
    can: { pay: boolean; manualDiscount: boolean };
}

export default function PatientPayments({ patient, debt_cents, charges, payments, methods, discounts, can }: Props) {
    const pending = charges.filter((c) => c.balance_cents > 0);
    const [paying, setPaying] = useState(false);
    const [discounting, setDiscounting] = useState<Charge | null>(null);
    const [voiding, setVoiding] = useState<PaymentRow | null>(null);

    return (
        <PatientLayout
            patient={patient}
            title="Pagos"
            actions={
                can.pay && (
                    <Button
                        onClick={() => setPaying(true)}
                        disabled={pending.length === 0}
                        title={pending.length === 0 ? 'No hay cargos pendientes' : undefined}
                    >
                        <Plus /> Registrar pago
                    </Button>
                )
            }
        >
            <div className="space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>Deuda pendiente</CardDescription>
                            <CardTitle className={`text-2xl tabular-nums ${debt_cents > 0 ? 'text-red-700 dark:text-red-400' : ''}`}>
                                {formatCents(debt_cents)}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-muted-foreground text-xs">Citas atendidas y paquetes sin pagar por completo.</CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>Pagado (vigente)</CardDescription>
                            <CardTitle className="text-2xl tabular-nums">
                                {formatCents(payments.filter((p) => !p.voided).reduce((sum, p) => sum + p.amount_cents, 0))}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-muted-foreground text-xs">
                            {payments.length} pago(s) registrados{payments.some((p) => p.voided) ? ', incluye anulados' : ''}.
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Cargos pendientes</CardTitle>
                        <CardDescription>Citas (programadas, confirmadas o atendidas) y paquetes con saldo.</CardDescription>
                    </CardHeader>
                    <CardContent className="p-0 sm:px-6 sm:pb-6">
                        {pending.length === 0 ? (
                            <p className="text-muted-foreground px-6 pb-6 text-sm">No hay cargos pendientes.</p>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Concepto</TableHead>
                                        <TableHead className="hidden sm:table-cell">Estado</TableHead>
                                        <TableHead className="text-right">Total</TableHead>
                                        <TableHead className="hidden text-right sm:table-cell">Pagado</TableHead>
                                        <TableHead className="text-right">Saldo</TableHead>
                                        <TableHead className="w-0" />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {pending.map((c) => (
                                        <TableRow key={c.key}>
                                            <TableCell>
                                                <div className="font-medium">{c.description}</div>
                                                {c.discount && (
                                                    <div className="text-muted-foreground text-xs">
                                                        {c.discount.name} ({c.discount.description}): − {formatCents(c.discount_cents)}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell className="hidden sm:table-cell">
                                                <StatusBadge tone={c.is_debt ? 'warning' : 'info'}>{c.status_label}</StatusBadge>
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">{formatCents(c.total_cents)}</TableCell>
                                            <TableCell className="hidden text-right tabular-nums sm:table-cell">
                                                {formatCents(c.paid_cents)}
                                            </TableCell>
                                            <TableCell className="text-right font-medium tabular-nums">{formatCents(c.balance_cents)}</TableCell>
                                            <TableCell>
                                                {c.can_discount && can.pay && (discounts.length > 0 || can.manualDiscount) && (
                                                    <Button variant="ghost" size="sm" onClick={() => setDiscounting(c)} title="Aplicar descuento">
                                                        <Percent /> <span className="sr-only sm:not-sr-only">Descuento</span>
                                                    </Button>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Historial de pagos</CardTitle>
                        <CardDescription>Los pagos no se borran: el administrador puede anularlos con un motivo.</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {payments.length === 0 && <p className="text-muted-foreground text-sm">Sin pagos registrados.</p>}
                        {payments.map((p) => (
                            <PaymentItem key={p.id} payment={p} onVoid={() => setVoiding(p)} />
                        ))}
                    </CardContent>
                </Card>
            </div>

            {paying && <PayDialog patientId={patient.id} charges={pending} methods={methods} onClose={() => setPaying(false)} />}
            {discounting && (
                <DiscountDialog
                    patientId={patient.id}
                    charge={discounting}
                    discounts={discounts}
                    allowManual={can.manualDiscount}
                    onClose={() => setDiscounting(null)}
                />
            )}
            {voiding && (
                <ReasonDialog
                    url={route('patients.payments.void', [patient.id, voiding.id])}
                    title={`Anular pago ${voiding.number}`}
                    description="El pago queda registrado como anulado y deja de contar para los saldos. Esta acción no se puede deshacer."
                    confirmLabel="Anular pago"
                    onClose={() => setVoiding(null)}
                />
            )}
        </PatientLayout>
    );
}

function PayDialog({ patientId, charges, methods, onClose }: { patientId: number; charges: Charge[]; methods: Option[]; onClose: () => void }) {
    const [amounts, setAmounts] = useState<Record<string, string>>(() =>
        charges.length === 1 ? { [charges[0].key]: (charges[0].balance_cents / 100).toFixed(2) } : {},
    );
    const { data, setData, post, processing, errors, transform } = useForm({
        paid_on: todayIso(),
        method: 'efectivo',
        reference: '',
        notes: '',
    });

    const selected = charges.filter((c) => amounts[c.key] !== undefined);
    const total = selected.reduce((sum, c) => sum + Math.round(Number(amounts[c.key] || 0) * 100), 0);
    const allErrors = errors as Record<string, string>;

    const toggle = (c: Charge, on: boolean) =>
        setAmounts((current) => {
            const next = { ...current };
            if (on) next[c.key] = (c.balance_cents / 100).toFixed(2);
            else delete next[c.key];
            return next;
        });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        transform((d) => ({ ...d, allocations: selected.map((c) => ({ type: c.type, id: c.id, amount: amounts[c.key] })) }));
        post(route('patients.payments.store', patientId), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Registrar pago</DialogTitle>
                        <DialogDescription>Marca los cargos que se pagan y ajusta el monto si el pago es parcial.</DialogDescription>
                    </DialogHeader>

                    <div className="divide-y rounded-md border">
                        {charges.map((c) => {
                            const index = selected.findIndex((s) => s.key === c.key);
                            const error = index >= 0 ? allErrors[`allocations.${index}.amount`] : undefined;
                            return (
                                <div key={c.key} className="flex flex-wrap items-center gap-3 p-3">
                                    <Checkbox
                                        id={`c-${c.key}`}
                                        checked={amounts[c.key] !== undefined}
                                        onCheckedChange={(v) => toggle(c, v === true)}
                                    />
                                    <label htmlFor={`c-${c.key}`} className="min-w-0 flex-1 text-sm">
                                        <span className="font-medium">{c.description}</span>
                                        <span className="text-muted-foreground block text-xs">
                                            {c.status_label} · saldo {formatCents(c.balance_cents)}
                                        </span>
                                    </label>
                                    <div className="w-32">
                                        <Input
                                            aria-label={`Monto para ${c.description}`}
                                            inputMode="decimal"
                                            disabled={amounts[c.key] === undefined}
                                            value={amounts[c.key] ?? ''}
                                            onChange={(e) => setAmounts((cur) => ({ ...cur, [c.key]: e.target.value }))}
                                            className="text-right tabular-nums"
                                        />
                                    </div>
                                    {error && <p className="w-full text-xs text-red-600">{error}</p>}
                                </div>
                            );
                        })}
                    </div>
                    {allErrors.allocations && <p className="text-sm text-red-600">{allErrors.allocations}</p>}

                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField id="paid_on" label="Fecha" error={errors.paid_on} required>
                            <Input
                                id="paid_on"
                                type="date"
                                max={todayIso()}
                                value={data.paid_on}
                                onChange={(e) => setData('paid_on', e.target.value)}
                            />
                        </FormField>
                        <FormField id="method" label="Método" error={errors.method} required>
                            <OptionSelect id="method" value={data.method} onChange={(v) => setData('method', v)} options={methods} />
                        </FormField>
                        <FormField id="reference" label="N.° de operación" error={errors.reference}>
                            <Input id="reference" value={data.reference} maxLength={60} onChange={(e) => setData('reference', e.target.value)} />
                        </FormField>
                        <FormField id="notes" label="Nota" error={errors.notes}>
                            <Textarea id="notes" rows={1} value={data.notes} maxLength={500} onChange={(e) => setData('notes', e.target.value)} />
                        </FormField>
                    </div>

                    <DialogFooter className="items-center gap-2 sm:justify-between">
                        <p className="text-sm">
                            Total: <span className="text-lg font-semibold tabular-nums">{formatCents(total)}</span>
                        </p>
                        <div className="flex gap-2">
                            <Button type="button" variant="secondary" onClick={onClose}>
                                Cancelar
                            </Button>
                            <Button type="submit" disabled={processing || total <= 0}>
                                {processing && <LoaderCircle className="animate-spin" />}
                                Registrar pago
                            </Button>
                        </div>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function DiscountDialog({
    patientId,
    charge,
    discounts,
    allowManual,
    onClose,
}: {
    patientId: number;
    charge: Charge;
    discounts: DiscountOption[];
    allowManual: boolean;
    onClose: () => void;
}) {
    const { data, setData, post, processing, errors } = useForm({ ...emptyDiscount });
    const amount = discountAmount(data, discounts, charge.list_cents);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('patients.payments.discount', [patientId, charge.id]), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Descuento en la cita</DialogTitle>
                        <DialogDescription>{charge.description}</DialogDescription>
                    </DialogHeader>
                    <DiscountFields
                        data={data}
                        setData={(k, v) => setData(k, v)}
                        errors={errors}
                        options={discounts}
                        allowManual={allowManual}
                        baseCents={charge.list_cents}
                    />
                    <p className="text-sm">
                        Precio {formatCents(charge.list_cents)} − {formatCents(amount)} ={' '}
                        <span className="font-semibold">{formatCents(charge.list_cents - amount)}</span>
                    </p>
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="secondary" onClick={onClose}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing || amount <= 0}>
                            {processing && <LoaderCircle className="animate-spin" />}
                            Aplicar descuento
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
