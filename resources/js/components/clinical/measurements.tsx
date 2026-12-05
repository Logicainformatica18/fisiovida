import { StatusBadge } from '@/components/status-badge';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { cn } from '@/lib/utils';
import { painColor, type RomMeasurement, type StrengthMeasurement } from './types';

export function PainBadge({ score }: { score: number | null }) {
    if (score === null) return <span className="text-muted-foreground">—</span>;
    return (
        <span className={cn('inline-flex h-6 min-w-8 items-center justify-center rounded px-1.5 text-xs font-semibold', painColor(score))}>
            {score}/10
        </span>
    );
}

export function RomTable({ rows }: { rows: RomMeasurement[] }) {
    if (rows.length === 0) return <p className="text-muted-foreground text-sm">Sin mediciones de ROM.</p>;

    return (
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Articulación</TableHead>
                    <TableHead>Movimiento</TableHead>
                    <TableHead>Lado</TableHead>
                    <TableHead>Modo</TableHead>
                    <TableHead className="text-right">Grados</TableHead>
                    <TableHead className="text-right">Normal</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {rows.map((r, i) => (
                    <TableRow key={i}>
                        <TableCell>{r.joint_label}</TableCell>
                        <TableCell>{r.movement_label}</TableCell>
                        <TableCell>{r.side_label}</TableCell>
                        <TableCell>{r.mode_label}</TableCell>
                        <TableCell className="text-right">
                            <span className={cn('font-medium tabular-nums', r.flag && 'text-amber-700 dark:text-amber-400')}>{r.degrees}°</span>
                            {r.flag && (
                                <StatusBadge tone="warning" className="ml-2 print:hidden">
                                    {r.flag}
                                </StatusBadge>
                            )}
                        </TableCell>
                        <TableCell className="text-muted-foreground text-right tabular-nums">
                            {r.normal ? `${r.normal[0]}–${r.normal[1]}°` : '—'}
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}

export function StrengthTable({ rows }: { rows: StrengthMeasurement[] }) {
    if (rows.length === 0) return <p className="text-muted-foreground text-sm">Sin mediciones de fuerza.</p>;

    return (
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Grupo muscular</TableHead>
                    <TableHead>Lado</TableHead>
                    <TableHead className="text-right">Daniels</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {rows.map((r, i) => (
                    <TableRow key={i}>
                        <TableCell>{r.muscle_label}</TableCell>
                        <TableCell>{r.side_label}</TableCell>
                        <TableCell className={cn('text-right font-medium tabular-nums', r.grade < 4 && 'text-amber-700 dark:text-amber-400')}>
                            {r.grade}/5
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}

/** Texto clínico con saltos de línea, o "—". */
export function ClinicalText({ value }: { value: string | null | undefined }) {
    if (!value) return <span className="text-muted-foreground">—</span>;
    return <span className="whitespace-pre-line">{value}</span>;
}
