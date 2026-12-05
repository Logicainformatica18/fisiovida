import { FormField } from '@/components/form-field';
import { OptionSelect } from '@/components/option-select';
import { ReasonDialog } from '@/components/reason-dialog';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/Textarea';
import { formatCents, formatDate, formatWeekday } from '@/lib/format';
import { type Option } from '@/types';
import { Link, router, useForm } from '@inertiajs/react';
import { Ban, Check, CheckCheck, LoaderCircle, Pencil, UserX } from 'lucide-react';
import { type FormEventHandler, type ReactNode, useState } from 'react';
import { toast } from 'sonner';
import { PatientCombobox } from './patient-combobox';
import { type AppointmentItem, type PatientSearchResult, type ServiceOption, STATUS_TONE } from './types';

export interface AppointmentDraft {
    date: string;
    time: string;
    professional_id: string;
}

/** Crear o reprogramar una cita. */
export function AppointmentFormDialog({
    appointment,
    draft,
    professionals,
    services,
    defaultMinutes,
    onClose,
}: {
    appointment: AppointmentItem | null;
    draft: AppointmentDraft;
    professionals: Option[];
    services: ServiceOption[];
    defaultMinutes: number;
    onClose: () => void;
}) {
    const [patient, setPatient] = useState<PatientSearchResult | null>(
        appointment
            ? {
                  id: appointment.patient.id,
                  name: appointment.patient.name ?? '',
                  code: appointment.patient.code ?? '',
                  document: '',
                  phone: appointment.patient.phone,
                  packages: appointment.package_id
                      ? [{ value: String(appointment.package_id), label: appointment.package ?? 'Paquete', service_id: appointment.service_id ?? 0 }]
                      : [],
              }
            : null,
    );

    const { data, setData, post, put, processing, errors } = useForm({
        patient_id: appointment ? String(appointment.patient.id) : '',
        professional_id: appointment ? String(appointment.professional_id) : draft.professional_id,
        service_id: appointment?.service_id ? String(appointment.service_id) : (services[0]?.value ?? ''),
        patient_package_id: appointment?.package_id ? String(appointment.package_id) : '',
        date: appointment?.date ?? draft.date,
        time: appointment?.start ?? draft.time,
        duration_minutes: String(appointment?.duration_minutes ?? services[0]?.duration ?? defaultMinutes),
        notes: appointment?.notes ?? '',
    });
    const err = errors as Record<string, string | undefined>;

    const choosePatient = (p: PatientSearchResult) => {
        setPatient(p);
        setData((d) => ({ ...d, patient_id: String(p.id), patient_package_id: '' }));
    };

    const chooseService = (v: string) => {
        const s = services.find((x) => x.value === v);
        setData((d) => ({ ...d, service_id: v, duration_minutes: s ? String(s.duration) : d.duration_minutes }));
    };

    const choosePackage = (v: string) => {
        const pkg = patient?.packages.find((p) => p.value === v);
        setData((d) => ({ ...d, patient_package_id: v, service_id: pkg ? String(pkg.service_id) : d.service_id }));
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        const opts = { preserveScroll: true, preserveState: true, onSuccess: onClose };
        if (appointment) put(route('agenda.update', appointment.id), opts);
        else post(route('agenda.store'), opts);
    };

    const service = services.find((s) => s.value === data.service_id);

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="max-h-[92svh] overflow-y-auto sm:max-w-lg">
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>{appointment ? 'Reprogramar cita' : 'Nueva cita'}</DialogTitle>
                        <DialogDescription>Se comprueba el horario de atención y que no haya cruces.</DialogDescription>
                    </DialogHeader>
                    <FormField id="patient" label="Paciente" error={errors.patient_id} required>
                        <PatientCombobox id="patient" value={patient} onChange={choosePatient} />
                    </FormField>
                    <FormField id="professional_id" label="Profesional" error={errors.professional_id} required>
                        <OptionSelect
                            id="professional_id"
                            value={data.professional_id}
                            onChange={(v) => setData('professional_id', v)}
                            options={professionals}
                        />
                    </FormField>
                    {patient && patient.packages.length > 0 && (
                        <FormField
                            id="patient_package_id"
                            label="Usar paquete"
                            error={errors.patient_package_id}
                            hint="La sesión se descuenta al marcar la cita como atendida."
                        >
                            <OptionSelect
                                id="patient_package_id"
                                value={data.patient_package_id}
                                onChange={choosePackage}
                                options={patient.packages}
                                clearable
                                placeholder="Sin paquete"
                            />
                        </FormField>
                    )}
                    <FormField id="service_id" label="Servicio" error={errors.service_id} required={!data.patient_package_id}>
                        <OptionSelect id="service_id" value={data.service_id} onChange={chooseService} options={services} />
                    </FormField>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <FormField id="date" label="Fecha" error={err.date} required>
                            <Input id="date" type="date" value={data.date} onChange={(e) => setData('date', e.target.value)} />
                        </FormField>
                        <FormField id="time" label="Hora" error={err.time} required>
                            <Input id="time" type="time" step={900} value={data.time} onChange={(e) => setData('time', e.target.value)} />
                        </FormField>
                        <FormField id="duration_minutes" label="Duración (min)" error={err.duration_minutes} required>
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
                    </div>
                    <FormField id="notes" label="Nota" error={errors.notes}>
                        <Textarea
                            id="notes"
                            rows={2}
                            className="w-full"
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                            maxLength={500}
                        />
                    </FormField>
                    {!data.patient_package_id && service && (
                        <p className="text-muted-foreground text-sm">Precio: {formatCents(service.price_cents)}</p>
                    )}
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="secondary" onClick={onClose}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing || !data.patient_id}>
                            {processing && <LoaderCircle className="animate-spin" />}
                            {appointment ? 'Guardar' : 'Agendar'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

/** Detalle de una cita con sus acciones. */
export function AppointmentDetailDialog({
    appointment: a,
    onClose,
    onEdit,
}: {
    appointment: AppointmentItem;
    onClose: () => void;
    onEdit: () => void;
}) {
    const [busy, setBusy] = useState(false);
    const [cancelling, setCancelling] = useState(false);

    const setStatus = (status: string) =>
        router.post(
            route('agenda.status', a.id),
            { status },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
                onSuccess: onClose,
                onError: (errors) => toast.error(Object.values(errors)[0] ?? 'No se pudo cambiar el estado.'),
            },
        );

    if (cancelling) {
        return (
            <ReasonDialog
                url={route('agenda.cancel', a.id)}
                title="Cancelar cita"
                description="El horario quedará libre. La cita no se borra."
                confirmLabel="Cancelar cita"
                onClose={onClose}
            />
        );
    }

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        {a.patient.name}
                        <StatusBadge tone={STATUS_TONE[a.status]}>{a.status_label}</StatusBadge>
                    </DialogTitle>
                    <DialogDescription>
                        {formatWeekday(a.date)} {formatDate(a.date)} · {a.start}–{a.end}
                    </DialogDescription>
                </DialogHeader>
                <dl className="space-y-1 text-sm">
                    <Row label="Historia">
                        <Link href={route('patients.show', a.patient.id)} className="underline underline-offset-4">
                            {a.patient.code}
                        </Link>
                    </Row>
                    {a.patient.phone && <Row label="Teléfono">{a.patient.phone}</Row>}
                    <Row label="Profesional">{a.professional ?? '—'}</Row>
                    <Row label="Servicio">{a.service ?? '—'}</Row>
                    {a.package && <Row label="Paquete">{a.package}</Row>}
                    <Row label="Precio">{a.package ? 'Incluido en el paquete' : formatCents(a.price_cents)}</Row>
                    {a.notes && <Row label="Nota">{a.notes}</Row>}
                    {a.cancel_reason && <Row label="Motivo de cancelación">{a.cancel_reason}</Row>}
                </dl>
                {a.can.changeStatus && (
                    <div className="flex flex-wrap gap-2">
                        {a.status === 'programada' && (
                            <Button size="sm" variant="outline" disabled={busy} onClick={() => setStatus('confirmada')}>
                                <Check /> Confirmar
                            </Button>
                        )}
                        {a.status !== 'atendida' && (
                            <Button size="sm" disabled={busy} onClick={() => setStatus('atendida')}>
                                <CheckCheck /> Atendida
                            </Button>
                        )}
                        {a.status !== 'no_asistio' && (
                            <Button size="sm" variant="outline" disabled={busy} onClick={() => setStatus('no_asistio')}>
                                <UserX /> No asistió
                            </Button>
                        )}
                        {(a.status === 'atendida' || a.status === 'no_asistio') && (
                            <Button size="sm" variant="ghost" disabled={busy} onClick={() => setStatus('programada')}>
                                Volver a programada
                            </Button>
                        )}
                    </div>
                )}
                <DialogFooter className="gap-2 sm:justify-between">
                    {a.can.cancel ? (
                        <Button variant="ghost" onClick={() => setCancelling(true)}>
                            <Ban className="text-red-600" /> Cancelar cita
                        </Button>
                    ) : (
                        <span />
                    )}
                    {a.can.update && (
                        <Button variant="outline" onClick={onEdit}>
                            <Pencil /> Reprogramar
                        </Button>
                    )}
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="grid grid-cols-[8rem_1fr] gap-2">
            <dt className="text-muted-foreground">{label}</dt>
            <dd>{children}</dd>
        </div>
    );
}
