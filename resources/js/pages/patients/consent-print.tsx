import { ConsentText } from '@/components/consent-text';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import { Head } from '@inertiajs/react';
import { Printer } from 'lucide-react';

interface Props {
    template: { version: string; title: string; body: string };
    patient: { full_name: string; code: string; document: string; is_minor: boolean };
    guardian: { name: string; document: string; relationship: string | null } | null;
    clinicName: string;
}

/** Formato para imprimir y firmar en papel (página sin el menú de la app). */
export default function ConsentPrint({ template, patient, guardian, clinicName }: Props) {
    const today = formatDate(new Date());

    return (
        <div className="min-h-svh bg-white text-black">
            <Head title={`Consentimiento ${patient.code}`} />

            <div className="mx-auto flex max-w-3xl justify-end gap-2 p-4 print:hidden">
                <Button onClick={() => window.print()}>
                    <Printer /> Imprimir
                </Button>
            </div>

            <article className="mx-auto max-w-3xl px-8 pb-12 print:px-0 print:pb-0">
                <header className="mb-6 border-b pb-4 text-center">
                    <p className="text-sm font-semibold tracking-wide uppercase">{clinicName}</p>
                    <h1 className="mt-2 text-lg font-bold uppercase">{template.title}</h1>
                    <p className="mt-1 text-xs text-neutral-600">
                        Versión {template.version} · Historia {patient.code}
                    </p>
                </header>

                <ConsentText body={template.body} className="text-[13px]" />

                <section className="mt-10 grid gap-10 text-sm sm:grid-cols-2 print:grid-cols-2">
                    <Signature
                        title="Paciente"
                        name={patient.full_name}
                        document={patient.document}
                        note={patient.is_minor ? '(Menor de edad: firma su apoderado)' : undefined}
                        date={today}
                    />
                    {(patient.is_minor || guardian) && (
                        <Signature
                            title="Apoderado"
                            name={guardian?.name ?? ''}
                            document={guardian?.document ?? ''}
                            extra={`Parentesco: ${guardian?.relationship ?? '________________'}`}
                            date={today}
                        />
                    )}
                </section>
            </article>
        </div>
    );
}

function Signature({
    title,
    name,
    document,
    note,
    extra,
    date,
}: {
    title: string;
    name: string;
    document: string;
    note?: string;
    extra?: string;
    date: string;
}) {
    return (
        <div className="space-y-1">
            <div className="mb-2 h-16 border-b border-black" />
            <p className="font-semibold">Firma del {title.toLowerCase()}</p>
            <p>Nombre: {name || '________________________'}</p>
            <p>Documento: {document || '________________'}</p>
            {extra && <p>{extra}</p>}
            <p>Fecha: {date}</p>
            {note && <p className="text-xs text-neutral-600">{note}</p>}
        </div>
    );
}
