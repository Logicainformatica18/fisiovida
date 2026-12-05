import { DeleteDialog } from '@/components/clinical/delete-dialog';
import { ClinicalText, PainBadge } from '@/components/clinical/measurements';
import { RevisionsButton } from '@/components/clinical/revisions-dialog';
import { type AssessmentRow, type ClinicalRecordDetail, recordStatusTone } from '@/components/clinical/types';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { FormField } from '@/components/form-field';
import { OptionSelect } from '@/components/option-select';
import { type PatientHeader } from '@/components/patients/types';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/Textarea';
import PatientLayout from '@/layouts/patient-layout';
import { formatDate, formatDateTime, todayIso } from '@/lib/format';
import { type Option } from '@/types';
import { Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ChevronRight, CircleCheck, LineChart, LoaderCircle, Pencil, Plus, RotateCcw, Trash2 } from 'lucide-react';
import { type FormEventHandler, type ReactNode, useState } from 'react';

type LabelKey =
    'chief_complaint' | 'medical_diagnosis' | 'referring_doctor' | 'physio_diagnosis' | 'treatment_goals' | 'treatment_plan' | 'discharge_notes';

interface Props {
    patient: PatientHeader;
    record: ClinicalRecordDetail;
    labels: Record<LabelKey, string>;
    assessments: AssessmentRow[];
    statuses: Option[];
}

export default function ClinicalRecordShow({ patient, record, labels, assessments, statuses }: Props) {
    const [closing, setClosing] = useState(false);
    const [reopening, setReopening] = useState(false);
    const [deleting, setDeleting] = useState(false);
    const [busy, setBusy] = useState(false);

    const reopen = () =>
        router.post(
            route('patients.history.records.reopen', [patient.id, record.id]),
            {},
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => {
                    setBusy(false);
                    setReopening(false);
                },
            },
        );

    return (
        <PatientLayout
            patient={patient}
            title="Episodio clínico"
            actions={
                <>
                    {record.can.viewRevisions && <RevisionsButton url={record.revisions_url} />}
                    <Button variant="outline" asChild>
                        <Link href={route('patients.evolution.index', { patient: patient.id, episodio: record.id })}>
                            <LineChart /> Evolución
                        </Link>
                    </Button>
                    {record.can.update && (
                        <Button variant="outline" asChild>
                            <Link href={route('patients.history.records.edit', [patient.id, record.id])}>
                                <Pencil /> Editar
                            </Link>
                        </Button>
                    )}
                    {record.can.close && (
                        <Button variant="outline" onClick={() => setClosing(true)}>
                            <CircleCheck /> Cerrar episodio
                        </Button>
                    )}
                    {record.can.reopen && (
                        <Button variant="outline" onClick={() => setReopening(true)}>
                            <RotateCcw /> Reabrir
                        </Button>
                    )}
                    {record.can.delete && (
                        <Button variant="ghost" onClick={() => setDeleting(true)} title="Eliminar episodio">
                            <Trash2 className="text-red-600" />
                            <span className="sr-only">Eliminar</span>
                        </Button>
                    )}
                </>
            }
        >
            <div className="space-y-4">
                <Link
                    href={route('patients.history.index', patient.id)}
                    className="text-muted-foreground inline-flex items-center gap-1 text-sm hover:underline"
                >
                    <ArrowLeft className="size-4" /> Historia clínica
                </Link>

                <div className="flex flex-wrap items-center gap-2">
                    <StatusBadge tone={recordStatusTone(record.status)}>{record.status_label}</StatusBadge>
                    <span className="text-muted-foreground text-sm">
                        Inicio {formatDate(record.opened_on)}
                        {record.closed_on && ` · Cierre ${formatDate(record.closed_on)}`} · {record.physiotherapist ?? '—'}
                    </span>
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Motivo y diagnóstico</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <dl className="divide-y text-sm">
                                <Item label={labels.chief_complaint}>
                                    <ClinicalText value={record.chief_complaint} />
                                </Item>
                                <Item label={labels.medical_diagnosis}>
                                    <ClinicalText value={record.medical_diagnosis} />
                                </Item>
                                <Item label={labels.referring_doctor}>
                                    <ClinicalText value={record.referring_doctor} />
                                </Item>
                                <Item label={labels.physio_diagnosis}>
                                    <ClinicalText value={record.physio_diagnosis} />
                                </Item>
                            </dl>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Objetivos y plan</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <dl className="divide-y text-sm">
                                <Item label={labels.treatment_goals}>
                                    <ClinicalText value={record.treatment_goals} />
                                </Item>
                                <Item label={labels.treatment_plan}>
                                    <ClinicalText value={record.treatment_plan} />
                                </Item>
                                {record.status !== 'abierta' && (
                                    <Item label={labels.discharge_notes}>
                                        <ClinicalText value={record.discharge_notes} />
                                    </Item>
                                )}
                                <Item label="Registro">
                                    {formatDateTime(record.created_at)} · {record.created_by ?? '—'}
                                    {record.updated_at && record.updated_at !== record.created_at && (
                                        <span className="text-muted-foreground block text-xs">
                                            Modificado {formatDateTime(record.updated_at)} · {record.updated_by ?? '—'}
                                        </span>
                                    )}
                                </Item>
                            </dl>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0">
                        <CardTitle className="text-base">Evaluaciones</CardTitle>
                        {record.can.addEntries && (
                            <Button size="sm" asChild>
                                <Link href={route('patients.history.assessments.create', [patient.id, record.id])}>
                                    <Plus /> Nueva evaluación
                                </Link>
                            </Button>
                        )}
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {assessments.length === 0 && <p className="text-muted-foreground text-sm">Aún no hay evaluaciones en este episodio.</p>}
                        {assessments.map((a) => (
                            <Link
                                key={a.id}
                                href={route('patients.history.assessments.show', [patient.id, record.id, a.id])}
                                className="hover:bg-muted/50 flex items-center gap-3 rounded-lg border p-3 text-sm transition-colors"
                            >
                                <div className="min-w-0 flex-1">
                                    <p className="font-medium">
                                        {a.type_label} · {formatDate(a.assessed_on)}
                                    </p>
                                    <p className="text-muted-foreground text-xs">
                                        {a.assessor ?? '—'} · ROM: {a.rom_count} · Fuerza: {a.strength_count}
                                    </p>
                                </div>
                                <span className="text-muted-foreground text-xs">EVA</span>
                                <PainBadge score={a.pain_score} />
                                <ChevronRight className="text-muted-foreground size-4" />
                            </Link>
                        ))}
                    </CardContent>
                </Card>
            </div>

            {record.can.close && <CloseDialog open={closing} onOpenChange={setClosing} patientId={patient.id} record={record} statuses={statuses} />}

            <ConfirmDialog
                open={reopening}
                onOpenChange={setReopening}
                title="Reabrir episodio"
                description="El episodio volverá a estar en tratamiento y se podrá editar y agregar evaluaciones."
                confirmLabel="Reabrir"
                processing={busy}
                onConfirm={reopen}
            />

            {record.can.delete && (
                <DeleteDialog
                    open={deleting}
                    onOpenChange={setDeleting}
                    url={route('patients.history.records.destroy', [patient.id, record.id])}
                    what="episodio"
                />
            )}
        </PatientLayout>
    );
}

function Item({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="grid gap-1 py-2">
            <dt className="text-muted-foreground">{label}</dt>
            <dd>{children}</dd>
        </div>
    );
}

function CloseDialog({
    open,
    onOpenChange,
    patientId,
    record,
    statuses,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    patientId: number;
    record: ClinicalRecordDetail;
    statuses: Option[];
}) {
    const { data, setData, post, processing, errors } = useForm({ status: 'alta', closed_on: todayIso(), discharge_notes: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('patients.history.records.close', [patientId, record.id]), { preserveScroll: true, onSuccess: () => onOpenChange(false) });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Cerrar episodio</DialogTitle>
                        <DialogDescription>Un episodio cerrado queda en solo lectura. Solo un administrador puede reabrirlo.</DialogDescription>
                    </DialogHeader>
                    <FormField id="status" label="Motivo" error={errors.status} required>
                        <OptionSelect id="status" value={data.status} onChange={(v) => setData('status', v)} options={statuses} />
                    </FormField>
                    <FormField id="closed_on" label="Fecha de cierre" error={errors.closed_on} required>
                        <Input
                            id="closed_on"
                            type="date"
                            value={data.closed_on}
                            min={record.opened_on}
                            max={todayIso()}
                            onChange={(e) => setData('closed_on', e.target.value)}
                        />
                    </FormField>
                    <FormField id="discharge_notes" label="Notas de cierre" error={errors.discharge_notes}>
                        <Textarea
                            id="discharge_notes"
                            rows={3}
                            className="w-full"
                            value={data.discharge_notes}
                            onChange={(e) => setData('discharge_notes', e.target.value)}
                            maxLength={5000}
                        />
                    </FormField>
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="secondary" onClick={() => onOpenChange(false)}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="animate-spin" />}
                            Cerrar episodio
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
