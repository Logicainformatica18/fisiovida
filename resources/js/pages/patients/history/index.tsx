import { RevisionsButton } from '@/components/clinical/revisions-dialog';
import { type ClinicalRecordRow, recordStatusTone } from '@/components/clinical/types';
import { FormField } from '@/components/form-field';
import { type PatientHeader } from '@/components/patients/types';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/Textarea';
import PatientLayout from '@/layouts/patient-layout';
import { formatDate, formatDateTime } from '@/lib/format';
import { Link, useForm } from '@inertiajs/react';
import { ChevronRight, LoaderCircle, Pencil, Plus, Printer } from 'lucide-react';
import { type FormEventHandler, useState } from 'react';

type BackgroundKey = 'personal_history' | 'family_history' | 'surgical_history' | 'allergies' | 'current_medication';

interface Background extends Record<BackgroundKey, string | null> {
    exists: boolean;
    is_empty: boolean;
    updated_at: string | null;
    updated_by: string | null;
    can_view_revisions: boolean;
    revisions_url: string | null;
}

interface Props {
    patient: PatientHeader;
    background: Background;
    backgroundFields: Record<BackgroundKey, string>;
    records: ClinicalRecordRow[];
    can: { createRecord: boolean; updateBackground: boolean };
}

export default function ClinicalHistory({ patient, background, backgroundFields, records, can }: Props) {
    const [editing, setEditing] = useState(false);
    const fields = Object.keys(backgroundFields) as BackgroundKey[];

    return (
        <PatientLayout
            patient={patient}
            title="Historia clínica"
            actions={
                <>
                    <Button variant="outline" asChild>
                        <a href={route('patients.history.print', patient.id)} target="_blank" rel="noopener">
                            <Printer /> Imprimir historia
                        </a>
                    </Button>
                    {can.createRecord && (
                        <Button asChild>
                            <Link href={route('patients.history.records.create', patient.id)}>
                                <Plus /> Nuevo episodio
                            </Link>
                        </Button>
                    )}
                </>
            }
        >
            <div className="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
                <Card className="self-start">
                    <CardHeader className="flex flex-row items-start justify-between gap-2 space-y-0">
                        <div className="space-y-1">
                            <CardTitle className="text-base">Antecedentes</CardTitle>
                            {background.updated_at && (
                                <CardDescription>
                                    Actualizado el {formatDateTime(background.updated_at)}
                                    {background.updated_by && ` · ${background.updated_by}`}
                                </CardDescription>
                            )}
                        </div>
                        <div className="flex gap-1">
                            {background.can_view_revisions && background.revisions_url && <RevisionsButton url={background.revisions_url} />}
                            {can.updateBackground && (
                                <Button variant="outline" size="sm" onClick={() => setEditing(true)}>
                                    <Pencil /> Editar
                                </Button>
                            )}
                        </div>
                    </CardHeader>
                    <CardContent>
                        {background.is_empty ? (
                            <p className="text-muted-foreground text-sm">Aún no se registraron antecedentes.</p>
                        ) : (
                            <dl className="divide-y text-sm">
                                {fields.map((f) => (
                                    <div key={f} className="py-2">
                                        <dt className="text-muted-foreground">{backgroundFields[f]}</dt>
                                        <dd className="whitespace-pre-line">{background[f] || '—'}</dd>
                                    </div>
                                ))}
                            </dl>
                        )}
                    </CardContent>
                </Card>

                <div className="space-y-3">
                    <h2 className="text-base font-semibold">Episodios clínicos</h2>
                    {records.length === 0 && (
                        <Card>
                            <CardContent className="text-muted-foreground py-6 text-center text-sm">
                                No hay episodios. Abre uno para registrar el motivo de consulta y la evaluación inicial.
                            </CardContent>
                        </Card>
                    )}
                    {records.map((r) => (
                        <Link
                            key={r.id}
                            href={route('patients.history.records.show', [patient.id, r.id])}
                            className="hover:bg-muted/50 flex items-center gap-3 rounded-xl border p-4 transition-colors"
                        >
                            <div className="min-w-0 flex-1 space-y-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    <StatusBadge tone={recordStatusTone(r.status)}>{r.status_label}</StatusBadge>
                                    <span className="text-muted-foreground text-xs">
                                        {formatDate(r.opened_on)}
                                        {r.closed_on && ` – ${formatDate(r.closed_on)}`} · {r.physiotherapist ?? '—'}
                                    </span>
                                </div>
                                <p className="line-clamp-2 font-medium">{r.chief_complaint}</p>
                                {r.physio_diagnosis && <p className="text-muted-foreground line-clamp-1 text-sm">{r.physio_diagnosis}</p>}
                                <p className="text-muted-foreground text-xs">
                                    {r.assessments_count} {r.assessments_count === 1 ? 'evaluación' : 'evaluaciones'}
                                </p>
                            </div>
                            <ChevronRight className="text-muted-foreground size-4 shrink-0" />
                        </Link>
                    ))}
                </div>
            </div>

            {can.updateBackground && (
                <BackgroundDialog
                    open={editing}
                    onOpenChange={setEditing}
                    patientId={patient.id}
                    labels={backgroundFields}
                    initial={Object.fromEntries(fields.map((f) => [f, background[f] ?? ''])) as Record<BackgroundKey, string>}
                />
            )}
        </PatientLayout>
    );
}

function BackgroundDialog({
    open,
    onOpenChange,
    patientId,
    labels,
    initial,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    patientId: number;
    labels: Record<BackgroundKey, string>;
    initial: Record<BackgroundKey, string>;
}) {
    const { data, setData, put, processing, errors } = useForm<Record<BackgroundKey, string>>(initial);
    const fields = Object.keys(labels) as BackgroundKey[];

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put(route('patients.history.background.update', patientId), { preserveScroll: true, onSuccess: () => onOpenChange(false) });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-2xl">
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Antecedentes</DialogTitle>
                        <DialogDescription>Se guardan cifrados. Cada cambio queda en el historial.</DialogDescription>
                    </DialogHeader>
                    {fields.map((f) => (
                        <FormField key={f} id={f} label={labels[f]} error={errors[f]}>
                            <Textarea
                                id={f}
                                rows={2}
                                className="w-full"
                                value={data[f]}
                                onChange={(e) => setData(f, e.target.value)}
                                maxLength={5000}
                            />
                        </FormField>
                    ))}
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="secondary" onClick={() => onOpenChange(false)}>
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
