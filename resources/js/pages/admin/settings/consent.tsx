import { ConsentText } from '@/components/consent-text';
import HeadingSmall from '@/components/heading-small';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AdminSettingsLayout from '@/layouts/admin-settings-layout';
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/react';
import { FilePlus2 } from 'lucide-react';

interface Version {
    id: number;
    version: string;
    title: string;
    is_current: boolean;
    published_at: string;
    consents_count: number;
}

interface Props {
    current: (Omit<Version, 'is_current'> & { rendered: string }) | null;
    history: Version[];
}

export default function ConsentTemplatePage({ current, history }: Props) {
    return (
        <AdminSettingsLayout title="Consentimiento">
            <div className="space-y-8">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <HeadingSmall
                        title="Plantilla de consentimiento"
                        description="Una versión con firmas no se modifica: los cambios se publican como una versión nueva."
                    />
                    <Button asChild>
                        <Link href={route('admin.settings.consent.create')}>
                            <FilePlus2 /> Nueva versión
                        </Link>
                    </Button>
                </div>

                {current ? (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <StatusBadge tone="success">Vigente</StatusBadge> Versión {current.version}
                            </CardTitle>
                            <CardDescription>
                                {current.title} · publicada el {formatDate(current.published_at)} · {current.consents_count} firmas
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ConsentText body={current.rendered} />
                            <p className="text-muted-foreground mt-4 text-xs">
                                Vista con los datos actuales de la clínica. Los campos vacíos aparecen como "__________"; el N.° ANPD vacío aparece
                                como "[en trámite]".
                            </p>
                        </CardContent>
                    </Card>
                ) : (
                    <p className="text-muted-foreground text-sm">No hay una versión vigente.</p>
                )}

                <section className="space-y-3">
                    <HeadingSmall title="Historial de versiones" />
                    <ul className="divide-y rounded-lg border text-sm">
                        {history.map((v) => (
                            <li key={v.id} className="flex flex-wrap items-center gap-2 px-3 py-2">
                                <span className="w-14 font-medium">v{v.version}</span>
                                <span className="flex-1">{v.title}</span>
                                <span className="text-muted-foreground">{formatDate(v.published_at)}</span>
                                <span className="text-muted-foreground">{v.consents_count} firmas</span>
                                {v.is_current && <StatusBadge tone="success">Vigente</StatusBadge>}
                            </li>
                        ))}
                    </ul>
                </section>
            </div>
        </AdminSettingsLayout>
    );
}
