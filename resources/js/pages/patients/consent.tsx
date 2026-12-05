import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
import { type Consent, type PatientHeader } from '@/components/patients/types';
import { StatusBadge } from '@/components/status-badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/Textarea';
import PatientLayout from '@/layouts/patient-layout';
import { formatDate, formatDateTime } from '@/lib/format';
import { useForm } from '@inertiajs/react';
import { AlertTriangle, Ban, Check, FileText, LoaderCircle, Paperclip, Printer, X } from 'lucide-react';
import { type FormEventHandler, useState } from 'react';

interface SignerDefault {
    name: string;
    document: string;
    relationship?: string | null;
}

interface Props {
    patient: PatientHeader;
    consents: Consent[];
    currentTemplate: { id: number; version: string } | null;
    signerDefaults: { patient: SignerDefault; guardian: SignerDefault | null };
    maxDocumentMb: number;
    can: { manage: boolean };
}

/** "2026-12-05T10:30" en hora de Lima, para input datetime-local. */
function nowLocal(): string {
    const p = Object.fromEntries(
        new Intl.DateTimeFormat('en-CA', {
            timeZone: 'America/Lima',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        })
            .formatToParts(new Date())
            .map((x) => [x.type, x.value]),
    );
    return `${p.year}-${p.month}-${p.day}T${p.hour}:${p.minute}`;
}

export default function PatientConsentPage({ patient, consents, currentTemplate, signerDefaults, maxDocumentMb, can }: Props) {
    const active = consents.find((c) => c.is_active) ?? null;
    const [showForm, setShowForm] = useState(!active);
    const [toRevoke, setToRevoke] = useState<Consent | null>(null);

    return (
        <PatientLayout
            patient={patient}
            title="Consentimiento"
            actions={
                currentTemplate && (
                    <Button variant="outline" asChild>
                        <a href={route('patients.consents.print', patient.id)} target="_blank" rel="noopener">
                            <Printer /> Imprimir formato
                        </a>
                    </Button>
                )
            }
        >
            <div className="flex flex-col gap-4">
                {patient.should_resign && (
                    <Alert>
                        <AlertTriangle />
                        <AlertDescription>
                            El paciente ya es mayor de edad y su consentimiento lo firmó el apoderado. Se recomienda que firme su propio
                            consentimiento.
                        </AlertDescription>
                    </Alert>
                )}

                <CurrentStatus consent={active} />

                {can.manage && currentTemplate && (
                    <>
                        {!showForm && (
                            <div>
                                <Button variant="outline" onClick={() => setShowForm(true)}>
                                    <FileText /> Registrar nuevo consentimiento
                                </Button>
                            </div>
                        )}
                        {showForm && (
                            <ConsentForm
                                patient={patient}
                                template={currentTemplate}
                                signerDefaults={signerDefaults}
                                maxDocumentMb={maxDocumentMb}
                                onCancel={active ? () => setShowForm(false) : undefined}
                                onSaved={() => setShowForm(false)}
                            />
                        )}
                    </>
                )}

                {!currentTemplate && (
                    <Alert variant="destructive">
                        <AlertTriangle />
                        <AlertDescription>No hay una plantilla de consentimiento vigente. Un administrador debe publicarla.</AlertDescription>
                    </Alert>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Historial</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {consents.length === 0 ? (
                            <p className="text-muted-foreground text-sm">Aún no hay consentimientos registrados.</p>
                        ) : (
                            <ul className="divide-y">
                                {consents.map((consent) => (
                                    <ConsentItem
                                        key={consent.id}
                                        patientId={patient.id}
                                        consent={consent}
                                        maxDocumentMb={maxDocumentMb}
                                        canManage={can.manage}
                                        onRevoke={() => setToRevoke(consent)}
                                    />
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </div>

            <RevokeDialog patientId={patient.id} consent={toRevoke} onClose={() => setToRevoke(null)} />
        </PatientLayout>
    );
}

function CurrentStatus({ consent }: { consent: Consent | null }) {
    if (!consent) {
        return (
            <Alert variant="destructive">
                <AlertTriangle />
                <AlertDescription>
                    Sin consentimiento vigente. Imprime el formato, hazlo firmar y regístralo aquí. Sin la autorización de fotos y videos no se podrán
                    subir archivos multimedia.
                </AlertDescription>
            </Alert>
        );
    }

    return (
        <Card className="border-emerald-300 dark:border-emerald-800">
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    <StatusBadge tone="success">Vigente</StatusBadge>
                    Firmado el {formatDate(consent.accepted_at)} por {consent.signer_name}
                </CardTitle>
                <CardDescription>
                    Versión {consent.version} · {consent.signed_by_label}
                    {consent.signer_relationship_label && ` (${consent.signer_relationship_label})`}
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-wrap gap-2">
                <Permission ok={consent.accepts_data_processing} label="Tratamiento de datos" />
                <Permission ok={consent.accepts_media} label="Fotos y videos" />
                <Permission ok={consent.accepts_reminders} label="Recordatorios" />
            </CardContent>
        </Card>
    );
}

function Permission({ ok, label }: { ok: boolean; label: string }) {
    return (
        <StatusBadge tone={ok ? 'success' : 'neutral'}>
            {ok ? <Check /> : <X />} {label}
        </StatusBadge>
    );
}

function ConsentForm({
    patient,
    template,
    signerDefaults,
    maxDocumentMb,
    onCancel,
    onSaved,
}: {
    patient: PatientHeader;
    template: { version: string };
    signerDefaults: Props['signerDefaults'];
    maxDocumentMb: number;
    onCancel?: () => void;
    onSaved: () => void;
}) {
    const form = useForm<{
        signed_by: 'paciente' | 'apoderado';
        accepted_at: string;
        accepts_data_processing: boolean;
        accepts_media: boolean;
        accepts_reminders: boolean;
        document: File | null;
    }>({
        signed_by: patient.is_minor ? 'apoderado' : 'paciente',
        accepted_at: nowLocal(),
        accepts_data_processing: false,
        accepts_media: false,
        accepts_reminders: false,
        document: null,
    });

    const signer = form.data.signed_by === 'apoderado' ? signerDefaults.guardian : signerDefaults.patient;

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        form.post(route('patients.consents.store', patient.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onSaved();
            },
        });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">Registrar consentimiento (versión {template.version})</CardTitle>
                <CardDescription>Marca exactamente lo que el firmante aceptó en el documento en papel.</CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="grid gap-5">
                    <div className="grid gap-2">
                        <Label>¿Quién firma?</Label>
                        <div className="flex flex-wrap gap-2">
                            <SignerOption
                                selected={form.data.signed_by === 'paciente'}
                                disabled={patient.is_minor}
                                onSelect={() => form.setData('signed_by', 'paciente')}
                                title="El paciente"
                                detail={
                                    patient.is_minor
                                        ? 'No disponible: es menor de edad'
                                        : `${signerDefaults.patient.name} · ${signerDefaults.patient.document}`
                                }
                            />
                            <SignerOption
                                selected={form.data.signed_by === 'apoderado'}
                                disabled={!signerDefaults.guardian}
                                onSelect={() => form.setData('signed_by', 'apoderado')}
                                title="El apoderado"
                                detail={
                                    signerDefaults.guardian
                                        ? `${signerDefaults.guardian.name} · ${signerDefaults.guardian.document}`
                                        : 'No hay apoderado registrado'
                                }
                            />
                        </div>
                        <InputError message={form.errors.signed_by} />
                        {!signer && <p className="text-muted-foreground text-sm">Agrega el apoderado en los datos del paciente.</p>}
                    </div>

                    <FormField id="accepted_at" label="Fecha y hora de la firma" error={form.errors.accepted_at} className="max-w-xs" required>
                        <Input
                            id="accepted_at"
                            type="datetime-local"
                            value={form.data.accepted_at}
                            onChange={(e) => form.setData('accepted_at', e.target.value)}
                        />
                    </FormField>

                    <div className="grid gap-3">
                        <Label>Autorizaciones firmadas</Label>
                        <CheckOption
                            id="accepts_data_processing"
                            checked={form.data.accepts_data_processing}
                            onChange={(v) => form.setData('accepts_data_processing', v)}
                            label="Acepta el tratamiento de sus datos personales y de salud (finalidades a y b)"
                            note="Obligatorio"
                        />
                        <InputError message={form.errors.accepts_data_processing} />
                        <CheckOption
                            id="accepts_media"
                            checked={form.data.accepts_media}
                            onChange={(v) => form.setData('accepts_media', v)}
                            label="Autoriza fotografías y videos clínicos (finalidad c)"
                            note="Necesario para subir fotos y videos"
                        />
                        <CheckOption
                            id="accepts_reminders"
                            checked={form.data.accepts_reminders}
                            onChange={(v) => form.setData('accepts_reminders', v)}
                            label="Autoriza recordatorios de citas (finalidad d)"
                        />
                    </div>

                    <FormField
                        id="document"
                        label="Documento firmado (opcional)"
                        error={form.errors.document}
                        hint={`PDF, JPG o PNG, hasta ${maxDocumentMb} MB. También puedes adjuntarlo después.`}
                    >
                        <Input
                            id="document"
                            type="file"
                            accept="application/pdf,image/jpeg,image/png"
                            onChange={(e) => form.setData('document', e.target.files?.[0] ?? null)}
                        />
                    </FormField>

                    {form.progress && <progress value={form.progress.percentage} max={100} className="w-full" />}

                    <div className="flex justify-end gap-2">
                        {onCancel && (
                            <Button type="button" variant="secondary" onClick={onCancel}>
                                Cancelar
                            </Button>
                        )}
                        <Button type="submit" disabled={form.processing || !signer}>
                            {form.processing && <LoaderCircle className="animate-spin" />}
                            Registrar consentimiento
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}

function SignerOption({
    selected,
    disabled,
    onSelect,
    title,
    detail,
}: {
    selected: boolean;
    disabled: boolean;
    onSelect: () => void;
    title: string;
    detail: string;
}) {
    return (
        <button
            type="button"
            disabled={disabled}
            onClick={onSelect}
            aria-pressed={selected}
            className={`flex-1 rounded-lg border p-3 text-left text-sm transition-colors disabled:cursor-not-allowed disabled:opacity-50 ${
                selected ? 'border-primary bg-primary/5 ring-primary ring-1' : 'hover:bg-muted'
            }`}
        >
            <div className="font-medium">{title}</div>
            <div className="text-muted-foreground text-xs">{detail}</div>
        </button>
    );
}

function CheckOption({
    id,
    checked,
    onChange,
    label,
    note,
}: {
    id: string;
    checked: boolean;
    onChange: (v: boolean) => void;
    label: string;
    note?: string;
}) {
    return (
        <div className="flex items-start gap-3">
            <Checkbox id={id} checked={checked} onCheckedChange={(v) => onChange(v === true)} className="mt-0.5" />
            <div className="grid gap-0.5">
                <Label htmlFor={id} className="leading-snug font-normal">
                    {label}
                </Label>
                {note && <span className="text-muted-foreground text-xs">{note}</span>}
            </div>
        </div>
    );
}

function ConsentItem({
    patientId,
    consent,
    maxDocumentMb,
    canManage,
    onRevoke,
}: {
    patientId: number;
    consent: Consent;
    maxDocumentMb: number;
    canManage: boolean;
    onRevoke: () => void;
}) {
    const upload = useForm<{ document: File | null }>({ document: null });

    const attach = (file: File | null) => {
        if (!file) return;
        upload.setData('document', file);
        upload.transform(() => ({ document: file }));
        upload.post(route('patients.consents.attach', [patientId, consent.id]), {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => upload.reset(),
        });
    };

    return (
        <li className="flex flex-col gap-2 py-3 sm:flex-row sm:items-start sm:justify-between">
            <div className="space-y-1 text-sm">
                <div className="flex flex-wrap items-center gap-2">
                    <span className="font-medium">{formatDateTime(consent.accepted_at)}</span>
                    <span className="text-muted-foreground">v{consent.version}</span>
                    {consent.revoked_at ? (
                        <StatusBadge tone="danger">Revocado</StatusBadge>
                    ) : consent.is_active ? (
                        <StatusBadge tone="success">Vigente</StatusBadge>
                    ) : (
                        <StatusBadge>Reemplazado</StatusBadge>
                    )}
                </div>
                <div className="text-muted-foreground">
                    Firmó: {consent.signer_name} ({consent.signer_document})
                    {consent.signer_relationship_label && ` · ${consent.signer_relationship_label}`}
                </div>
                <div className="text-muted-foreground">
                    Fotos y videos: {consent.accepts_media ? 'sí' : 'no'} · Recordatorios: {consent.accepts_reminders ? 'sí' : 'no'}
                    {consent.registered_by && ` · Registrado por ${consent.registered_by}`}
                </div>
                {consent.revoked_at && (
                    <div className="text-red-700 dark:text-red-400">
                        Revocado el {formatDateTime(consent.revoked_at)}
                        {consent.revoked_by && ` por ${consent.revoked_by}`}: {consent.revoked_reason}
                    </div>
                )}
                <InputError message={upload.errors.document} />
                {upload.progress && <progress value={upload.progress.percentage} max={100} className="w-48" />}
            </div>
            <div className="flex flex-wrap gap-2">
                {consent.document ? (
                    <Button variant="outline" size="sm" asChild>
                        <a href={consent.document.url} target="_blank" rel="noopener">
                            <FileText /> Ver documento
                        </a>
                    </Button>
                ) : (
                    <StatusBadge tone="warning">Sin documento</StatusBadge>
                )}
                {canManage && !consent.revoked_at && (
                    <>
                        <Button variant="outline" size="sm" asChild disabled={upload.processing}>
                            <label className="cursor-pointer" title={`PDF, JPG o PNG, hasta ${maxDocumentMb} MB`}>
                                {upload.processing ? <LoaderCircle className="animate-spin" /> : <Paperclip />}
                                {consent.document ? 'Reemplazar' : 'Adjuntar'}
                                <input
                                    type="file"
                                    className="sr-only"
                                    accept="application/pdf,image/jpeg,image/png"
                                    onChange={(e) => attach(e.target.files?.[0] ?? null)}
                                />
                            </label>
                        </Button>
                        <Button variant="ghost" size="sm" onClick={onRevoke}>
                            <Ban className="text-red-600" /> Revocar
                        </Button>
                    </>
                )}
            </div>
        </li>
    );
}

function RevokeDialog({ patientId, consent, onClose }: { patientId: number; consent: Consent | null; onClose: () => void }) {
    const form = useForm({ reason: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (!consent) return;
        form.patch(route('patients.consents.revoke', [patientId, consent.id]), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onClose();
            },
        });
    };

    return (
        <Dialog open={consent !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Revocar consentimiento</DialogTitle>
                        <DialogDescription>
                            Registra la revocación solicitada por el paciente o su apoderado. Mientras no firme uno nuevo, el paciente quedará sin
                            consentimiento vigente.
                        </DialogDescription>
                    </DialogHeader>
                    <FormField id="reason" label="Motivo" error={form.errors.reason} required>
                        <Textarea
                            id="reason"
                            rows={3}
                            className="border-input w-full bg-transparent"
                            value={form.data.reason}
                            onChange={(e) => form.setData('reason', e.target.value)}
                        />
                    </FormField>
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="secondary" onClick={onClose}>
                            Cancelar
                        </Button>
                        <Button type="submit" variant="destructive" disabled={form.processing}>
                            {form.processing && <LoaderCircle className="animate-spin" />}
                            Revocar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
