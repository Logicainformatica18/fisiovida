import { ConfirmDialog } from '@/components/confirm-dialog';
import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AdminSettingsLayout from '@/layouts/admin-settings-layout';
import { formatDate, formatWeekday } from '@/lib/format';
import { cn } from '@/lib/utils';
import { router, useForm } from '@inertiajs/react';
import { CalendarPlus, ChevronLeft, ChevronRight, LoaderCircle, Plus, Trash2 } from 'lucide-react';
import { type FormEventHandler, useState } from 'react';

interface Closure {
    id: number;
    date: string;
    reason: string;
    is_past: boolean;
}

interface Props {
    closures: Closure[];
    year: number;
    loadableYears: number[];
}

export default function Closures({ closures, year, loadableYears }: Props) {
    const addForm = useForm({ date: '', reason: '' });
    const nationalForm = useForm({ year: String(loadableYears[0]) });
    const [toDelete, setToDelete] = useState<Closure | null>(null);
    const [deleting, setDeleting] = useState(false);

    const add: FormEventHandler = (e) => {
        e.preventDefault();
        addForm.post(route('admin.settings.closures.store'), {
            preserveScroll: true,
            onSuccess: () => addForm.reset(),
        });
    };

    const loadNational: FormEventHandler = (e) => {
        e.preventDefault();
        nationalForm.post(route('admin.settings.closures.national'), { preserveScroll: true });
    };

    const confirmDelete = () => {
        if (!toDelete) return;
        router.delete(route('admin.settings.closures.destroy', toDelete.id), {
            preserveScroll: true,
            onStart: () => setDeleting(true),
            onFinish: () => {
                setDeleting(false);
                setToDelete(null);
            },
        });
    };

    const goToYear = (target: number) => router.get(route('admin.settings.closures'), { year: target }, { preserveScroll: true });

    return (
        <AdminSettingsLayout title="Feriados y cierres">
            <div className="space-y-8">
                <section className="space-y-4">
                    <HeadingSmall
                        title="Cargar feriados nacionales"
                        description="Agrega los feriados nacionales del Perú del año elegido. Las fechas que ya existan no se duplican."
                    />
                    <form onSubmit={loadNational} className="flex flex-wrap items-end gap-2">
                        <div className="grid gap-2">
                            <Label htmlFor="national-year">Año</Label>
                            <Select value={nationalForm.data.year} onValueChange={(v) => nationalForm.setData('year', v)}>
                                <SelectTrigger id="national-year" className="w-32">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {loadableYears.map((y) => (
                                        <SelectItem key={y} value={String(y)}>
                                            {y}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <Button type="submit" variant="outline" disabled={nationalForm.processing}>
                            {nationalForm.processing ? <LoaderCircle className="animate-spin" /> : <CalendarPlus />}
                            Cargar feriados
                        </Button>
                    </form>
                    <InputError message={nationalForm.errors.year} />
                    <p className="text-muted-foreground text-xs">
                        Revisa la lista: los días no laborables que decreta el Gobierno cada año no se incluyen y puedes agregarlos abajo.
                    </p>
                </section>

                <section className="space-y-4">
                    <HeadingSmall title="Agregar un cierre" description="Feriado regional, vacaciones de la clínica u otro día sin atención." />
                    <form onSubmit={add} className="grid gap-2 sm:grid-cols-[11rem_1fr_auto] sm:items-start">
                        <div className="grid gap-1">
                            <Label htmlFor="closure-date" className="sr-only">
                                Fecha
                            </Label>
                            <Input
                                id="closure-date"
                                type="date"
                                value={addForm.data.date}
                                onChange={(e) => addForm.setData('date', e.target.value)}
                                required
                            />
                            <InputError message={addForm.errors.date} />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="closure-reason" className="sr-only">
                                Motivo
                            </Label>
                            <Input
                                id="closure-reason"
                                placeholder="Motivo"
                                value={addForm.data.reason}
                                onChange={(e) => addForm.setData('reason', e.target.value)}
                                required
                            />
                            <InputError message={addForm.errors.reason} />
                        </div>
                        <Button type="submit" disabled={addForm.processing}>
                            <Plus /> Agregar
                        </Button>
                    </form>
                </section>

                <section className="space-y-3">
                    <div className="flex items-center justify-between">
                        <HeadingSmall title={`Cierres de ${year}`} />
                        <div className="flex items-center gap-1">
                            <Button variant="outline" size="icon" onClick={() => goToYear(year - 1)} title="Año anterior">
                                <ChevronLeft />
                            </Button>
                            <Button variant="outline" size="icon" onClick={() => goToYear(year + 1)} title="Año siguiente">
                                <ChevronRight />
                            </Button>
                        </div>
                    </div>

                    {closures.length === 0 ? (
                        <p className="text-muted-foreground rounded-lg border p-6 text-center text-sm">No hay cierres registrados en {year}.</p>
                    ) : (
                        <ul className="divide-y rounded-lg border">
                            {closures.map((closure) => (
                                <li key={closure.id} className={cn('flex items-center gap-3 px-3 py-2', closure.is_past && 'text-muted-foreground')}>
                                    <span className="w-24 shrink-0 font-medium tabular-nums">{formatDate(closure.date)}</span>
                                    <span className="hidden w-24 shrink-0 text-sm sm:inline">{formatWeekday(closure.date)}</span>
                                    <span className="flex-1">{closure.reason}</span>
                                    <Button variant="ghost" size="icon" onClick={() => setToDelete(closure)} title="Eliminar">
                                        <Trash2 className="text-red-600" />
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>

            <ConfirmDialog
                open={toDelete !== null}
                onOpenChange={(open) => !open && setToDelete(null)}
                title="Eliminar cierre"
                description={toDelete ? `¿Eliminar "${toDelete.reason}" del ${formatDate(toDelete.date)}?` : ''}
                confirmLabel="Eliminar"
                destructive
                processing={deleting}
                onConfirm={confirmDelete}
            />
        </AdminSettingsLayout>
    );
}
