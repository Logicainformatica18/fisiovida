import { ConfirmDialog } from '@/components/confirm-dialog';
import { type PatientDetail, type PatientHeader } from '@/components/patients/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import PatientLayout from '@/layouts/patient-layout';
import { formatDate, formatDateTime } from '@/lib/format';
import { Link, router } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { type ReactNode, useState } from 'react';

interface Props {
    patient: PatientHeader;
    details: PatientDetail;
    can: { update: boolean; delete: boolean };
}

export default function ShowPatient({ patient, details: d, can }: Props) {
    const [confirmDelete, setConfirmDelete] = useState(false);
    const [deleting, setDeleting] = useState(false);

    const destroy = () =>
        router.delete(route('patients.destroy', patient.id), {
            onStart: () => setDeleting(true),
            onFinish: () => setDeleting(false),
        });

    return (
        <PatientLayout
            patient={patient}
            title="Datos"
            actions={
                <>
                    {can.update && (
                        <Button asChild variant="outline">
                            <Link href={route('patients.edit', patient.id)}>
                                <Pencil /> Editar
                            </Link>
                        </Button>
                    )}
                    {can.delete && (
                        <Button variant="ghost" onClick={() => setConfirmDelete(true)} title="Eliminar paciente">
                            <Trash2 className="text-red-600" />
                            <span className="sr-only">Eliminar</span>
                        </Button>
                    )}
                </>
            }
        >
            <div className="grid gap-4 lg:grid-cols-2">
                <Section title="Identificación">
                    <Item label="Nombres">{d.first_name}</Item>
                    <Item label="Apellidos">{d.last_name}</Item>
                    <Item label="Documento">
                        {d.document_type_label} {d.document_number}
                    </Item>
                    <Item label="Fecha de nacimiento">
                        {formatDate(d.birth_date)} ({d.age} años)
                    </Item>
                    <Item label="Sexo">{d.sex_label}</Item>
                </Section>

                <Section title="Contacto">
                    <Item label="Teléfono">{d.phone}</Item>
                    <Item label="Correo">{d.email}</Item>
                    <Item label="Dirección">{d.address}</Item>
                    <Item label="Distrito">{d.district}</Item>
                    <Item label="Ocupación">{d.occupation}</Item>
                </Section>

                {d.guardian_name && (
                    <Section title="Apoderado">
                        <Item label="Nombre">{d.guardian_name}</Item>
                        <Item label="Documento">
                            {d.guardian_document_label} {d.guardian_document_number}
                        </Item>
                        <Item label="Parentesco">{d.guardian_relationship_label}</Item>
                        <Item label="Teléfono">{d.guardian_phone}</Item>
                    </Section>
                )}

                <Section title="Contacto de emergencia">
                    <Item label="Nombre">{d.emergency_contact_name}</Item>
                    <Item label="Teléfono">{d.emergency_contact_phone}</Item>
                    <Item label="Parentesco">{d.emergency_contact_relationship}</Item>
                </Section>

                <Section title="Otros datos">
                    <Item label="¿Cómo nos conoció?">
                        {d.referral_source_label}
                        {d.referral_detail && <span className="text-muted-foreground"> · {d.referral_detail}</span>}
                    </Item>
                    <Item label="Observaciones">{d.notes && <span className="whitespace-pre-line">{d.notes}</span>}</Item>
                </Section>

                <Section title="Registro">
                    <Item label="Creado">
                        {formatDateTime(d.created_at)}
                        {d.created_by && <span className="text-muted-foreground"> · {d.created_by}</span>}
                    </Item>
                    <Item label="Última modificación">
                        {formatDateTime(d.updated_at)}
                        {d.updated_by && <span className="text-muted-foreground"> · {d.updated_by}</span>}
                    </Item>
                </Section>
            </div>

            <ConfirmDialog
                open={confirmDelete}
                onOpenChange={setConfirmDelete}
                title="Eliminar paciente"
                description={`El paciente ${patient.code} dejará de aparecer en las listas. Sus datos se conservan y un administrador puede restaurarlo.`}
                confirmLabel="Eliminar"
                destructive
                processing={deleting}
                onConfirm={destroy}
            />
        </PatientLayout>
    );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">{title}</CardTitle>
            </CardHeader>
            <CardContent>
                <dl className="divide-y text-sm">{children}</dl>
            </CardContent>
        </Card>
    );
}

function Item({ label, children }: { label: string; children: ReactNode }) {
    const empty = children === null || children === undefined || children === '' || children === false;
    return (
        <div className="grid gap-1 py-2 sm:grid-cols-[11rem_1fr]">
            <dt className="text-muted-foreground">{label}</dt>
            <dd>{empty ? <span className="text-muted-foreground">—</span> : children}</dd>
        </div>
    );
}
