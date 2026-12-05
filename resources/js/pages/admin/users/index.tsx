import { type AdminUser } from '@/components/admin/types';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { FilterSelect } from '@/components/filter-select';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { SearchInput } from '@/components/search-input';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useFilters } from '@/hooks/use-filters';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Option, type Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Power } from 'lucide-react';
import { useState } from 'react';

interface Props {
    users: Paginated<AdminUser>;
    filters: { search: string; role: string; status: string };
    roles: Option[];
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Usuarios', href: '/admin/usuarios' }];

const statusOptions: Option[] = [
    { value: 'active', label: 'Activos' },
    { value: 'inactive', label: 'Inactivos' },
];

export default function UsersIndex({ users, filters: initialFilters, roles }: Props) {
    const { filters, setFilter } = useFilters(initialFilters);
    const [toToggle, setToToggle] = useState<AdminUser | null>(null);
    const [processing, setProcessing] = useState(false);

    const confirmToggle = () => {
        if (!toToggle) return;
        router.patch(
            route('admin.users.toggle-active', toToggle.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => {
                    setProcessing(false);
                    setToToggle(null);
                },
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Usuarios" />

            <div className="flex flex-col gap-4 p-4">
                <PageHeader
                    title="Usuarios"
                    description="Personas que pueden entrar al sistema y su rol."
                    actions={
                        <Button asChild>
                            <Link href={route('admin.users.create')}>
                                <Plus /> Nuevo usuario
                            </Link>
                        </Button>
                    }
                />

                <div className="grid gap-2 sm:grid-cols-[1fr_12rem_10rem]">
                    <SearchInput value={filters.search} onChange={(v) => setFilter('search', v)} placeholder="Buscar por nombre o correo" />
                    <FilterSelect value={filters.role} onChange={(v) => setFilter('role', v)} options={roles} allLabel="Todos los roles" />
                    <FilterSelect value={filters.status} onChange={(v) => setFilter('status', v)} options={statusOptions} allLabel="Todos" />
                </div>

                <div className="rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Nombre</TableHead>
                                <TableHead className="hidden md:table-cell">Correo</TableHead>
                                <TableHead>Rol</TableHead>
                                <TableHead className="hidden lg:table-cell">Agenda</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead className="text-right">Acciones</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {users.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={6} className="text-muted-foreground py-8 text-center">
                                        No se encontraron usuarios.
                                    </TableCell>
                                </TableRow>
                            )}
                            {users.data.map((user) => (
                                <TableRow key={user.id}>
                                    <TableCell>
                                        <div className="font-medium">{user.name}</div>
                                        <div className="text-muted-foreground text-xs md:hidden">{user.email}</div>
                                    </TableCell>
                                    <TableCell className="hidden md:table-cell">{user.email}</TableCell>
                                    <TableCell>{user.role_label}</TableCell>
                                    <TableCell className="hidden lg:table-cell">
                                        {user.attends_patients ? (
                                            <span className="inline-flex items-center gap-2">
                                                <span
                                                    className="inline-block size-3 rounded-full border"
                                                    style={{ backgroundColor: user.agenda_color ?? 'transparent' }}
                                                />
                                                Atiende
                                            </span>
                                        ) : (
                                            <span className="text-muted-foreground">—</span>
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        <div className="flex flex-wrap gap-1">
                                            <StatusBadge tone={user.is_active ? 'success' : 'neutral'}>
                                                {user.is_active ? 'Activo' : 'Inactivo'}
                                            </StatusBadge>
                                            {user.must_change_password && <StatusBadge tone="warning">Contraseña temporal</StatusBadge>}
                                        </div>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex justify-end gap-1">
                                            <Button variant="ghost" size="icon" asChild title="Editar">
                                                <Link href={route('admin.users.edit', user.id)}>
                                                    <Pencil />
                                                    <span className="sr-only">Editar</span>
                                                </Link>
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                title={user.is_active ? 'Desactivar' : 'Activar'}
                                                onClick={() => setToToggle(user)}
                                            >
                                                <Power className={user.is_active ? 'text-red-600' : 'text-emerald-600'} />
                                                <span className="sr-only">{user.is_active ? 'Desactivar' : 'Activar'}</span>
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={users} />
            </div>

            <ConfirmDialog
                open={toToggle !== null}
                onOpenChange={(open) => !open && setToToggle(null)}
                title={toToggle?.is_active ? 'Desactivar usuario' : 'Activar usuario'}
                description={
                    toToggle?.is_active
                        ? `${toToggle?.name} ya no podrá iniciar sesión. Sus registros se conservan.`
                        : `${toToggle?.name} podrá volver a iniciar sesión.`
                }
                confirmLabel={toToggle?.is_active ? 'Desactivar' : 'Activar'}
                destructive={toToggle?.is_active}
                processing={processing}
                onConfirm={confirmToggle}
            />
        </AppLayout>
    );
}
