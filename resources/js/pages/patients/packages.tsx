import { DiscountFields, type DiscountOption, emptyDiscount } from '@/components/discount-fields';
import { FormField } from '@/components/form-field';
import { OptionSelect } from '@/components/option-select';
import { PACKAGE_TONE, type PatientPackageRow } from '@/components/packages/types';
import { type PatientHeader } from '@/components/patients/types';
import { ReasonDialog } from '@/components/reason-dialog';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/Textarea';
import PatientLayout from '@/layouts/patient-layout';
import { formatCents, formatDate, todayIso } from '@/lib/format';
import { type Option } from '@/types';
import { useForm } from '@inertiajs/react';
import { Ban, CalendarClock, CheckCheck, LoaderCircle, Plus, Undo2 } from 'lucide-react';
import { type FormEventHandler, type ReactNode, useState } from 'react';

type PlanOption = Option & { price_cents: number; validity_days: number | null };

interface Props {
    patient: PatientHeader;
    packages: PatientPackageRow[];
    plans: PlanOption[];
    discounts: DiscountOption[];
    can: { sell: boolean; manualDiscount: boolean };
}

type Action =
    | { type: 'use'; pkg: PatientPackageRow }
    | { type: 'extend'; pkg: PatientPackageRow }
    | { type: 'cancel'; pkg: PatientPackageRow }
    | { type: 'revert'; pkg: PatientPackageRow; usageId: number };

export default function PatientPackages({ patient, packages, plans, discounts, can }: Props) {
    const [selling, setSelling] = useState(false);
    const [action, setAction] = useState<Action | null>(null);
    const close = () => setAction(null);

    return (
        <PatientLayout
            patient={patient}
            title="Paquetes"
            actions={
                can.sell && (
                    <Button
                        onClick={() => setSelling(true)}
                        disabled={plans.length === 0}
                        title={plans.length === 0 ? 'No hay paquetes en el catálogo' : undefined}
                    >
                        <Plus /> Vender paquete
                    </Button>
                )
            }
        >
            <div className="space-y-4">
                {packages.length === 0 && (
                    <Card>
                        <CardContent className="text-muted-foreground py-10 text-center text-sm">El paciente no tiene paquetes.</CardContent>
                    </Card>
                )}
                {packages.map((p) => (
                    <PackageCard key={p.id} pkg={p} onAction={setAction} />
                ))}
            </div>

            {selling && (
                <SellDialog
                    patientId={patient.id}
                    plans={plans}
                    discounts={discounts}
                    allowManual={can.manualDiscount}
                    onClose={() => setSelling(false)}
                />
            )}
            {action?.type === 'use' && <UseDialog patientId={patient.id} pkg={action.pkg} onClose={close} />}
            {action?.type === 'extend' && <ExtendDialog patientId={patient.id} pkg={action.pkg} onClose={close} />}
            {action?.type === 'cancel' && (
                <ReasonDialog
                    url={route('patients.packages.cancel', [patient.id, action.pkg.id])}
                    title="Anular paquete"
                    description="El paquete dejará de poder usarse. No se borra nada; los pagos se revisan en Pagos."
                    confirmLabel="Anular"
                    onClose={close}
                />
            )}
            {action?.type === 'revert' && (
                <ReasonDialog
                    url={route('patients.packages.revert', [patient.id, action.pkg.id, action.usageId])}
                    title="Devolver sesión al paquete"
                    description="La sesión vuelve a estar disponible. Queda registrado quién y por qué."
                    confirmLabel="Devolver sesión"
                    destructive={false}
                    onClose={close}
                />
            )}
        </PatientLayout>
    );
}

function PackageCard({ pkg: p, onAction }: { pkg: PatientPackageRow; onAction: (a: Action) => void }) {
    const percent = Math.round((p.sessions_used / p.sessions_total) * 100);

    return (
        <Card>
            <CardHeader className="flex flex-col gap-2 space-y-0 sm:flex-row sm:items-start sm:justify-between">
                <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <CardTitle className="text-base">{p.name}</CardTitle>
                        <StatusBadge tone={PACKAGE_TONE[p.status]}>{p.status_label}</StatusBadge>
                    </div>
                    <CardDescription>
                        {p.service} · Comprado el {formatDate(p.purchased_on)}
                        {p.sold_by && ` por ${p.sold_by}`} · {p.expires_on ? `Vence el ${formatDate(p.expires_on)}` : 'Sin vencimiento'}
                    </CardDescription>
                </div>
                <div className="flex flex-wrap gap-2">
                    {p.can.use && (
                        <Button size="sm" onClick={() => onAction({ type: 'use', pkg: p })}>
                            <CheckCheck /> Registrar sesión
                        </Button>
                    )}
                    {p.can.extend && (
                        <Button size="sm" variant="outline" onClick={() => onAction({ type: 'extend', pkg: p })}>
                            <CalendarClock /> Ampliar vencimiento
                        </Button>
                    )}
                    {p.can.cancel && (
                        <Button size="sm" variant="ghost" onClick={() => onAction({ type: 'cancel', pkg: p })}>
                            <Ban className="text-red-600" /> Anular
                        </Button>
                    )}
                </div>
            </CardHeader>
            <CardContent className="space-y-3 text-sm">
                <div>
                    <div className="mb-1 flex justify-between">
                        <span>
                            {p.sessions_used} de {p.sessions_total} sesiones usadas
                        </span>
                        <span className="font-medium">{p.sessions_remaining} disponibles</span>
                    </div>
                    <div
                        className="bg-muted h-2 overflow-hidden rounded"
                        role="progressbar"
                        aria-valuenow={percent}
                        aria-valuemin={0}
                        aria-valuemax={100}
                    >
                        <div className="bg-primary h-full" style={{ width: `${percent}%` }} />
                    </div>
                </div>
                <div className="flex flex-wrap gap-x-6 gap-y-1">
                    <Money label="Precio">{formatCents(p.list_price_cents)}</Money>
                    {p.discount_cents > 0 && (
                        <Money label={`Descuento${p.discount ? ` (${p.discount.name}, ${p.discount.description})` : ''}`}>
                            − {formatCents(p.discount_cents)}
                        </Money>
                    )}
                    <Money label="Total">{formatCents(p.total_cents)}</Money>
                    {!p.cancelled_at && <Money label="Pagado">{formatCents(p.paid_cents)}</Money>}
                    {!p.cancelled_at && p.balance_cents > 0 && <Money label="Saldo">{formatCents(p.balance_cents)}</Money>}
                </div>
                {p.cancelled_at && <p className="text-red-700 dark:text-red-400">Anulado: {p.cancel_reason}</p>}
                {p.extensions.map((e, i) => (
                    <p key={i} className="text-muted-foreground text-xs">
                        Vencimiento ampliado de {formatDate(e.previous)} a {formatDate(e.new)} por {e.by ?? '—'}: {e.reason}
                    </p>
                ))}
                {p.usages.length > 0 && (
                    <details>
                        <summary className="text-muted-foreground cursor-pointer text-xs select-none">
                            Sesiones registradas ({p.usages.length})
                        </summary>
                        <ul className="mt-2 divide-y rounded border">
                            {p.usages.map((u) => (
                                <li key={u.id} className="flex items-center justify-between gap-2 px-3 py-2 text-xs">
                                    <span className={u.reverted ? 'text-muted-foreground line-through' : ''}>
                                        {formatDate(u.used_on)} · {u.registered_by ?? '—'}
                                        {u.note && ` · ${u.note}`}
                                    </span>
                                    {u.reverted ? (
                                        <span className="text-muted-foreground">Devuelta: {u.revert_reason}</span>
                                    ) : (
                                        p.can.revert && (
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => onAction({ type: 'revert', pkg: p, usageId: u.id })}
                                                title="Devolver sesión"
                                            >
                                                <Undo2 />
                                            </Button>
                                        )
                                    )}
                                </li>
                            ))}
                        </ul>
                    </details>
                )}
            </CardContent>
        </Card>
    );
}

function Money({ label, children }: { label: string; children: ReactNode }) {
    return (
        <span>
            <span className="text-muted-foreground">{label}: </span>
            <span className="font-medium tabular-nums">{children}</span>
        </span>
    );
}

function DialogShell({
    title,
    description,
    onClose,
    onSubmit,
    processing,
    children,
    submitLabel,
}: {
    title: string;
    description?: string;
    onClose: () => void;
    onSubmit: FormEventHandler;
    processing: boolean;
    children: ReactNode;
    submitLabel: string;
}) {
    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <form onSubmit={onSubmit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        {description && <DialogDescription>{description}</DialogDescription>}
                    </DialogHeader>
                    {children}
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="secondary" onClick={onClose}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="animate-spin" />}
                            {submitLabel}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function SellDialog({
    patientId,
    plans,
    discounts,
    allowManual,
    onClose,
}: {
    patientId: number;
    plans: PlanOption[];
    discounts: DiscountOption[];
    allowManual: boolean;
    onClose: () => void;
}) {
    const { data, setData, post, processing, errors } = useForm({
        package_plan_id: plans[0]?.value ?? '',
        purchased_on: todayIso(),
        ...emptyDiscount,
    });
    const plan = plans.find((p) => p.value === data.package_plan_id);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('patients.packages.store', patientId), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <DialogShell
            title="Vender paquete"
            description="El pago (total o parcial) se registra en Pagos."
            onClose={onClose}
            onSubmit={submit}
            processing={processing}
            submitLabel="Registrar venta"
        >
            <FormField id="package_plan_id" label="Paquete" error={errors.package_plan_id} required>
                <OptionSelect id="package_plan_id" value={data.package_plan_id} onChange={(v) => setData('package_plan_id', v)} options={plans} />
            </FormField>
            <FormField id="purchased_on" label="Fecha de compra" error={errors.purchased_on} required>
                <Input
                    id="purchased_on"
                    type="date"
                    max={todayIso()}
                    value={data.purchased_on}
                    onChange={(e) => setData('purchased_on', e.target.value)}
                />
            </FormField>
            <DiscountFields
                data={data}
                setData={setData}
                errors={errors}
                options={discounts}
                allowManual={allowManual}
                baseCents={plan?.price_cents ?? null}
            />
            {plan && (
                <p className="text-muted-foreground text-sm">
                    Precio: <span className="text-foreground font-medium">{formatCents(plan.price_cents)}</span>
                    {plan.validity_days ? ` · Vigencia de ${plan.validity_days} días` : ' · Sin vencimiento'}
                </p>
            )}
        </DialogShell>
    );
}

function UseDialog({ patientId, pkg, onClose }: { patientId: number; pkg: PatientPackageRow; onClose: () => void }) {
    const { data, setData, post, processing, errors } = useForm({ used_on: todayIso(), note: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('patients.packages.use', [patientId, pkg.id]), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <DialogShell
            title="Registrar sesión"
            description={`Se descontará 1 sesión de «${pkg.name}» (quedan ${pkg.sessions_remaining}).`}
            onClose={onClose}
            onSubmit={submit}
            processing={processing}
            submitLabel="Descontar sesión"
        >
            <FormField id="used_on" label="Fecha de la sesión" error={errors.used_on} required>
                <Input
                    id="used_on"
                    type="date"
                    min={pkg.purchased_on}
                    max={todayIso()}
                    value={data.used_on}
                    onChange={(e) => setData('used_on', e.target.value)}
                />
            </FormField>
            <FormField id="note" label="Nota (opcional)" error={errors.note}>
                <Textarea id="note" rows={2} className="w-full" value={data.note} onChange={(e) => setData('note', e.target.value)} maxLength={255} />
            </FormField>
        </DialogShell>
    );
}

function ExtendDialog({ patientId, pkg, onClose }: { patientId: number; pkg: PatientPackageRow; onClose: () => void }) {
    const { data, setData, post, processing, errors } = useForm({ expires_on: '', reason: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('patients.packages.extend', [patientId, pkg.id]), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <DialogShell
            title="Ampliar vencimiento"
            description={pkg.expires_on ? `Vence actualmente el ${formatDate(pkg.expires_on)}.` : 'Actualmente no tiene vencimiento.'}
            onClose={onClose}
            onSubmit={submit}
            processing={processing}
            submitLabel="Ampliar"
        >
            <FormField id="expires_on" label="Nuevo vencimiento" error={errors.expires_on} required>
                <Input id="expires_on" type="date" min={todayIso()} value={data.expires_on} onChange={(e) => setData('expires_on', e.target.value)} />
            </FormField>
            <FormField id="reason" label="Motivo" error={errors.reason} required>
                <Textarea
                    id="reason"
                    rows={2}
                    className="w-full"
                    value={data.reason}
                    onChange={(e) => setData('reason', e.target.value)}
                    maxLength={500}
                />
            </FormField>
        </DialogShell>
    );
}
