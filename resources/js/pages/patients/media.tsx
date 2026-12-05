import { DeleteDialog } from '@/components/clinical/delete-dialog';
import { FilterSelect } from '@/components/filter-select';
import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
import { OptionSelect } from '@/components/option-select';
import { Pagination } from '@/components/pagination';
import { type PatientHeader } from '@/components/patients/types';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/Textarea';
import { useFilters } from '@/hooks/use-filters';
import PatientLayout from '@/layouts/patient-layout';
import { formatDate, formatDateTime, todayIso } from '@/lib/format';
import { type Option, type Paginated } from '@/types';
import { Link, useForm } from '@inertiajs/react';
import { Download, Film, ImageIcon, ImageOff, Info, LoaderCircle, Pencil, ShieldAlert, Trash2, Upload } from 'lucide-react';
import { type FormEventHandler, useState } from 'react';

interface MediaItem {
    id: number;
    kind: 'image' | 'video';
    mime: string;
    size: number;
    taken_on: string;
    description: string | null;
    original_name: string | null;
    clinical_record_id: number | null;
    episode: string | null;
    uploaded_by: string | null;
    created_at: string | null;
    thumbnail_status: 'pending' | 'ready' | 'failed' | 'none';
    thumbnail_url: string | null;
    url: string;
    download_url: string;
    can: { update: boolean; delete: boolean };
}

interface Props {
    patient: PatientHeader;
    media: Paginated<MediaItem>;
    filters: { episodio: string; tipo: string };
    episodes: Option[];
    usedBytes: number;
    limits: { imageMb: number; videoMb: number; maxFiles: number; accept: string };
    can: { upload: boolean; hasMediaConsent: boolean };
}

const KINDS: Option[] = [
    { value: 'image', label: 'Fotos' },
    { value: 'video', label: 'Videos' },
];

function formatBytes(bytes: number): string {
    if (bytes < 1024 * 1024) return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    if (bytes < 1024 * 1024 * 1024) return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
    return `${(bytes / 1024 / 1024 / 1024).toFixed(2)} GB`;
}

export default function PatientMediaPage({ patient, media, filters, episodes, usedBytes, limits, can }: Props) {
    const { filters: values, setFilter: set } = useFilters(filters);
    const [uploading, setUploading] = useState(false);
    const [viewing, setViewing] = useState<MediaItem | null>(null);
    const [editing, setEditing] = useState<MediaItem | null>(null);
    const [deleting, setDeleting] = useState<MediaItem | null>(null);

    return (
        <PatientLayout
            patient={patient}
            title="Fotos y videos"
            actions={
                can.upload && (
                    <Button onClick={() => setUploading(true)}>
                        <Upload /> Subir fotos o videos
                    </Button>
                )
            }
        >
            <div className="space-y-4">
                {!can.hasMediaConsent && (
                    <Alert>
                        <ShieldAlert />
                        <AlertDescription>
                            <span>
                                Para subir fotos o videos el paciente debe tener un consentimiento vigente que autorice imágenes.{' '}
                                <Link href={route('patients.consents.index', patient.id)} className="font-medium underline underline-offset-4">
                                    Ver consentimiento
                                </Link>
                            </span>
                        </AlertDescription>
                    </Alert>
                )}

                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex flex-wrap gap-2">
                        <FilterSelect value={values.tipo} onChange={(v) => set('tipo', v)} options={KINDS} allLabel="Fotos y videos" />
                        {episodes.length > 0 && (
                            <FilterSelect
                                value={values.episodio}
                                onChange={(v) => set('episodio', v)}
                                options={episodes}
                                allLabel="Todos los episodios"
                            />
                        )}
                    </div>
                    <p className="text-muted-foreground text-sm">
                        {media.total} {media.total === 1 ? 'archivo' : 'archivos'} · {formatBytes(usedBytes)} usados
                    </p>
                </div>

                {media.data.length === 0 ? (
                    <Card>
                        <CardContent className="text-muted-foreground py-10 text-center text-sm">No hay fotos ni videos.</CardContent>
                    </Card>
                ) : (
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                        {media.data.map((m) => (
                            <figure key={m.id} className="group overflow-hidden rounded-lg border">
                                <button type="button" onClick={() => setViewing(m)} className="bg-muted relative block aspect-square w-full">
                                    <Thumb item={m} />
                                    {m.kind === 'video' && (
                                        <span className="absolute top-1 right-1 rounded bg-black/60 px-1.5 py-0.5 text-[10px] font-medium text-white">
                                            VIDEO
                                        </span>
                                    )}
                                </button>
                                <figcaption className="space-y-0.5 p-2 text-xs">
                                    <p className="font-medium">{formatDate(m.taken_on)}</p>
                                    {m.description && <p className="text-muted-foreground line-clamp-2">{m.description}</p>}
                                    {m.episode && <p className="text-muted-foreground line-clamp-1">Episodio {m.episode}</p>}
                                </figcaption>
                            </figure>
                        ))}
                    </div>
                )}

                <Pagination paginator={media} />
            </div>

            {can.upload && <UploadDialog open={uploading} onOpenChange={setUploading} patientId={patient.id} episodes={episodes} limits={limits} />}

            <Dialog open={viewing !== null} onOpenChange={(o) => !o && setViewing(null)}>
                <DialogContent className="max-h-[95svh] overflow-y-auto sm:max-w-4xl">
                    {viewing && (
                        <>
                            <DialogHeader>
                                <DialogTitle>
                                    {viewing.kind === 'image' ? 'Foto' : 'Video'} · {formatDate(viewing.taken_on)}
                                </DialogTitle>
                                <DialogDescription>
                                    Subido por {viewing.uploaded_by ?? '—'} el {formatDateTime(viewing.created_at)} · {formatBytes(viewing.size)}
                                </DialogDescription>
                            </DialogHeader>
                            <div className="flex justify-center rounded-md bg-black">
                                {viewing.kind === 'image' ? (
                                    <img
                                        src={viewing.url}
                                        alt={viewing.description ?? 'Foto del paciente'}
                                        className="max-h-[65svh] object-contain"
                                    />
                                ) : (
                                    <video src={viewing.url} controls playsInline preload="metadata" className="max-h-[65svh] w-full" />
                                )}
                            </div>
                            {viewing.description && <p className="text-sm whitespace-pre-line">{viewing.description}</p>}
                            {viewing.episode && <p className="text-muted-foreground text-sm">Episodio: {viewing.episode}</p>}
                            <DialogFooter className="gap-2 sm:justify-between">
                                <div className="flex gap-2">
                                    {viewing.can.update && (
                                        <Button
                                            variant="outline"
                                            onClick={() => {
                                                setEditing(viewing);
                                                setViewing(null);
                                            }}
                                        >
                                            <Pencil /> Editar datos
                                        </Button>
                                    )}
                                    {viewing.can.delete && (
                                        <Button
                                            variant="ghost"
                                            onClick={() => {
                                                setDeleting(viewing);
                                                setViewing(null);
                                            }}
                                        >
                                            <Trash2 className="text-red-600" /> Eliminar
                                        </Button>
                                    )}
                                </div>
                                <Button asChild>
                                    <a href={viewing.download_url}>
                                        <Download /> Descargar
                                    </a>
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </DialogContent>
            </Dialog>

            {editing && <EditDialog item={editing} onClose={() => setEditing(null)} patientId={patient.id} episodes={episodes} />}

            {deleting && (
                <DeleteDialog
                    open
                    onOpenChange={(o) => !o && setDeleting(null)}
                    url={route('patients.media.destroy', [patient.id, deleting.id])}
                    what={deleting.kind === 'image' ? 'foto' : 'video'}
                />
            )}
        </PatientLayout>
    );
}

function Thumb({ item }: { item: MediaItem }) {
    if (item.kind === 'video') return <Film className="text-muted-foreground absolute inset-0 m-auto size-10" />;
    if (item.thumbnail_url) return <img src={item.thumbnail_url} alt="" loading="lazy" className="absolute inset-0 size-full object-cover" />;
    if (item.thumbnail_status === 'pending') return <ImageIcon className="text-muted-foreground absolute inset-0 m-auto size-10 animate-pulse" />;
    return <ImageOff className="text-muted-foreground absolute inset-0 m-auto size-10" />;
}

function UploadDialog({
    open,
    onOpenChange,
    patientId,
    episodes,
    limits,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    patientId: number;
    episodes: Option[];
    limits: Props['limits'];
}) {
    const { data, setData, post, processing, errors, progress, reset } = useForm<{
        files: File[];
        taken_on: string;
        clinical_record_id: string;
        description: string;
    }>({ files: [], taken_on: todayIso(), clinical_record_id: '', description: '' });
    const err = errors as Record<string, string | undefined>;

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('patients.media.store', patientId), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onOpenChange(false);
            },
        });
    };

    const fileErrors = Object.entries(err).filter(([k, v]) => k.startsWith('files.') && v);

    return (
        <Dialog open={open} onOpenChange={(o) => !processing && onOpenChange(o)}>
            <DialogContent className="sm:max-w-lg">
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Subir fotos o videos</DialogTitle>
                        <DialogDescription>
                            Fotos JPG, PNG o WebP de hasta {limits.imageMb} MB; videos MP4, MOV o WebM de hasta {limits.videoMb} MB. Máximo{' '}
                            {limits.maxFiles} archivos por vez.
                        </DialogDescription>
                    </DialogHeader>

                    <Alert>
                        <Info />
                        <AlertDescription>
                            En iPhone, usa Ajustes &gt; Cámara &gt; Formatos &gt; Más compatible para que los videos se vean en cualquier navegador.
                        </AlertDescription>
                    </Alert>

                    <FormField id="files" label="Archivos" error={errors.files} required>
                        <Input
                            id="files"
                            type="file"
                            multiple
                            accept={limits.accept}
                            onChange={(e) => setData('files', Array.from(e.target.files ?? []).slice(0, limits.maxFiles))}
                        />
                    </FormField>
                    {data.files.length > 0 && (
                        <ul className="text-muted-foreground space-y-0.5 text-xs">
                            {data.files.map((f, i) => (
                                <li key={i}>
                                    {f.name} · {formatBytes(f.size)}
                                </li>
                            ))}
                        </ul>
                    )}
                    {fileErrors.map(([k, v]) => (
                        <InputError key={k} message={v} />
                    ))}

                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField id="taken_on" label="Fecha" error={errors.taken_on} required>
                            <Input
                                id="taken_on"
                                type="date"
                                max={todayIso()}
                                value={data.taken_on}
                                onChange={(e) => setData('taken_on', e.target.value)}
                            />
                        </FormField>
                        <FormField id="clinical_record_id" label="Episodio (opcional)" error={errors.clinical_record_id}>
                            <OptionSelect
                                id="clinical_record_id"
                                value={data.clinical_record_id}
                                onChange={(v) => setData('clinical_record_id', v)}
                                options={episodes}
                                clearable
                                placeholder="Sin episodio"
                            />
                        </FormField>
                    </div>
                    <FormField id="description" label="Descripción" error={errors.description}>
                        <Textarea
                            id="description"
                            rows={2}
                            className="w-full"
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            maxLength={1000}
                        />
                    </FormField>

                    {progress && (
                        <div className="bg-muted h-2 overflow-hidden rounded">
                            <div className="bg-primary h-full transition-all" style={{ width: `${progress.percentage ?? 0}%` }} />
                        </div>
                    )}

                    <DialogFooter className="gap-2">
                        <Button type="button" variant="secondary" onClick={() => onOpenChange(false)} disabled={processing}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing || data.files.length === 0}>
                            {processing && <LoaderCircle className="animate-spin" />}
                            Subir
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function EditDialog({ item, onClose, patientId, episodes }: { item: MediaItem; onClose: () => void; patientId: number; episodes: Option[] }) {
    const { data, setData, put, processing, errors } = useForm({
        taken_on: item.taken_on,
        clinical_record_id: item.clinical_record_id ? String(item.clinical_record_id) : '',
        description: item.description ?? '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put(route('patients.media.update', [patientId, item.id]), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Editar datos del archivo</DialogTitle>
                        <DialogDescription>El archivo no cambia; solo su fecha, episodio y descripción.</DialogDescription>
                    </DialogHeader>
                    <FormField id="edit_taken_on" label="Fecha" error={errors.taken_on} required>
                        <Input
                            id="edit_taken_on"
                            type="date"
                            max={todayIso()}
                            value={data.taken_on}
                            onChange={(e) => setData('taken_on', e.target.value)}
                        />
                    </FormField>
                    <FormField id="edit_record" label="Episodio" error={errors.clinical_record_id}>
                        <OptionSelect
                            id="edit_record"
                            value={data.clinical_record_id}
                            onChange={(v) => setData('clinical_record_id', v)}
                            options={episodes}
                            clearable
                            placeholder="Sin episodio"
                        />
                    </FormField>
                    <FormField id="edit_description" label="Descripción" error={errors.description}>
                        <Textarea
                            id="edit_description"
                            rows={3}
                            className="w-full"
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            maxLength={1000}
                        />
                    </FormField>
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
