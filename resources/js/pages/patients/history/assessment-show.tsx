import { DeleteDialog } from '@/components/clinical/delete-dialog';
import { ClinicalText, PainBadge, RomTable, StrengthTable } from '@/components/clinical/measurements';
import { RevisionsButton } from '@/components/clinical/revisions-dialog';
import { type AssessmentDetail } from '@/components/clinical/types';
import { type PatientHeader } from '@/components/patients/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import PatientLayout from '@/layouts/patient-layout';
import { formatDate, formatDateTime } from '@/lib/format';
import { Link } from '@inertiajs/react';
import { ArrowLeft, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';

interface Props {
    patient: PatientHeader;
    record: { id: number; title: string; status_label: string };
    assessment: AssessmentDetail;
}

export default function AssessmentShow({ patient, record, assessment: a }: Props) {
    const [deleting, setDeleting] = useState(false);

    return (
        <PatientLayout
            patient={patient}
            title={a.type_label}
            actions={
                <>
                    {a.can?.viewRevisions && <RevisionsButton url={a.revisions_url} />}
                    {a.can?.update && (
                        <Button variant="outline" asChild>
                            <Link href={route('patients.history.assessments.edit', [patient.id, record.id, a.id])}>
                                <Pencil /> Editar
                            </Link>
                        </Button>
                    )}
                    {a.can?.delete && (
                        <Button variant="ghost" onClick={() => setDeleting(true)} title="Eliminar evaluación">
                            <Trash2 className="text-red-600" />
                            <span className="sr-only">Eliminar</span>
                        </Button>
                    )}
                </>
            }
        >
            <div className="space-y-4">
                <Link
                    href={route('patients.history.records.show', [patient.id, record.id])}
                    className="text-muted-foreground inline-flex items-center gap-1 text-sm hover:underline"
                >
                    <ArrowLeft className="size-4" /> Episodio {record.title}
                </Link>

                <div>
                    <h2 className="text-lg font-semibold">
                        {a.type_label} · {formatDate(a.assessed_on)}
                    </h2>
                    <p className="text-muted-foreground text-sm">
                        Evaluó: {a.assessor ?? '—'}
                        {a.updated_at && ` · Última modificación ${formatDateTime(a.updated_at)} (${a.updated_by ?? '—'})`}
                    </p>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Dolor y hallazgos</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt className="text-muted-foreground">Dolor (EVA)</dt>
                                <dd className="mt-1">
                                    <PainBadge score={a.pain_score} />
                                </dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground">Localización del dolor</dt>
                                <dd>
                                    <ClinicalText value={a.pain_location} />
                                </dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground">Pruebas especiales</dt>
                                <dd>
                                    <ClinicalText value={a.special_tests} />
                                </dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground">Observaciones</dt>
                                <dd>
                                    <ClinicalText value={a.observations} />
                                </dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>

                <div className="grid gap-4 xl:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Rango de movimiento (ROM)</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <RomTable rows={a.rom} />
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Fuerza muscular (Daniels)</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <StrengthTable rows={a.strength} />
                        </CardContent>
                    </Card>
                </div>
            </div>

            {a.can?.delete && (
                <DeleteDialog
                    open={deleting}
                    onOpenChange={setDeleting}
                    url={route('patients.history.assessments.destroy', [patient.id, record.id, a.id])}
                    what="evaluación"
                />
            )}
        </PatientLayout>
    );
}
