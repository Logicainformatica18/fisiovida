import { FormField } from '@/components/form-field';
import { OptionSelect } from '@/components/option-select';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { formatCents, formatDate, formatDateTime, todayIso } from '@/lib/format';
import { type BreadcrumbItem, type Option } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle, Pencil, Plus } from 'lucide-react';
import { type FormEventHandler, useState } from 'react';

interface ServiceRow {
    id: number;
    name: string;
    description: string | null;
    duration_minutes: number;
    price_cents: number;
    price: string;
    color: string | null;
    is_active: boolean;
}

interface PlanRow {
    id: number;
    name: string;
    service_id: number;
    service: string | null;
    sessions: number;
    price_cents: number;
    price: string;
    validity_days: number | null;
    is_active: boolean;
}

interface DiscountRow {
    id: number;
    name: string;
    type: string;
    value: string;
    description: string;
    valid_from: string;
    valid_until: string | null;
    is_active: boolean;
    is_available: boolean;
}

interface AppliedDiscount {
    name: string;
    description: string;
    amount_cents: number;
    is_manual: boolean;
    reason: string | null;
    applied_by: string | null;
    applied_at: string | null;
    target: string;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Catálogo', href: '/admin/catalogo' }];

export default function Catalog({
    services,
    plans,
    discounts,
    discountTypes,
    recentDiscounts,
}: {
    services: ServiceRow[];
    plans: PlanRow[];
    discounts: DiscountRow[];
    discountTypes: Option[];
    recentDiscounts: AppliedDiscount[];
}) {
    const [service, setService] = useState<ServiceRow | 'new' | null>(null);
    const [plan, setPlan] = useState<PlanRow | 'new' | null>(null);
    const [discount, setDiscount] = useState<DiscountRow | 'new' | null>(null);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Catálogo" />
            <div className="flex flex-col gap-4 p-4">
                <PageHeader
                    title="Catálogo"
                    description="Servicios y paquetes de sesiones. Lo que se desactiva deja de ofrecerse, pero se conserva."
                />

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0">
                        <CardTitle className="text-base">Servicios</CardTitle>
                        <Button size="sm" onClick={() => setService('new')}>
                            <Plus /> Nuevo servicio
                        </Button>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Servicio</TableHead>
                                    <TableHead className="text-right">Duración</TableHead>
                                    <TableHead className="text-right">Precio</TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {services.length === 0 && (
                                    <TableRow>
                                        <TableCell colSpan={5} className="text-muted-foreground text-center">
                                            Aún no hay servicios.
                                        </TableCell>
                                    </TableRow>
                                )}
                                {services.map((s) => (
                                    <TableRow key={s.id}>
                                        <TableCell>
                                            <div className="flex items-center gap-2">
                                                {s.color && <span className="inline-block size-3 rounded-full" style={{ background: s.color }} />}
                                                <span className="font-medium">{s.name}</span>
                                            </div>
                                            {s.description && <p className="text-muted-foreground text-xs">{s.description}</p>}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">{s.duration_minutes} min</TableCell>
                                        <TableCell className="text-right tabular-nums">{formatCents(s.price_cents)}</TableCell>
                                        <TableCell>
                                            <StatusBadge tone={s.is_active ? 'success' : 'neutral'}>
                                                {s.is_active ? 'Activo' : 'Inactivo'}
                                            </StatusBadge>
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Button variant="ghost" size="sm" onClick={() => setService(s)} title="Editar">
                                                <Pencil />
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0">
                        <CardTitle className="text-base">Paquetes de sesiones</CardTitle>
                        <Button size="sm" onClick={() => setPlan('new')} disabled={services.length === 0}>
                            <Plus /> Nuevo paquete
                        </Button>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Paquete</TableHead>
                                    <TableHead>Servicio</TableHead>
                                    <TableHead className="text-right">Sesiones</TableHead>
                                    <TableHead className="text-right">Precio</TableHead>
                                    <TableHead>Vigencia</TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {plans.length === 0 && (
                                    <TableRow>
                                        <TableCell colSpan={7} className="text-muted-foreground text-center">
                                            Aún no hay paquetes.
                                        </TableCell>
                                    </TableRow>
                                )}
                                {plans.map((p) => (
                                    <TableRow key={p.id}>
                                        <TableCell className="font-medium">{p.name}</TableCell>
                                        <TableCell>{p.service}</TableCell>
                                        <TableCell className="text-right tabular-nums">{p.sessions}</TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {formatCents(p.price_cents)}
                                            <span className="text-muted-foreground block text-xs">
                                                {formatCents(Math.round(p.price_cents / p.sessions))} c/u
                                            </span>
                                        </TableCell>
                                        <TableCell>{p.validity_days ? `${p.validity_days} días` : 'Sin vencimiento'}</TableCell>
                                        <TableCell>
                                            <StatusBadge tone={p.is_active ? 'success' : 'neutral'}>
                                                {p.is_active ? 'Activo' : 'Inactivo'}
                                            </StatusBadge>
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Button variant="ghost" size="sm" onClick={() => setPlan(p)} title="Editar">
                                                <Pencil />
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0">
                        <CardTitle className="text-base">Descuentos</CardTitle>
                        <Button size="sm" onClick={() => setDiscount('new')}>
                            <Plus /> Nuevo descuento
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-6">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Descuento</TableHead>
                                    <TableHead>Valor</TableHead>
                                    <TableHead>Vigencia</TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {discounts.length === 0 && (
                                    <TableRow>
                                        <TableCell colSpan={5} className="text-muted-foreground text-center">
                                            Aún no hay descuentos. Cualquier rol puede aplicar los descuentos vigentes; los manuales, solo el
                                            administrador.
                                        </TableCell>
                                    </TableRow>
                                )}
                                {discounts.map((d) => (
                                    <TableRow key={d.id}>
                                        <TableCell className="font-medium">{d.name}</TableCell>
                                        <TableCell>{d.description}</TableCell>
                                        <TableCell>
                                            {formatDate(d.valid_from)} – {d.valid_until ? formatDate(d.valid_until) : 'sin fin'}
                                        </TableCell>
                                        <TableCell>
                                            <StatusBadge tone={d.is_available ? 'success' : 'neutral'}>
                                                {d.is_available ? 'Vigente' : d.is_active ? 'Fuera de fecha' : 'Inactivo'}
                                            </StatusBadge>
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Button variant="ghost" size="sm" onClick={() => setDiscount(d)} title="Editar">
                                                <Pencil />
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>

                        {recentDiscounts.length > 0 && (
                            <div className="space-y-2">
                                <h3 className="text-sm font-medium">Últimos descuentos aplicados</h3>
                                <ul className="divide-y rounded-md border text-sm">
                                    {recentDiscounts.map((a, i) => (
                                        <li key={i} className="flex flex-wrap justify-between gap-2 px-3 py-2">
                                            <span>
                                                {a.name} ({a.description}) · {a.target}
                                                {a.reason && <span className="text-muted-foreground"> · {a.reason}</span>}
                                            </span>
                                            <span className="text-muted-foreground">
                                                − {formatCents(a.amount_cents)} · {a.applied_by ?? '—'} · {formatDateTime(a.applied_at)}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            {discount && <DiscountDialog discount={discount === 'new' ? null : discount} types={discountTypes} onClose={() => setDiscount(null)} />}
            {service && <ServiceDialog service={service === 'new' ? null : service} onClose={() => setService(null)} />}
            {plan && (
                <PlanDialog
                    plan={plan === 'new' ? null : plan}
                    services={services.map((s) => ({ value: String(s.id), label: s.is_active ? s.name : `${s.name} (inactivo)` }))}
                    onClose={() => setPlan(null)}
                />
            )}
        </AppLayout>
    );
}

function ActiveCheckbox({ checked, onChange }: { checked: boolean; onChange: (v: boolean) => void }) {
    return (
        <div className="flex items-center gap-2">
            <Checkbox id="is_active" checked={checked} onCheckedChange={(v) => onChange(v === true)} />
            <Label htmlFor="is_active">Activo (se puede ofrecer)</Label>
        </div>
    );
}

function ServiceDialog({ service, onClose }: { service: ServiceRow | null; onClose: () => void }) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: service?.name ?? '',
        description: service?.description ?? '',
        duration_minutes: String(service?.duration_minutes ?? 60),
        price: service?.price ?? '',
        color: service?.color ?? '#0ea5e9',
        is_active: service?.is_active ?? true,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: onClose };
        if (service) put(route('admin.catalog.services.update', service.id), opts);
        else post(route('admin.catalog.services.store'), opts);
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>{service ? 'Editar servicio' : 'Nuevo servicio'}</DialogTitle>
                    </DialogHeader>
                    <FormField id="name" label="Nombre" error={errors.name} required>
                        <Input
                            id="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            maxLength={120}
                            placeholder="Sesión de fisioterapia"
                        />
                    </FormField>
                    <FormField id="description" label="Descripción" error={errors.description}>
                        <Input id="description" value={data.description} onChange={(e) => setData('description', e.target.value)} maxLength={500} />
                    </FormField>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <FormField id="duration_minutes" label="Duración (min)" error={errors.duration_minutes} required>
                            <Input
                                id="duration_minutes"
                                type="number"
                                min={5}
                                max={480}
                                step={5}
                                value={data.duration_minutes}
                                onChange={(e) => setData('duration_minutes', e.target.value)}
                            />
                        </FormField>
                        <FormField id="price" label="Precio (S/)" error={errors.price} required>
                            <Input
                                id="price"
                                inputMode="decimal"
                                value={data.price}
                                onChange={(e) => setData('price', e.target.value)}
                                placeholder="80.00"
                            />
                        </FormField>
                        <FormField id="color" label="Color en agenda" error={errors.color}>
                            <Input
                                id="color"
                                type="color"
                                value={data.color}
                                onChange={(e) => setData('color', e.target.value)}
                                className="h-9 p-1"
                            />
                        </FormField>
                    </div>
                    <ActiveCheckbox checked={data.is_active} onChange={(v) => setData('is_active', v)} />
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="secondary" onClick={onClose}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="animate-spin" />}
                            Guardar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function PlanDialog({ plan, services, onClose }: { plan: PlanRow | null; services: { value: string; label: string }[]; onClose: () => void }) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: plan?.name ?? '',
        service_id: plan ? String(plan.service_id) : (services[0]?.value ?? ''),
        sessions: String(plan?.sessions ?? 10),
        price: plan?.price ?? '',
        validity_days: plan?.validity_days ? String(plan.validity_days) : '',
        is_active: plan?.is_active ?? true,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: onClose };
        if (plan) put(route('admin.catalog.plans.update', plan.id), opts);
        else post(route('admin.catalog.plans.store'), opts);
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>{plan ? 'Editar paquete' : 'Nuevo paquete'}</DialogTitle>
                    </DialogHeader>
                    <FormField id="plan_name" label="Nombre" error={errors.name} required>
                        <Input
                            id="plan_name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            maxLength={120}
                            placeholder="Paquete 10 sesiones"
                        />
                    </FormField>
                    <FormField id="service_id" label="Servicio" error={errors.service_id} required>
                        <OptionSelect id="service_id" value={data.service_id} onChange={(v) => setData('service_id', v)} options={services} />
                    </FormField>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <FormField id="sessions" label="Sesiones" error={errors.sessions} required>
                            <Input
                                id="sessions"
                                type="number"
                                min={1}
                                max={100}
                                value={data.sessions}
                                onChange={(e) => setData('sessions', e.target.value)}
                            />
                        </FormField>
                        <FormField id="plan_price" label="Precio total (S/)" error={errors.price} required>
                            <Input
                                id="plan_price"
                                inputMode="decimal"
                                value={data.price}
                                onChange={(e) => setData('price', e.target.value)}
                                placeholder="700.00"
                            />
                        </FormField>
                        <FormField id="validity_days" label="Vigencia (días)" error={errors.validity_days} hint="Vacío: no vence">
                            <Input
                                id="validity_days"
                                type="number"
                                min={1}
                                max={730}
                                value={data.validity_days}
                                onChange={(e) => setData('validity_days', e.target.value)}
                            />
                        </FormField>
                    </div>
                    <ActiveCheckbox checked={data.is_active} onChange={(v) => setData('is_active', v)} />
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="secondary" onClick={onClose}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="animate-spin" />}
                            Guardar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function DiscountDialog({ discount, types, onClose }: { discount: DiscountRow | null; types: Option[]; onClose: () => void }) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: discount?.name ?? '',
        type: discount?.type ?? 'porcentaje',
        value: discount?.value ?? '',
        valid_from: discount?.valid_from ?? todayIso(),
        valid_until: discount?.valid_until ?? '',
        is_active: discount?.is_active ?? true,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: onClose };
        if (discount) put(route('admin.catalog.discounts.update', discount.id), opts);
        else post(route('admin.catalog.discounts.store'), opts);
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>{discount ? 'Editar descuento' : 'Nuevo descuento'}</DialogTitle>
                    </DialogHeader>
                    <FormField id="discount_name" label="Nombre" error={errors.name} required>
                        <Input
                            id="discount_name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            maxLength={120}
                            placeholder="Adulto mayor"
                        />
                    </FormField>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField id="discount_type" label="Tipo" error={errors.type} required>
                            <OptionSelect id="discount_type" value={data.type} onChange={(v) => setData('type', v)} options={types} />
                        </FormField>
                        <FormField
                            id="discount_value"
                            label={data.type === 'porcentaje' ? 'Porcentaje (1–100)' : 'Monto (S/)'}
                            error={errors.value}
                            required
                        >
                            <Input id="discount_value" inputMode="decimal" value={data.value} onChange={(e) => setData('value', e.target.value)} />
                        </FormField>
                        <FormField id="valid_from" label="Vigente desde" error={errors.valid_from} required>
                            <Input id="valid_from" type="date" value={data.valid_from} onChange={(e) => setData('valid_from', e.target.value)} />
                        </FormField>
                        <FormField id="valid_until" label="Vigente hasta" error={errors.valid_until} hint="Vacío: sin fecha de fin">
                            <Input id="valid_until" type="date" value={data.valid_until} onChange={(e) => setData('valid_until', e.target.value)} />
                        </FormField>
                    </div>
                    <ActiveCheckbox checked={data.is_active} onChange={(v) => setData('is_active', v)} />
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="secondary" onClick={onClose}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="animate-spin" />}
                            Guardar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
