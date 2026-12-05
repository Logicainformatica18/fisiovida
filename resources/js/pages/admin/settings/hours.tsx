import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import AdminSettingsLayout from '@/layouts/admin-settings-layout';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

interface Day {
    day_of_week: number;
    day_name: string;
    is_open: boolean;
    opens_at: string;
    closes_at: string;
}

export default function BusinessHours({ hours }: { hours: Day[] }) {
    const { data, setData, put, processing, errors } = useForm<{ hours: Day[] }>({ hours });

    const update = (index: number, changes: Partial<Day>) => {
        setData(
            'hours',
            data.hours.map((day, i) => (i === index ? { ...day, ...changes } : day)),
        );
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put(route('admin.settings.hours.update'), { preserveScroll: true });
    };

    const error = (index: number, field: string) => (errors as Record<string, string>)[`hours.${index}.${field}`];

    return (
        <AdminSettingsLayout title="Horario de atención">
            <form onSubmit={submit} className="space-y-6">
                <HeadingSmall title="Horario semanal" description="Las citas solo se podrán agendar dentro de este horario." />

                <div className="divide-y rounded-lg border">
                    {data.hours.map((day, index) => (
                        <div key={day.day_of_week} className="grid items-center gap-3 p-3 sm:grid-cols-[9rem_6rem_1fr]">
                            <span className="font-medium">{day.day_name}</span>
                            <div className="flex items-center gap-2">
                                <Switch
                                    id={`open-${day.day_of_week}`}
                                    checked={day.is_open}
                                    onCheckedChange={(checked) =>
                                        update(index, {
                                            is_open: checked,
                                            opens_at: checked && !day.opens_at ? '08:00' : day.opens_at,
                                            closes_at: checked && !day.closes_at ? '13:00' : day.closes_at,
                                        })
                                    }
                                />
                                <Label htmlFor={`open-${day.day_of_week}`} className="text-sm font-normal">
                                    {day.is_open ? 'Abierto' : 'Cerrado'}
                                </Label>
                            </div>
                            {day.is_open ? (
                                <div className="flex flex-col gap-1">
                                    <div className="flex items-center gap-2">
                                        <Input
                                            type="time"
                                            aria-label={`Apertura ${day.day_name}`}
                                            className="w-32"
                                            value={day.opens_at}
                                            onChange={(e) => update(index, { opens_at: e.target.value })}
                                        />
                                        <span className="text-muted-foreground">a</span>
                                        <Input
                                            type="time"
                                            aria-label={`Cierre ${day.day_name}`}
                                            className="w-32"
                                            value={day.closes_at}
                                            onChange={(e) => update(index, { closes_at: e.target.value })}
                                        />
                                    </div>
                                    <InputError message={error(index, 'opens_at') ?? error(index, 'closes_at')} />
                                </div>
                            ) : (
                                <span className="text-muted-foreground text-sm">Sin atención</span>
                            )}
                        </div>
                    ))}
                </div>

                <div className="flex justify-end">
                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        Guardar horario
                    </Button>
                </div>
            </form>
        </AdminSettingsLayout>
    );
}
