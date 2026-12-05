import { ConsentText } from '@/components/consent-text';
import { FormField } from '@/components/form-field';
import HeadingSmall from '@/components/heading-small';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/Textarea';
import AdminSettingsLayout from '@/layouts/admin-settings-layout';
import { Link, useForm } from '@inertiajs/react';
import { Info, LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

interface Props {
    base: { title: string; body: string; version: string | null };
    suggestedVersion: string;
    placeholders: { key: string; label: string }[];
}

export default function ConsentTemplateCreate({ base, suggestedVersion, placeholders }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        version: suggestedVersion,
        title: base.title,
        body: base.body,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('admin.settings.consent.store'));
    };

    return (
        <AdminSettingsLayout title="Nueva versión del consentimiento">
            <form onSubmit={submit} className="space-y-6">
                <HeadingSmall
                    title="Nueva versión del consentimiento"
                    description={base.version ? `Basada en la versión ${base.version}. Al publicarla pasa a ser la vigente.` : undefined}
                />

                <Alert>
                    <Info />
                    <AlertDescription>
                        <span>
                            Usa una línea en blanco entre párrafos y **texto** para negrita. Marcadores disponibles:{' '}
                            {placeholders.map((p, i) => (
                                <span key={p.key}>
                                    <code className="text-xs">{`{{${p.key}}}`}</code> ({p.label}){i < placeholders.length - 1 ? ', ' : '.'}
                                </span>
                            ))}{' '}
                            Los consentimientos firmados con versiones anteriores siguen siendo válidos.
                        </span>
                    </AlertDescription>
                </Alert>

                <div className="grid gap-4 sm:grid-cols-[8rem_1fr]">
                    <FormField id="version" label="Versión" error={errors.version} required>
                        <Input id="version" value={data.version} onChange={(e) => setData('version', e.target.value)} />
                    </FormField>
                    <FormField id="title" label="Título" error={errors.title} required>
                        <Input id="title" value={data.title} onChange={(e) => setData('title', e.target.value)} />
                    </FormField>
                </div>

                <FormField id="body" label="Texto" error={errors.body} required>
                    <Textarea
                        id="body"
                        rows={22}
                        className="border-input w-full bg-transparent font-mono text-xs"
                        value={data.body}
                        onChange={(e) => setData('body', e.target.value)}
                    />
                </FormField>

                <section className="space-y-2">
                    <HeadingSmall title="Vista previa" description="Los marcadores se reemplazan al imprimir." />
                    <div className="rounded-lg border p-4">
                        <ConsentText body={data.body} />
                    </div>
                </section>

                <div className="flex justify-end gap-2">
                    <Button variant="secondary" asChild>
                        <Link href={route('admin.settings.consent')}>Cancelar</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        Publicar versión {data.version}
                    </Button>
                </div>
            </form>
        </AdminSettingsLayout>
    );
}
