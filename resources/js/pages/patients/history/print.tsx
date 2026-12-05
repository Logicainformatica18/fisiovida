import { RomTable, StrengthTable } from '@/components/clinical/measurements';
import { type AssessmentDetail, type ClinicalRecordRow } from '@/components/clinical/types';
import { type PatientDetail } from '@/components/patients/types';
import { Button } from '@/components/ui/button';
import { formatDate, formatDateTime } from '@/lib/format';
import { Head } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { type ReactNode } from 'react';

type TextKey =
    'chief_complaint' | 'medical_diagnosis' | 'referring_doctor' | 'physio_diagnosis' | 'treatment_goals' | 'treatment_plan' | 'discharge_notes';

type PrintRecord = ClinicalRecordRow & Record<TextKey, string | null> & { assessments: AssessmentDetail[] };

interface Props {
    patient: PatientDetail;
    background: { label: string; value: string | null }[];
    records: PrintRecord[];
    textLabels: Record<TextKey, string>;
    clinic: { name: string; address: string | null; phone: string | null };
    printedBy: string;
}

/** Historia clínica completa para imprimir o guardar como PDF desde el navegador. */
export default function HistoryPrint({ patient: p, background, records, textLabels, clinic, printedBy }: Props) {
    const now = new Date();

    return (
        <div className="min-h-svh bg-white text-black">
            <Head title={`Historia clínica ${p.code}`} />

            <div className="mx-auto flex max-w-4xl justify-end gap-2 p-4 print:hidden">
                <Button onClick={() => window.print()}>
                    <Printer /> Imprimir / Guardar PDF
                </Button>
            </div>

            <article className="mx-auto max-w-4xl space-y-6 px-8 pb-12 text-[13px] print:px-0 print:pb-0">
                <header className="border-b pb-4 text-center">
                    <p className="text-sm font-semibold tracking-wide uppercase">{clinic.name}</p>
                    {(clinic.address || clinic.phone) && (
                        <p className="text-xs text-neutral-600">{[clinic.address, clinic.phone].filter(Boolean).join(' · ')}</p>
                    )}
                    <h1 className="mt-2 text-lg font-bold uppercase">Historia clínica de fisioterapia</h1>
                    <p className="text-xs text-neutral-600">N.° {p.code} · Documento confidencial (Ley 29733)</p>
                </header>

                <Section title="Datos del paciente">
                    <dl className="grid grid-cols-2 gap-x-6 gap-y-1">
                        <Row label="Nombre">
                            {p.last_name}, {p.first_name}
                        </Row>
                        <Row label="Documento">
                            {p.document_type_label} {p.document_number}
                        </Row>
                        <Row label="Nacimiento">
                            {formatDate(p.birth_date)} ({p.age} años)
                        </Row>
                        <Row label="Sexo">{p.sex_label}</Row>
                        <Row label="Teléfono">{p.phone || p.guardian_phone || '—'}</Row>
                        <Row label="Ocupación">{p.occupation || '—'}</Row>
                        {p.guardian_name && (
                            <Row label="Apoderado">
                                {p.guardian_name} ({p.guardian_relationship_label})
                            </Row>
                        )}
                    </dl>
                </Section>

                <Section title="Antecedentes">
                    <dl className="space-y-1">
                        {background.map((b) => (
                            <Row key={b.label} label={b.label}>
                                <span className="whitespace-pre-line">{b.value || '—'}</span>
                            </Row>
                        ))}
                    </dl>
                </Section>

                {records.length === 0 && <p>Sin episodios clínicos registrados.</p>}

                {records.map((r, idx) => (
                    <section key={r.id} className="break-inside-avoid-page space-y-3 border-t pt-4">
                        <h2 className="text-base font-bold">
                            Episodio {idx + 1}: {formatDate(r.opened_on)}
                            {r.closed_on && ` – ${formatDate(r.closed_on)}`} · {r.status_label}
                        </h2>
                        <p className="text-xs text-neutral-600">Fisioterapeuta: {r.physiotherapist ?? '—'}</p>
                        <dl className="space-y-1">
                            {(Object.keys(textLabels) as TextKey[])
                                .filter((k) => r[k])
                                .map((k) => (
                                    <Row key={k} label={textLabels[k]}>
                                        <span className="whitespace-pre-line">{r[k]}</span>
                                    </Row>
                                ))}
                        </dl>

                        {r.assessments.map((a) => (
                            <div key={a.id} className="ml-2 space-y-2 border-l-2 border-neutral-300 pl-3">
                                <h3 className="font-semibold">
                                    {a.type_label} · {formatDate(a.assessed_on)} · {a.assessor ?? '—'}
                                </h3>
                                <dl className="space-y-1">
                                    <Row label="Dolor (EVA)">{a.pain_score === null ? '—' : `${a.pain_score}/10`}</Row>
                                    {a.pain_location && <Row label="Localización">{a.pain_location}</Row>}
                                    {a.special_tests && (
                                        <Row label="Pruebas especiales">
                                            <span className="whitespace-pre-line">{a.special_tests}</span>
                                        </Row>
                                    )}
                                    {a.observations && (
                                        <Row label="Observaciones">
                                            <span className="whitespace-pre-line">{a.observations}</span>
                                        </Row>
                                    )}
                                </dl>
                                {a.rom.length > 0 && <RomTable rows={a.rom} />}
                                {a.strength.length > 0 && <StrengthTable rows={a.strength} />}
                            </div>
                        ))}
                    </section>
                ))}

                <footer className="border-t pt-3 text-xs text-neutral-600">
                    Emitido el {formatDateTime(now)} por {printedBy}. Contiene datos sensibles de salud: no compartir sin autorización del paciente.
                </footer>
            </article>
        </div>
    );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="space-y-2">
            <h2 className="text-base font-bold">{title}</h2>
            {children}
        </section>
    );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="grid grid-cols-[10rem_1fr] gap-2">
            <dt className="text-neutral-600">{label}</dt>
            <dd>{children}</dd>
        </div>
    );
}
