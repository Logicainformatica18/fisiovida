import { type AdminUser } from '@/components/admin/types';
import { UserForm, type UserFormData } from '@/components/admin/user-form';
import { PageHeader } from '@/components/page-header';
import { PasswordFields } from '@/components/password-fields';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Option } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { KeyRound, LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

interface Props {
    user: AdminUser;
    roles: Option[];
    isSelf: boolean;
}

export default function EditUser({ user, roles, isSelf }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Usuarios', href: '/admin/usuarios' },
        { title: user.name, href: `/admin/usuarios/${user.id}/edit` },
    ];

    const form = useForm<UserFormData>({
        name: user.name,
        email: user.email,
        phone: user.phone ?? '',
        role: user.role,
        attends_patients: user.attends_patients,
        agenda_color: user.agenda_color ?? '',
    });

    const passwordForm = useForm({ password: '', password_confirmation: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        form.put(route('admin.users.update', user.id));
    };

    const resetPassword: FormEventHandler = (e) => {
        e.preventDefault();
        passwordForm.put(route('admin.users.reset-password', user.id), {
            preserveScroll: true,
            onSuccess: () => passwordForm.reset(),
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Editar: ${user.name}`} />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
                <PageHeader
                    title={user.name}
                    description={user.email}
                    actions={
                        <div className="flex gap-1">
                            <StatusBadge tone={user.is_active ? 'success' : 'neutral'}>{user.is_active ? 'Activo' : 'Inactivo'}</StatusBadge>
                            {user.must_change_password && <StatusBadge tone="warning">Contraseña temporal</StatusBadge>}
                        </div>
                    }
                />

                <form onSubmit={submit}>
                    <Card>
                        <CardHeader>
                            <CardTitle>Datos</CardTitle>
                        </CardHeader>
                        <CardContent className="flex flex-col gap-6">
                            <UserForm data={form.data} setData={form.setData} errors={form.errors} roles={roles} roleLocked={isSelf} />
                            <div className="flex justify-end gap-2">
                                <Button variant="secondary" asChild>
                                    <Link href={route('admin.users.index')}>Volver</Link>
                                </Button>
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing && <LoaderCircle className="animate-spin" />}
                                    Guardar cambios
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                </form>

                {!isSelf && (
                    <form onSubmit={resetPassword}>
                        <Card>
                            <CardHeader>
                                <CardTitle>Restablecer contraseña</CardTitle>
                                <CardDescription>
                                    Asigna una contraseña temporal. La persona deberá cambiarla la próxima vez que inicie sesión.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="flex flex-col gap-6">
                                <PasswordFields
                                    password={passwordForm.data.password}
                                    confirmation={passwordForm.data.password_confirmation}
                                    onChange={(password, password_confirmation) => passwordForm.setData({ password, password_confirmation })}
                                    errors={passwordForm.errors}
                                />
                                <div className="flex justify-end">
                                    <Button type="submit" variant="outline" disabled={passwordForm.processing || !passwordForm.data.password}>
                                        {passwordForm.processing ? <LoaderCircle className="animate-spin" /> : <KeyRound />}
                                        Restablecer contraseña
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    </form>
                )}
            </div>
        </AppLayout>
    );
}
