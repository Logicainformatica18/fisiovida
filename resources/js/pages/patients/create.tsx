import { PageHeader } from '@/components/page-header';
import { emptyPatientForm, PatientForm, type PatientFormData } from '@/components/patients/patient-form';
import { type PatientOptions } from '@/components/patients/types';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pacientes', href: '/pacientes' },
    { title: 'Nuevo paciente', href: '/pacientes/create' },
];

export default function CreatePatient({ options }: { options: PatientOptions }) {
    const { data, setData, post, processing, errors } = useForm<PatientFormData>(emptyPatientForm());

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('patients.store'));
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Nuevo paciente" />

            <form onSubmit={submit} className="mx-auto flex w-full max-w-4xl flex-col gap-4 p-4">
                <PageHeader title="Nuevo paciente" description="Los campos con * son obligatorios. Después registrarás su consentimiento." />

                <PatientForm data={data} setData={setData} errors={errors} options={options} />

                <div className="bg-background sticky bottom-0 flex justify-end gap-2 border-t py-3">
                    <Button variant="secondary" asChild>
                        <Link href={route('patients.index')}>Cancelar</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        Registrar paciente
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
