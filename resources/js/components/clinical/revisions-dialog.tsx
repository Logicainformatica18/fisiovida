import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { formatDateTime } from '@/lib/format';
import { History, LoaderCircle } from 'lucide-react';
import { useState } from 'react';
import { type Revision } from './types';

/** Botón + diálogo con los valores anteriores de los campos clínicos (se cargan al abrir). */
export function RevisionsButton({ url, title = 'Historial de cambios' }: { url: string; title?: string }) {
    const [open, setOpen] = useState(false);
    const [revisions, setRevisions] = useState<Revision[] | null>(null);
    const [error, setError] = useState(false);

    const load = () => {
        setOpen(true);
        setRevisions(null);
        setError(false);
        fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then((r) => (r.ok ? r.json() : Promise.reject(r)))
            .then((data: { revisions: Revision[] }) => setRevisions(data.revisions))
            .catch(() => setError(true));
    };

    return (
        <>
            <Button variant="ghost" size="sm" onClick={load} title={title}>
                <History /> <span className="hidden sm:inline">Cambios</span>
            </Button>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[85svh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        <DialogDescription>Valores anteriores de los campos que se modificaron (el más reciente primero).</DialogDescription>
                    </DialogHeader>
                    {error && <p className="text-sm text-red-600">No se pudo cargar el historial.</p>}
                    {!error && revisions === null && <LoaderCircle className="mx-auto animate-spin" />}
                    {revisions?.length === 0 && <p className="text-muted-foreground text-sm">Sin cambios registrados.</p>}
                    <ol className="space-y-3">
                        {revisions?.map((r) => (
                            <li key={r.id} className="rounded-md border p-3 text-sm">
                                <div className="flex flex-wrap justify-between gap-2">
                                    <span className="font-medium">{r.field}</span>
                                    <span className="text-muted-foreground text-xs">
                                        {formatDateTime(r.changed_at)} · {r.changed_by ?? '—'}
                                    </span>
                                </div>
                                <p className="text-muted-foreground mt-1 text-xs">Valor anterior:</p>
                                <p className="whitespace-pre-line">{r.old_value || <span className="text-muted-foreground italic">(vacío)</span>}</p>
                            </li>
                        ))}
                    </ol>
                </DialogContent>
            </Dialog>
        </>
    );
}
