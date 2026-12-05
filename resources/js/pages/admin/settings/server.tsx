import HeadingSmall from '@/components/heading-small';
import { StatusBadge } from '@/components/status-badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import AdminSettingsLayout from '@/layouts/admin-settings-layout';
import { formatDateTime } from '@/lib/format';
import { AlertTriangle } from 'lucide-react';
import { type ReactNode } from 'react';

interface Props {
    php: { version: string; upload_max_filesize: string; post_max_size: string; memory_limit: string; max_execution_time: string };
    media: { max_image_mb: number; max_video_mb: number; upload_ok: boolean; post_ok: boolean };
    extensions: { gd: boolean; gd_webp: boolean; exif: boolean; fileinfo: boolean };
    scheduler: { last_run: string | null; ok: boolean };
    queue: { pending: number; failed: number };
}

export default function ServerStatus({ php, media, extensions, scheduler, queue }: Props) {
    const uploadsOk = media.upload_ok && media.post_ok;

    return (
        <AdminSettingsLayout title="Servidor">
            <div className="space-y-8">
                {!uploadsOk && (
                    <Alert variant="destructive">
                        <AlertTriangle />
                        <AlertTitle>El servidor no permite subir videos de {media.max_video_mb} MB</AlertTitle>
                        <AlertDescription>
                            Sube upload_max_filesize a {media.max_video_mb}M y post_max_size a algo mayor (por ejemplo {media.max_video_mb + 10}M) en
                            hPanel → PHP Configuration → PHP Options, o baja MEDIA_MAX_VIDEO_MB en el archivo .env.
                        </AlertDescription>
                    </Alert>
                )}

                <section className="space-y-3">
                    <HeadingSmall title="Subida de archivos" description="Límites configurados en .env comparados con los de PHP." />
                    <Rows>
                        <Row label="Límite por foto (.env)">{media.max_image_mb} MB</Row>
                        <Row label="Límite por video (.env)">{media.max_video_mb} MB</Row>
                        <Row label="upload_max_filesize">
                            {php.upload_max_filesize} <Ok ok={media.upload_ok} />
                        </Row>
                        <Row label="post_max_size">
                            {php.post_max_size} <Ok ok={media.post_ok} />
                        </Row>
                        <Row label="memory_limit">{php.memory_limit}</Row>
                        <Row label="max_execution_time">{php.max_execution_time} s</Row>
                    </Rows>
                </section>

                <section className="space-y-3">
                    <HeadingSmall title="Tareas programadas y cola" description="Requiere un cron cada minuto con: php artisan schedule:run" />
                    <Rows>
                        <Row label="Última ejecución del cron">
                            {scheduler.last_run ? formatDateTime(scheduler.last_run) : 'Nunca'}{' '}
                            <StatusBadge tone={scheduler.ok ? 'success' : 'danger'}>{scheduler.ok ? 'Funcionando' : 'Sin ejecutar'}</StatusBadge>
                        </Row>
                        <Row label="Trabajos en cola">{queue.pending}</Row>
                        <Row label="Trabajos fallidos">
                            {queue.failed} {queue.failed > 0 && <StatusBadge tone="warning">Revisar</StatusBadge>}
                        </Row>
                    </Rows>
                </section>

                <section className="space-y-3">
                    <HeadingSmall title="PHP" />
                    <Rows>
                        <Row label="Versión">{php.version}</Row>
                        <Row label="GD (miniaturas)">
                            <Ok ok={extensions.gd} />
                        </Row>
                        <Row label="GD con WebP">
                            <Ok ok={extensions.gd_webp} />
                        </Row>
                        <Row label="EXIF (orientación de fotos)">
                            <Ok ok={extensions.exif} />
                        </Row>
                        <Row label="Fileinfo (tipo real de archivo)">
                            <Ok ok={extensions.fileinfo} />
                        </Row>
                    </Rows>
                </section>
            </div>
        </AdminSettingsLayout>
    );
}

function Rows({ children }: { children: ReactNode }) {
    return <dl className="divide-y rounded-lg border text-sm">{children}</dl>;
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex flex-col gap-1 px-3 py-2 sm:flex-row sm:items-center sm:justify-between">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="flex items-center gap-2 font-medium">{children}</dd>
        </div>
    );
}

function Ok({ ok }: { ok: boolean }) {
    return <StatusBadge tone={ok ? 'success' : 'danger'}>{ok ? 'OK' : 'Insuficiente'}</StatusBadge>;
}
