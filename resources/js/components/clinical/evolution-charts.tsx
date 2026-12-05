import { formatDate } from '@/lib/format';
import { CartesianGrid, Line, LineChart, ReferenceLine, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';

export type SideKey = 'izquierdo' | 'derecho' | 'valor';

export interface SeriesPoint {
    date: string;
    izquierdo?: number;
    derecho?: number;
    valor?: number;
}

export interface MeasurementSeries {
    key: string;
    label: string;
    normal?: [number, number] | null;
    sides: SideKey[];
    points: SeriesPoint[];
}

export interface PainPoint {
    date: string;
    value: number;
    source: string;
}

/** Colores fijos por lado (paleta categórica validada: slot 1 azul, slot 2 naranja). */
const SIDE_STYLE: Record<SideKey, { label: string; color: string }> = {
    izquierdo: { label: 'Izquierdo', color: 'var(--series-1)' },
    derecho: { label: 'Derecho', color: 'var(--series-2)' },
    valor: { label: 'Valor', color: 'var(--series-1)' },
};

const WRAPPER =
    '[--series-1:#257de0] [--series-2:#f47230] [--grid:#e5e5e5] [--axis:#737373] dark:[--series-1:#338ced] dark:[--series-2:#e76624] dark:[--grid:#333] dark:[--axis:#9c9c9c]';

const axisProps = { stroke: 'var(--axis)', fontSize: 12, tickLine: false, axisLine: false } as const;

function ChartTooltip({
    active,
    payload,
    label,
    unit,
    extra,
}: {
    active?: boolean;
    payload?: { name: string; value: number; color: string; payload: Record<string, unknown> }[];
    label?: string;
    unit: string;
    extra?: (p: Record<string, unknown>) => string | null;
}) {
    if (!active || !payload?.length) return null;
    const note = extra?.(payload[0].payload);
    return (
        <div className="bg-popover text-popover-foreground rounded-md border px-3 py-2 text-xs shadow-md">
            <p className="mb-1 font-medium">{formatDate(label)}</p>
            {payload.map((p) => (
                <p key={p.name} className="flex items-center gap-2">
                    <span className="inline-block size-2.5 rounded-full" style={{ background: p.color }} />
                    <span>{p.name}:</span>
                    <span className="font-semibold tabular-nums">
                        {p.value}
                        {unit}
                    </span>
                </p>
            ))}
            {note && <p className="text-muted-foreground mt-1">{note}</p>}
        </div>
    );
}

function Legend({ sides }: { sides: SideKey[] }) {
    if (sides.length < 2) return null;
    return (
        <div className="text-muted-foreground flex gap-4 text-xs">
            {sides.map((s) => (
                <span key={s} className="flex items-center gap-1.5">
                    <span className="inline-block h-0.5 w-4 rounded" style={{ background: SIDE_STYLE[s].color }} />
                    {SIDE_STYLE[s].label}
                </span>
            ))}
        </div>
    );
}

export function PainChart({ points }: { points: PainPoint[] }) {
    if (points.length === 0) return <p className="text-muted-foreground text-sm">Aún no hay registros de dolor (EVA) en este episodio.</p>;

    const data = points.map((p, i) => ({ ...p, x: `${p.date}#${i}` }));

    return (
        <div className={WRAPPER}>
            <div className="h-56">
                <ResponsiveContainer width="100%" height="100%">
                    <LineChart data={data} margin={{ top: 8, right: 12, bottom: 0, left: -20 }}>
                        <CartesianGrid stroke="var(--grid)" vertical={false} />
                        <XAxis dataKey="x" tickFormatter={(v: string) => formatDate(v.split('#')[0]).slice(0, 5)} {...axisProps} />
                        <YAxis domain={[0, 10]} ticks={[0, 2, 4, 6, 8, 10]} {...axisProps} />
                        <Tooltip
                            content={(props) => (
                                <ChartTooltip
                                    {...(props as object)}
                                    label={String(props.label ?? '').split('#')[0]}
                                    unit="/10"
                                    extra={(p) => String(p.source)}
                                />
                            )}
                        />
                        <Line
                            type="monotone"
                            dataKey="value"
                            name="EVA"
                            stroke="var(--series-1)"
                            strokeWidth={2}
                            dot={{ r: 4, strokeWidth: 2 }}
                            activeDot={{ r: 6 }}
                            isAnimationActive={false}
                        />
                    </LineChart>
                </ResponsiveContainer>
            </div>
            <DataTable headers={['Fecha', 'Origen', 'EVA']} rows={points.map((p) => [formatDate(p.date), p.source, `${p.value}/10`])} />
        </div>
    );
}

export function MeasurementChart({ series, unit, domain }: { series: MeasurementSeries; unit: string; domain: [number, number | 'auto'] }) {
    const max = series.normal?.[1];

    return (
        <div className={WRAPPER}>
            <Legend sides={series.sides} />
            <div className="h-56">
                <ResponsiveContainer width="100%" height="100%">
                    <LineChart data={series.points} margin={{ top: 8, right: 12, bottom: 0, left: -20 }}>
                        <CartesianGrid stroke="var(--grid)" vertical={false} />
                        <XAxis dataKey="date" tickFormatter={(v: string) => formatDate(v).slice(0, 5)} {...axisProps} />
                        <YAxis domain={domain} allowDecimals={false} {...axisProps} />
                        {max !== undefined && max !== null && (
                            <ReferenceLine
                                y={max}
                                stroke="var(--axis)"
                                strokeDasharray="4 4"
                                label={{ value: `Normal ${max}${unit}`, position: 'insideTopRight', fontSize: 11, fill: 'var(--axis)' }}
                            />
                        )}
                        <Tooltip content={(props) => <ChartTooltip {...(props as object)} label={String(props.label ?? '')} unit={unit} />} />
                        {series.sides.map((side) => (
                            <Line
                                key={side}
                                type="monotone"
                                dataKey={side}
                                name={SIDE_STYLE[side].label}
                                stroke={SIDE_STYLE[side].color}
                                strokeWidth={2}
                                dot={{ r: 4, strokeWidth: 2 }}
                                activeDot={{ r: 6 }}
                                connectNulls
                                isAnimationActive={false}
                            />
                        ))}
                    </LineChart>
                </ResponsiveContainer>
            </div>
            <DataTable
                headers={['Fecha', ...series.sides.map((s) => SIDE_STYLE[s].label)]}
                rows={series.points.map((p) => [formatDate(p.date), ...series.sides.map((s) => (p[s] === undefined ? '—' : `${p[s]}${unit}`))])}
            />
        </div>
    );
}

/** Tabla equivalente al gráfico (accesibilidad). */
function DataTable({ headers, rows }: { headers: string[]; rows: string[][] }) {
    return (
        <details className="mt-2 text-xs">
            <summary className="text-muted-foreground cursor-pointer select-none">Ver datos en tabla</summary>
            <table className="mt-2 w-full">
                <thead>
                    <tr className="text-muted-foreground text-left">
                        {headers.map((h) => (
                            <th key={h} className="py-1 pr-2 font-medium">
                                {h}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((r, i) => (
                        <tr key={i} className="border-t">
                            {r.map((c, j) => (
                                <td key={j} className="py-1 pr-2 tabular-nums">
                                    {c}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </details>
    );
}
