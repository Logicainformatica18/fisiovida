import { PageHeader } from '@/components/page-header';
import { PatientForm, patientFormFrom, type PatientFormData } from '@/components/patients/patient-form';
import { type PatientDetail, type PatientOptions } from '@/components/patients/types';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

export default function EditPatient({ patient, options }: { patient: PatientDetail; options: PatientOptions }) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Pacientes', href: '/pacientes' },
        { title: `${patient.first_name} ${patient.last_name}`, href: `/pacientes/${patient.id}` },
        { title: 'Editar', href: `/pacientes/${patient.id}/edit` },
    ];

    const { data, setData, put, processing, errors } = useForm<PatientFormData>(patientFormFrom(patient));

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put(route('patients.update', patient.id));
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Editar ${patient.code}`} />

            <form onSubmit={submit} className="mx-auto flex w-full max-w-4xl flex-col gap-4 p-4">
                <PageHeader title={`Editar paciente ${patient.code}`} />

                <PatientForm data={data} setData={setData} errors={errors} options={options} />

                <div className="bg-background sticky bottom-0 flex justify-end gap-2 border-t py-3">
                    <Button variant="secondary" asChild>
                        <Link href={route('patients.show', patient.id)}>Cancelar</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        Guardar cambios
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
