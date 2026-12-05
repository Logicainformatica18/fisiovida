import { FilterSelect } from '@/components/filter-select';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { type PatientOptions, type PatientRow } from '@/components/patients/types';
import { SearchInput } from '@/components/search-input';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useFilters } from '@/hooks/use-filters';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { type BreadcrumbItem, type Option, type Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ArchiveRestore, Plus, X } from 'lucide-react';

interface Props {
    patients: Paginated<PatientRow>;
    filters: { search: string; sex: string; age: string; referral: string; consent: string; trashed: string };
    options: PatientOptions;
    canViewTrashed: boolean;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Pacientes', href: '/pacientes' }];

const ageOptions: Option[] = [
    { value: 'minor', label: 'Menores de 18' },
    { value: 'adult', label: 'Adultos (18+)' },
    { value: 'senior', label: '60 años o más' },
];

const consentOptions: Option[] = [
    { value: 'active', label: 'Con consentimiento' },
    { value: 'missing', label: 'Sin consentimiento' },
];

export default function PatientsIndex({ patients, filters: initialFilters, options, canViewTrashed }: Props) {
    const { filters, setFilter, reset, hasFilters } = useFilters(initialFilters);
    const showingTrashed = filters.trashed === 'only';

    const restore = (patient: PatientRow) => router.patch(route('patients.restore', patient.id), {}, { preserveScroll: true });

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pacientes" />

            <div className="flex flex-col gap-4 p-4">
                <PageHeader
                    title={showingTrashed ? 'Pacientes eliminados' : 'Pacientes'}
                    description="Busca por nombre, documento, teléfono o N.° de historia."
                    actions={
                        <Button asChild>
                            <Link href={route('patients.create')}>
                                <Plus /> Nuevo paciente
                            </Link>
                        </Button>
                    }
                />

                <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-[1fr_10rem_10rem_12rem_12rem_auto]">
                    <SearchInput
                        value={filters.search}
                        onChange={(v) => setFilter('search', v)}
                        placeholder="Nombre, DNI, teléfono o HC"
                        className="sm:col-span-2 lg:col-span-1"
                    />
                    <FilterSelect value={filters.sex} onChange={(v) => setFilter('sex', v)} options={options.sexes} allLabel="Todos los sexos" />
                    <FilterSelect value={filters.age} onChange={(v) => setFilter('age', v)} options={ageOptions} allLabel="Todas las edades" />
                    <FilterSelect
                        value={filters.referral}
                        onChange={(v) => setFilter('referral', v)}
                        options={options.referralSources}
                        allLabel="Cualquier origen"
                    />
                    <FilterSelect
                        value={filters.consent}
                        onChange={(v) => setFilter('consent', v)}
                        options={consentOptions}
                        allLabel="Consentimiento: todos"
                    />
                    <div className="flex gap-1">
                        {canViewTrashed && (
                            <Button
                                variant={showingTrashed ? 'secondary' : 'ghost'}
                                onClick={() => setFilter('trashed', showingTrashed ? '' : 'only')}
                                title="Ver pacientes eliminados"
                            >
                                <ArchiveRestore /> <span className="lg:hidden xl:inline">Eliminados</span>
                            </Button>
                        )}
                        {hasFilters && (
                            <Button variant="ghost" onClick={reset} title="Limpiar filtros">
                                <X />
                            </Button>
                        )}
                    </div>
                </div>

                <div className="rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="hidden sm:table-cell">HC</TableHead>
                                <TableHead>Paciente</TableHead>
                                <TableHead className="hidden md:table-cell">Documento</TableHead>
                                <TableHead className="hidden sm:table-cell">Edad</TableHead>
                                <TableHead className="hidden lg:table-cell">Teléfono</TableHead>
                                <TableHead>{showingTrashed ? 'Eliminado' : 'Consentimiento'}</TableHead>
                                {showingTrashed && <TableHead className="text-right">Acciones</TableHead>}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {patients.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={7} className="text-muted-foreground py-8 text-center">
                                        {hasFilters ? 'No hay pacientes con esos filtros.' : 'Aún no hay pacientes registrados.'}
                                    </TableCell>
                                </TableRow>
                            )}
                            {patients.data.map((patient) => (
                                <TableRow key={patient.id}>
                                    <TableCell className="text-muted-foreground hidden tabular-nums sm:table-cell">{patient.code}</TableCell>
                                    <TableCell>
                                        {showingTrashed ? (
                                            <span className="font-medium">{patient.sortable_name}</span>
                                        ) : (
                                            <Link href={route('patients.show', patient.id)} className="font-medium hover:underline">
                                                {patient.sortable_name}
                                            </Link>
                                        )}
                                        <div className="text-muted-foreground text-xs md:hidden">
                                            {patient.document} · {patient.age} años
                                        </div>
                                        {patient.is_minor && (
                                            <StatusBadge tone="warning" className="mt-1">
                                                Menor
                                            </StatusBadge>
                                        )}
                                    </TableCell>
                                    <TableCell className="hidden whitespace-nowrap md:table-cell">{patient.document}</TableCell>
                                    <TableCell className="hidden sm:table-cell">{patient.age}</TableCell>
                                    <TableCell className="hidden lg:table-cell">{patient.phone ?? '—'}</TableCell>
                                    <TableCell>
                                        {showingTrashed ? (
                                            <span className="text-muted-foreground text-sm">{formatDate(patient.deleted_at)}</span>
                                        ) : patient.has_consent ? (
                                            <StatusBadge tone="success">Vigente</StatusBadge>
                                        ) : (
                                            <StatusBadge tone="danger">Falta</StatusBadge>
                                        )}
                                    </TableCell>
                                    {showingTrashed && (
                                        <TableCell className="text-right">
                                            <Button variant="outline" size="sm" onClick={() => restore(patient)}>
                                                <ArchiveRestore /> Restaurar
                                            </Button>
                                        </TableCell>
                                    )}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={patients} />
            </div>
        </AppLayout>
    );
}
