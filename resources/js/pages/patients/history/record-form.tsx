import { FormField } from '@/components/form-field';
import { OptionSelect } from '@/components/option-select';
import { type PatientHeader } from '@/components/patients/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/Textarea';
import PatientLayout from '@/layouts/patient-layout';
import { todayIso } from '@/lib/format';
import { type Option } from '@/types';
import { Link, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

type TextKey = 'chief_complaint' | 'medical_diagnosis' | 'referring_doctor' | 'physio_diagnosis' | 'treatment_goals' | 'treatment_plan';

type FormData = Record<TextKey, string> & { physiotherapist_id: string; opened_on: string };

interface Props {
    patient: PatientHeader;
    record: (FormData & { id: number }) | null;
    labels: Record<TextKey | 'discharge_notes', string>;
    physiotherapists: Option[] | null;
    defaultPhysiotherapistId: string;
}

const TEXTS: { key: TextKey; rows: number; required?: boolean }[] = [
    { key: 'chief_complaint', rows: 3, required: true },
    { key: 'medical_diagnosis', rows: 2 },
    { key: 'referring_doctor', rows: 1 },
    { key: 'physio_diagnosis', rows: 3 },
    { key: 'treatment_goals', rows: 3 },
    { key: 'treatment_plan', rows: 3 },
];

export default function ClinicalRecordForm({ patient, record, labels, physiotherapists, defaultPhysiotherapistId }: Props) {
    const { data, setData, post, put, processing, errors } = useForm<FormData>(
        record ?? {
            physiotherapist_id: defaultPhysiotherapistId,
            opened_on: todayIso(),
            chief_complaint: '',
            medical_diagnosis: '',
            referring_doctor: '',
            physio_diagnosis: '',
            treatment_goals: '',
            treatment_plan: '',
        },
    );

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (record) put(route('patients.history.records.update', [patient.id, record.id]));
        else post(route('patients.history.records.store', patient.id));
    };

    const cancelHref = record ? route('patients.history.records.show', [patient.id, record.id]) : route('patients.history.index', patient.id);

    return (
        <PatientLayout patient={patient} title={record ? 'Editar episodio' : 'Nuevo episodio'}>
            <form onSubmit={submit} className="mx-auto flex max-w-3xl flex-col gap-4">
                <h2 className="text-lg font-semibold">{record ? 'Editar episodio clínico' : 'Nuevo episodio clínico'}</h2>
                <Card>
                    <CardContent className="grid gap-4 pt-6 sm:grid-cols-2">
                        <FormField id="opened_on" label="Fecha de inicio" error={errors.opened_on} required>
                            <Input
                                id="opened_on"
                                type="date"
                                value={data.opened_on}
                                max={todayIso()}
                                onChange={(e) => setData('opened_on', e.target.value)}
                            />
                        </FormField>
                        {physiotherapists && (
                            <FormField id="physiotherapist_id" label="Fisioterapeuta a cargo" error={errors.physiotherapist_id} required>
                                <OptionSelect
                                    id="physiotherapist_id"
                                    value={data.physiotherapist_id}
                                    onChange={(v) => setData('physiotherapist_id', v)}
                                    options={physiotherapists}
                                />
                            </FormField>
                        )}
                        {TEXTS.map(({ key, rows, required }) => (
                            <FormField key={key} id={key} label={labels[key]} error={errors[key]} required={required} className="sm:col-span-2">
                                {rows === 1 ? (
                                    <Input id={key} value={data[key]} onChange={(e) => setData(key, e.target.value)} maxLength={200} />
                                ) : (
                                    <Textarea
                                        id={key}
                                        rows={rows}
                                        className="w-full"
                                        value={data[key]}
                                        onChange={(e) => setData(key, e.target.value)}
                                        maxLength={key === 'chief_complaint' ? 2000 : 5000}
                                    />
                                )}
                            </FormField>
                        ))}
                    </CardContent>
                </Card>
                <div className="bg-background sticky bottom-0 flex justify-end gap-2 border-t py-3">
                    <Button variant="secondary" asChild>
                        <Link href={cancelHref}>Cancelar</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        {record ? 'Guardar cambios' : 'Abrir episodio'}
                    </Button>
                </div>
            </form>
        </PatientLayout>
    );
}
