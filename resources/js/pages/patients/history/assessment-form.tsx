import { type AssessmentOptions, painColor } from '@/components/clinical/types';
import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
import { OptionSelect } from '@/components/option-select';
import { type PatientHeader } from '@/components/patients/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/Textarea';
import PatientLayout from '@/layouts/patient-layout';
import { todayIso } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Link, useForm } from '@inertiajs/react';
import { LoaderCircle, Plus, X } from 'lucide-react';
import { type FormEventHandler } from 'react';

interface RomRow {
    joint: string;
    movement: string;
    side: string;
    mode: string;
    degrees: string;
}

interface StrengthRow {
    muscle_group: string;
    side: string;
    grade: string;
}

interface FormData {
    type: string;
    assessed_on: string;
    pain_score: string;
    pain_location: string;
    special_tests: string;
    observations: string;
    rom: RomRow[];
    strength: StrengthRow[];
}

interface Props {
    patient: PatientHeader;
    record: { id: number; title: string; opened_on: string };
    assessmentId: number | null;
    values: FormData;
    options: AssessmentOptions;
}

const NO_SIDE = 'no_aplica';

export default function AssessmentForm({ patient, record, assessmentId, values, options }: Props) {
    const { data, setData, post, put, processing, errors } = useForm<FormData>(values);
    const err = errors as Record<string, string | undefined>;

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (assessmentId) put(route('patients.history.assessments.update', [patient.id, record.id, assessmentId]));
        else post(route('patients.history.assessments.store', [patient.id, record.id]));
    };

    const movementOf = (joint: string, movement: string) =>
        options.joints.find((j) => j.value === joint)?.movements.find((m) => m.value === movement);
    const muscleOf = (key: string) => options.muscleGroups.find((m) => m.value === key);

    const updateRom = (i: number, patch: Partial<RomRow>) =>
        setData(
            'rom',
            data.rom.map((r, idx) => (idx === i ? { ...r, ...patch } : r)),
        );
    const updateStrength = (i: number, patch: Partial<StrengthRow>) =>
        setData(
            'strength',
            data.strength.map((r, idx) => (idx === i ? { ...r, ...patch } : r)),
        );

    const addRom = () => {
        const last = data.rom[data.rom.length - 1];
        setData('rom', [...data.rom, { joint: last?.joint ?? '', movement: '', side: last?.side ?? '', mode: last?.mode ?? 'activo', degrees: '' }]);
    };
    const addStrength = () => {
        const last = data.strength[data.strength.length - 1];
        setData('strength', [...data.strength, { muscle_group: '', side: last?.side ?? '', grade: '' }]);
    };

    const cancelHref = assessmentId
        ? route('patients.history.assessments.show', [patient.id, record.id, assessmentId])
        : route('patients.history.records.show', [patient.id, record.id]);

    return (
        <PatientLayout patient={patient} title={assessmentId ? 'Editar evaluación' : 'Nueva evaluación'}>
            <form onSubmit={submit} className="mx-auto flex max-w-5xl flex-col gap-4">
                <div>
                    <h2 className="text-lg font-semibold">{assessmentId ? 'Editar evaluación' : 'Nueva evaluación'}</h2>
                    <p className="text-muted-foreground text-sm">Episodio {record.title}</p>
                </div>

                <Card>
                    <CardContent className="grid gap-4 pt-6 sm:grid-cols-2">
                        <FormField id="type" label="Tipo" error={errors.type} required>
                            <OptionSelect id="type" value={data.type} onChange={(v) => setData('type', v)} options={options.types} />
                        </FormField>
                        <FormField id="assessed_on" label="Fecha" error={errors.assessed_on} required>
                            <Input
                                id="assessed_on"
                                type="date"
                                value={data.assessed_on}
                                min={record.opened_on}
                                max={todayIso()}
                                onChange={(e) => setData('assessed_on', e.target.value)}
                            />
                        </FormField>

                        <div className="grid gap-2 sm:col-span-2">
                            <span className="text-sm font-medium">Dolor (EVA 0–10)</span>
                            <div className="flex flex-wrap gap-1.5" role="radiogroup" aria-label="Dolor EVA">
                                {Array.from({ length: 11 }, (_, n) => {
                                    const selected = data.pain_score === String(n);
                                    return (
                                        <button
                                            key={n}
                                            type="button"
                                            role="radio"
                                            aria-checked={selected}
                                            onClick={() => setData('pain_score', selected ? '' : String(n))}
                                            className={cn(
                                                'size-9 rounded-md border text-sm font-semibold transition-colors',
                                                selected ? painColor(n) + ' border-transparent' : 'hover:bg-muted',
                                            )}
                                        >
                                            {n}
                                        </button>
                                    );
                                })}
                            </div>
                            <p className="text-muted-foreground text-xs">
                                0 = sin dolor · 10 = el peor dolor imaginable. Pulsa de nuevo para quitar.
                            </p>
                            <InputError message={errors.pain_score} />
                        </div>

                        <FormField id="pain_location" label="Localización del dolor" error={errors.pain_location} className="sm:col-span-2">
                            <Input
                                id="pain_location"
                                value={data.pain_location}
                                onChange={(e) => setData('pain_location', e.target.value)}
                                maxLength={500}
                            />
                        </FormField>
                        <FormField id="special_tests" label="Pruebas especiales" error={errors.special_tests}>
                            <Textarea
                                id="special_tests"
                                rows={3}
                                className="w-full"
                                value={data.special_tests}
                                onChange={(e) => setData('special_tests', e.target.value)}
                                maxLength={5000}
                            />
                        </FormField>
                        <FormField id="observations" label="Observaciones" error={errors.observations}>
                            <Textarea
                                id="observations"
                                rows={3}
                                className="w-full"
                                value={data.observations}
                                onChange={(e) => setData('observations', e.target.value)}
                                maxLength={5000}
                            />
                        </FormField>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0">
                        <div className="space-y-1">
                            <CardTitle className="text-base">Rango de movimiento (ROM)</CardTitle>
                            <CardDescription>Grados medidos con goniómetro. Se muestra el rango normal de referencia.</CardDescription>
                        </div>
                        <Button type="button" variant="outline" size="sm" onClick={addRom}>
                            <Plus /> Agregar
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {data.rom.length === 0 && <p className="text-muted-foreground text-sm">Sin mediciones.</p>}
                        {data.rom.map((row, i) => {
                            const joint = options.joints.find((j) => j.value === row.joint);
                            const movement = movementOf(row.joint, row.movement);
                            const sided = movement?.sided ?? true;
                            return (
                                <div
                                    key={i}
                                    className="grid gap-2 rounded-lg border p-3 sm:grid-cols-[1.2fr_1.4fr_1fr_1fr_0.9fr_auto] sm:items-start"
                                >
                                    <div>
                                        <OptionSelect
                                            id={`rom-${i}-joint`}
                                            value={row.joint}
                                            placeholder="Articulación"
                                            onChange={(v) => updateRom(i, { joint: v, movement: '' })}
                                            options={options.joints}
                                        />
                                        <InputError message={err[`rom.${i}.joint`]} />
                                    </div>
                                    <div>
                                        <OptionSelect
                                            id={`rom-${i}-movement`}
                                            value={row.movement}
                                            placeholder="Movimiento"
                                            onChange={(v) => {
                                                const m = movementOf(row.joint, v);
                                                updateRom(i, { movement: v, side: m && !m.sided ? NO_SIDE : row.side === NO_SIDE ? '' : row.side });
                                            }}
                                            options={joint?.movements ?? []}
                                        />
                                        <InputError message={err[`rom.${i}.movement`]} />
                                    </div>
                                    <div>
                                        {sided ? (
                                            <OptionSelect
                                                id={`rom-${i}-side`}
                                                value={row.side === NO_SIDE ? '' : row.side}
                                                placeholder="Lado"
                                                onChange={(v) => updateRom(i, { side: v })}
                                                options={options.sides}
                                            />
                                        ) : (
                                            <Input value="No aplica" disabled />
                                        )}
                                        <InputError message={err[`rom.${i}.side`]} />
                                    </div>
                                    <div>
                                        <OptionSelect
                                            id={`rom-${i}-mode`}
                                            value={row.mode}
                                            onChange={(v) => updateRom(i, { mode: v })}
                                            options={options.modes}
                                        />
                                        <InputError message={err[`rom.${i}.mode`]} />
                                    </div>
                                    <div>
                                        <div className="flex items-center gap-1">
                                            <Input
                                                type="number"
                                                inputMode="numeric"
                                                min={-30}
                                                max={200}
                                                step={1}
                                                value={row.degrees}
                                                aria-label="Grados"
                                                onChange={(e) => updateRom(i, { degrees: e.target.value })}
                                            />
                                            <span className="text-muted-foreground text-sm">°</span>
                                        </div>
                                        {movement && (
                                            <p className="text-muted-foreground mt-1 text-xs">
                                                Normal {movement.normal[0]}–{movement.normal[1]}°
                                            </p>
                                        )}
                                        <InputError message={err[`rom.${i}.degrees`]} />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        title="Quitar"
                                        onClick={() =>
                                            setData(
                                                'rom',
                                                data.rom.filter((_, idx) => idx !== i),
                                            )
                                        }
                                    >
                                        <X />
                                    </Button>
                                </div>
                            );
                        })}
                        <InputError message={errors.rom} />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0">
                        <div className="space-y-1">
                            <CardTitle className="text-base">Fuerza muscular (Daniels 0–5)</CardTitle>
                            <CardDescription>0 sin contracción · 3 contra la gravedad · 5 normal.</CardDescription>
                        </div>
                        <Button type="button" variant="outline" size="sm" onClick={addStrength}>
                            <Plus /> Agregar
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {data.strength.length === 0 && <p className="text-muted-foreground text-sm">Sin mediciones.</p>}
                        {data.strength.map((row, i) => {
                            const sided = muscleOf(row.muscle_group)?.sided ?? true;
                            return (
                                <div key={i} className="grid gap-2 rounded-lg border p-3 sm:grid-cols-[2fr_1fr_1.3fr_auto] sm:items-start">
                                    <div>
                                        <OptionSelect
                                            id={`str-${i}-group`}
                                            value={row.muscle_group}
                                            placeholder="Grupo muscular"
                                            onChange={(v) => {
                                                const g = muscleOf(v);
                                                updateStrength(i, {
                                                    muscle_group: v,
                                                    side: g && !g.sided ? NO_SIDE : row.side === NO_SIDE ? '' : row.side,
                                                });
                                            }}
                                            options={options.muscleGroups}
                                        />
                                        <InputError message={err[`strength.${i}.muscle_group`]} />
                                    </div>
                                    <div>
                                        {sided ? (
                                            <OptionSelect
                                                id={`str-${i}-side`}
                                                value={row.side === NO_SIDE ? '' : row.side}
                                                placeholder="Lado"
                                                onChange={(v) => updateStrength(i, { side: v })}
                                                options={options.sides}
                                            />
                                        ) : (
                                            <Input value="No aplica" disabled />
                                        )}
                                        <InputError message={err[`strength.${i}.side`]} />
                                    </div>
                                    <div>
                                        <OptionSelect
                                            id={`str-${i}-grade`}
                                            value={row.grade}
                                            placeholder="Grado"
                                            onChange={(v) => updateStrength(i, { grade: v })}
                                            options={options.strengthGrades}
                                        />
                                        <InputError message={err[`strength.${i}.grade`]} />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        title="Quitar"
                                        onClick={() =>
                                            setData(
                                                'strength',
                                                data.strength.filter((_, idx) => idx !== i),
                                            )
                                        }
                                    >
                                        <X />
                                    </Button>
                                </div>
                            );
                        })}
                        <InputError message={errors.strength} />
                    </CardContent>
                </Card>

                <div className="bg-background sticky bottom-0 flex justify-end gap-2 border-t py-3">
                    <Button variant="secondary" asChild>
                        <Link href={cancelHref}>Cancelar</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        {assessmentId ? 'Guardar cambios' : 'Registrar evaluación'}
                    </Button>
                </div>
            </form>
        </PatientLayout>
    );
}
