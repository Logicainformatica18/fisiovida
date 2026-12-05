import { DeleteDialog } from '@/components/clinical/delete-dialog';
import { type MeasurementSeries, type PainPoint, MeasurementChart, PainChart } from '@/components/clinical/evolution-charts';
import { ClinicalText, PainBadge } from '@/components/clinical/measurements';
import { RevisionsButton } from '@/components/clinical/revisions-dialog';
import { painColor } from '@/components/clinical/types';
import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
import { OptionSelect } from '@/components/option-select';
import { type PatientHeader } from '@/components/patients/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/Textarea';
import PatientLayout from '@/layouts/patient-layout';
import { formatDate, formatDateTime, todayIso } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type Option } from '@/types';
import { Link, router, useForm } from '@inertiajs/react';
import { LoaderCircle, Pencil, Plus, Trash2 } from 'lucide-react';
import { type FormEventHandler, useState } from 'react';

type SoapKey = 'subjective' | 'objective' | 'assessment' | 'plan';

interface Note extends Record<SoapKey, string | null> {
    id: number;
    noted_on: string;
    author: string | null;
    pain_score: number | null;
    updated_at: string | null;
    created_at: string | null;
    revisions_url: string;
    can: { update: boolean; delete: boolean; viewRevisions: boolean };
}

interface CompareRow {
    label: string;
    side: string;
    mode?: string;
    normal_max?: number | null;
    initial: number | null;
    last: number | null;
}

interface EvolutionData {
    pain: PainPoint[];
    rom: MeasurementSeries[];
    strength: MeasurementSeries[];
    comparison: {
        initial: { date: string; label: string };
        last: { date: string; label: string };
        pain: { initial: number | null; last: number | null };
        rom: CompareRow[];
        strength: CompareRow[];
    } | null;
}

interface Props {
    patient: PatientHeader;
    episodes: Option[];
    episode: { id: number; opened_on: string; status_label: string; is_open: boolean } | null;
    data: EvolutionData | null;
    notes: Note[];
    labels: Record<SoapKey, string>;
    can: { addNote: boolean };
}

export default function Evolution({ patient, episodes, episode, data, notes, labels, can }: Props) {
    const [noteForm, setNoteForm] = useState<Note | 'new' | null>(null);
    const [deleting, setDeleting] = useState<Note | null>(null);
    const [romKey, setRomKey] = useState(data?.rom[0]?.key ?? '');
    const [strengthKey, setStrengthKey] = useState(data?.strength[0]?.key ?? '');

    const rom = data?.rom.find((s) => s.key === romKey) ?? data?.rom[0];
    const strength = data?.strength.find((s) => s.key === strengthKey) ?? data?.strength[0];

    if (!episode || !data) {
        return (
            <PatientLayout patient={patient} title="Evolución">
                <Card>
                    <CardContent className="text-muted-foreground py-10 text-center text-sm">
                        No hay episodios clínicos.{' '}
                        <Link href={route('patients.history.index', patient.id)} className="font-medium underline underline-offset-4">
                            Abrir un episodio en Historia clínica
                        </Link>
                    </CardContent>
                </Card>
            </PatientLayout>
        );
    }

    return (
        <PatientLayout
            patient={patient}
            title="Evolución"
            actions={
                can.addNote && (
                    <Button onClick={() => setNoteForm('new')}>
                        <Plus /> Nota SOAP
                    </Button>
                )
            }
        >
            <div className="space-y-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <span className="text-sm font-medium">Episodio</span>
                    <div className="sm:w-96">
                        <OptionSelect
                            id="episode"
                            value={String(episode.id)}
                            onChange={(v) => router.get(route('patients.evolution.index', patient.id), { episodio: v }, { preserveScroll: true })}
                            options={episodes}
                        />
                    </div>
                    <Link
                        href={route('patients.history.records.show', [patient.id, episode.id])}
                        className="text-muted-foreground text-sm hover:underline"
                    >
                        Ver episodio
                    </Link>
                </div>

                {data.comparison && <Comparison c={data.comparison} />}

                <div className="grid gap-4 xl:grid-cols-3">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Dolor (EVA)</CardTitle>
                            <CardDescription>Evaluaciones y notas SOAP</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <PainChart points={data.pain} />
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="space-y-2">
                            <CardTitle className="text-base">Rango de movimiento</CardTitle>
                            {data.rom.length > 1 && (
                                <OptionSelect
                                    id="rom-series"
                                    value={rom?.key ?? ''}
                                    onChange={setRomKey}
                                    options={data.rom.map((s) => ({ value: s.key, label: s.label }))}
                                />
                            )}
                            {data.rom.length === 1 && <CardDescription>{rom?.label}</CardDescription>}
                        </CardHeader>
                        <CardContent>
                            {rom ? (
                                <MeasurementChart series={rom} unit="°" domain={[0, 'auto']} />
                            ) : (
                                <p className="text-muted-foreground text-sm">Sin mediciones de ROM.</p>
                            )}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="space-y-2">
                            <CardTitle className="text-base">Fuerza (Daniels)</CardTitle>
                            {data.strength.length > 1 && (
                                <OptionSelect
                                    id="strength-series"
                                    value={strength?.key ?? ''}
                                    onChange={setStrengthKey}
                                    options={data.strength.map((s) => ({ value: s.key, label: s.label }))}
                                />
                            )}
                            {data.strength.length === 1 && <CardDescription>{strength?.label}</CardDescription>}
                        </CardHeader>
                        <CardContent>
                            {strength ? (
                                <MeasurementChart series={{ ...strength, normal: [0, 5] }} unit="/5" domain={[0, 5]} />
                            ) : (
                                <p className="text-muted-foreground text-sm">Sin mediciones de fuerza.</p>
                            )}
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Notas de evolución (SOAP)</CardTitle>
                        {!episode.is_open && <CardDescription>Episodio cerrado ({episode.status_label}): solo lectura.</CardDescription>}
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {notes.length === 0 && <p className="text-muted-foreground text-sm">Aún no hay notas en este episodio.</p>}
                        {notes.map((n) => (
                            <article key={n.id} className="rounded-lg border p-3 text-sm">
                                <header className="mb-2 flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex items-center gap-2">
                                        <span className="font-medium">{formatDate(n.noted_on)}</span>
                                        <span className="text-muted-foreground text-xs">{n.author ?? '—'}</span>
                                        {n.pain_score !== null && (
                                            <span className="flex items-center gap-1 text-xs">
                                                EVA <PainBadge score={n.pain_score} />
                                            </span>
                                        )}
                                    </div>
                                    <div className="flex gap-1">
                                        {n.can.viewRevisions && <RevisionsButton url={n.revisions_url} />}
                                        {n.can.update && (
                                            <Button variant="ghost" size="sm" onClick={() => setNoteForm(n)}>
                                                <Pencil /> <span className="sr-only">Editar</span>
                                            </Button>
                                        )}
                                        {n.can.delete && (
                                            <Button variant="ghost" size="sm" onClick={() => setDeleting(n)} title="Eliminar nota">
                                                <Trash2 className="text-red-600" />
                                            </Button>
                                        )}
                                    </div>
                                </header>
                                <dl className="grid gap-2 sm:grid-cols-2">
                                    {(Object.keys(labels) as SoapKey[]).map((k) => (
                                        <div key={k}>
                                            <dt className="text-muted-foreground text-xs font-medium">{labels[k]}</dt>
                                            <dd>
                                                <ClinicalText value={n[k]} />
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                                {n.updated_at && n.updated_at !== n.created_at && (
                                    <p className="text-muted-foreground mt-2 text-xs">Editada {formatDateTime(n.updated_at)}</p>
                                )}
                            </article>
                        ))}
                    </CardContent>
                </Card>
            </div>

            {noteForm && (
                <NoteDialog
                    note={noteForm === 'new' ? null : noteForm}
                    onClose={() => setNoteForm(null)}
                    patientId={patient.id}
                    episode={episode}
                    labels={labels}
                />
            )}
            {deleting && (
                <DeleteDialog
                    open
                    onOpenChange={(o) => !o && setDeleting(null)}
                    url={route('patients.evolution.notes.destroy', [patient.id, episode.id, deleting.id])}
                    what="nota de evolución"
                />
            )}
        </PatientLayout>
    );
}

function Diff({
    initial,
    last,
    higherIsBetter = true,
    unit,
}: {
    initial: number | null;
    last: number | null;
    higherIsBetter?: boolean;
    unit: string;
}) {
    if (initial === null || last === null) return <span className="text-muted-foreground">—</span>;
    const diff = last - initial;
    if (diff === 0) return <span className="text-muted-foreground">=</span>;
    const better = higherIsBetter ? diff > 0 : diff < 0;
    return (
        <span className={cn('font-medium tabular-nums', better ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-700 dark:text-red-400')}>
            {diff > 0 ? '+' : ''}
            {diff}
            {unit} {better ? '▲' : '▼'}
        </span>
    );
}

function Comparison({ c }: { c: NonNullable<EvolutionData['comparison']> }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">Inicial vs. última evaluación</CardTitle>
                <CardDescription>
                    {c.initial.label} ({formatDate(c.initial.date)}) frente a {c.last.label.toLowerCase()} ({formatDate(c.last.date)}). Verde =
                    mejora.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Medida</TableHead>
                            <TableHead>Lado</TableHead>
                            <TableHead className="text-right">Inicial</TableHead>
                            <TableHead className="text-right">Última</TableHead>
                            <TableHead className="text-right">Cambio</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow>
                            <TableCell className="font-medium">Dolor (EVA)</TableCell>
                            <TableCell>—</TableCell>
                            <TableCell className="text-right tabular-nums">{c.pain.initial ?? '—'}</TableCell>
                            <TableCell className="text-right tabular-nums">{c.pain.last ?? '—'}</TableCell>
                            <TableCell className="text-right">
                                <Diff initial={c.pain.initial} last={c.pain.last} higherIsBetter={false} unit="" />
                            </TableCell>
                        </TableRow>
                        {c.rom.map((r, i) => (
                            <TableRow key={`r${i}`}>
                                <TableCell>
                                    {r.label} <span className="text-muted-foreground text-xs">({r.mode})</span>
                                </TableCell>
                                <TableCell>{r.side}</TableCell>
                                <TableCell className="text-right tabular-nums">{r.initial === null ? '—' : `${r.initial}°`}</TableCell>
                                <TableCell className="text-right tabular-nums">{r.last === null ? '—' : `${r.last}°`}</TableCell>
                                <TableCell className="text-right">
                                    <Diff initial={r.initial} last={r.last} unit="°" />
                                </TableCell>
                            </TableRow>
                        ))}
                        {c.strength.map((r, i) => (
                            <TableRow key={`s${i}`}>
                                <TableCell>{r.label}</TableCell>
                                <TableCell>{r.side}</TableCell>
                                <TableCell className="text-right tabular-nums">{r.initial === null ? '—' : `${r.initial}/5`}</TableCell>
                                <TableCell className="text-right tabular-nums">{r.last === null ? '—' : `${r.last}/5`}</TableCell>
                                <TableCell className="text-right">
                                    <Diff initial={r.initial} last={r.last} unit="" />
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </CardContent>
        </Card>
    );
}

function NoteDialog({
    note,
    onClose,
    patientId,
    episode,
    labels,
}: {
    note: Note | null;
    onClose: () => void;
    patientId: number;
    episode: NonNullable<Props['episode']>;
    labels: Record<SoapKey, string>;
}) {
    const { data, setData, post, put, processing, errors } = useForm({
        noted_on: note?.noted_on ?? todayIso(),
        pain_score: note?.pain_score === null || note?.pain_score === undefined ? '' : String(note.pain_score),
        subjective: note?.subjective ?? '',
        objective: note?.objective ?? '',
        assessment: note?.assessment ?? '',
        plan: note?.plan ?? '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: onClose };
        if (note) put(route('patients.evolution.notes.update', [patientId, episode.id, note.id]), opts);
        else post(route('patients.evolution.notes.store', [patientId, episode.id]), opts);
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="max-h-[92svh] overflow-y-auto sm:max-w-2xl">
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>{note ? 'Editar nota SOAP' : 'Nueva nota SOAP'}</DialogTitle>
                        <DialogDescription>Se guarda cifrada. Completa al menos una sección.</DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-4 sm:grid-cols-[12rem_1fr]">
                        <FormField id="noted_on" label="Fecha" error={errors.noted_on} required>
                            <Input
                                id="noted_on"
                                type="date"
                                min={episode.opened_on}
                                max={todayIso()}
                                value={data.noted_on}
                                onChange={(e) => setData('noted_on', e.target.value)}
                            />
                        </FormField>
                        <div className="grid content-start gap-2">
                            <span className="text-sm font-medium">Dolor (EVA)</span>
                            <div className="flex flex-wrap gap-1">
                                {Array.from({ length: 11 }, (_, n) => {
                                    const selected = data.pain_score === String(n);
                                    return (
                                        <button
                                            key={n}
                                            type="button"
                                            aria-pressed={selected}
                                            onClick={() => setData('pain_score', selected ? '' : String(n))}
                                            className={cn(
                                                'size-8 rounded-md border text-xs font-semibold',
                                                selected ? painColor(n) + ' border-transparent' : 'hover:bg-muted',
                                            )}
                                        >
                                            {n}
                                        </button>
                                    );
                                })}
                            </div>
                            <InputError message={errors.pain_score} />
                        </div>
                    </div>
                    {(Object.keys(labels) as SoapKey[]).map((k) => (
                        <FormField key={k} id={k} label={labels[k]} error={errors[k]}>
                            <Textarea
                                id={k}
                                rows={2}
                                className="w-full"
                                value={data[k]}
                                onChange={(e) => setData(k, e.target.value)}
                                maxLength={5000}
                            />
                        </FormField>
                    ))}
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="secondary" onClick={onClose}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="animate-spin" />}
                            Guardar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
