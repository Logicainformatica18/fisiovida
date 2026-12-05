import { UserForm, type UserFormData } from '@/components/admin/user-form';
import { PageHeader } from '@/components/page-header';
import { PasswordFields } from '@/components/password-fields';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Option } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Usuarios', href: '/admin/usuarios' },
    { title: 'Nuevo usuario', href: '/admin/usuarios/create' },
];

type CreateForm = UserFormData & { password: string; password_confirmation: string };

export default function CreateUser({ roles }: { roles: Option[] }) {
    const { data, setData, post, processing, errors } = useForm<CreateForm>({
        name: '',
        email: '',
        phone: '',
        role: 'fisioterapeuta',
        attends_patients: true,
        agenda_color: '#0ea5e9',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('admin.users.store'));
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Nuevo usuario" />

            <form onSubmit={submit} className="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
                <PageHeader title="Nuevo usuario" />

                <Card>
                    <CardHeader>
                        <CardTitle>Datos</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <UserForm data={data} setData={setData} errors={errors} roles={roles} />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Contraseña temporal</CardTitle>
                        <CardDescription>Escríbela o pulsa "Generar".</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <PasswordFields
                            password={data.password}
                            confirmation={data.password_confirmation}
                            onChange={(password, confirmation) => setData((d) => ({ ...d, password, password_confirmation: confirmation }))}
                            errors={errors}
                        />
                    </CardContent>
                </Card>

                <div className="flex justify-end gap-2">
                    <Button variant="secondary" asChild>
                        <Link href={route('admin.users.index')}>Cancelar</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        Crear usuario
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
