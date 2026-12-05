import { type PaymentRow } from '@/components/payments/types';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { formatCents, formatDate } from '@/lib/format';
import { Link } from '@inertiajs/react';
import { Ban, FileText } from 'lucide-react';

/** Un pago con sus asignaciones, comprobante y (admin) anulación. */
export function PaymentItem({ payment: p, onVoid, showPatient = false }: { payment: PaymentRow; onVoid: () => void; showPatient?: boolean }) {
    return (
        <div className={`rounded-lg border p-3 text-sm ${p.voided ? 'bg-muted/40' : ''}`}>
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="font-medium">{p.number}</span>
                        <span className="text-muted-foreground">{formatDate(p.paid_on)}</span>
                        <StatusBadge tone="neutral">{p.method_label}</StatusBadge>
                        {p.voided && <StatusBadge tone="danger">Anulado</StatusBadge>}
                    </div>
                    {showPatient && p.patient && (
                        <Link href={route('patients.payments.index', p.patient.id)} className="font-medium underline-offset-4 hover:underline">
                            {p.patient.full_name}
                        </Link>
                    )}
                </div>
                <div className={`text-base font-semibold tabular-nums ${p.voided ? 'text-muted-foreground line-through' : ''}`}>
                    {formatCents(p.amount_cents)}
                </div>
            </div>
            <ul className="text-muted-foreground mt-1 text-xs">
                {p.allocations.map((a, i) => (
                    <li key={i}>
                        {a.description}: {formatCents(a.amount_cents)}
                    </li>
                ))}
            </ul>
            <div className="text-muted-foreground mt-1 text-xs">
                {p.reference && <>Op. {p.reference} · </>}
                Registró {p.registered_by ?? '—'}
                {p.notes && <> · {p.notes}</>}
            </div>
            {p.voided && (
                <p className="mt-1 text-xs text-red-700 dark:text-red-400">
                    Anulado por {p.voided_by ?? '—'}: {p.void_reason}
                </p>
            )}
            <div className="mt-2 flex flex-wrap gap-2">
                <Button variant="outline" size="sm" asChild>
                    <a href={p.receipt_url} target="_blank" rel="noopener">
                        <FileText /> Comprobante
                    </a>
                </Button>
                {p.can.void && (
                    <Button variant="ghost" size="sm" className="text-red-700 dark:text-red-400" onClick={onVoid}>
                        <Ban /> Anular
                    </Button>
                )}
            </div>
        </div>
    );
}
