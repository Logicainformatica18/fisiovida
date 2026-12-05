import { formatCents, formatDate } from '@/lib/format';
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';

export interface DailyIncome {
    date: string;
    total_cents: number;
}

const WRAPPER = '[--series-1:#257de0] [--grid:#e5e5e5] [--axis:#737373] dark:[--series-1:#338ced] dark:[--grid:#333] dark:[--axis:#9c9c9c]';
const axisProps = { stroke: 'var(--axis)', fontSize: 12, tickLine: false, axisLine: false } as const;

function IncomeTooltip({ active, payload }: { active?: boolean; payload?: { payload: DailyIncome }[] }) {
    if (!active || !payload?.length) return null;
    const p = payload[0].payload;
    return (
        <div className="bg-popover text-popover-foreground rounded-md border px-3 py-2 text-xs shadow-md">
            <p className="font-medium">{formatDate(p.date)}</p>
            <p className="tabular-nums">{formatCents(p.total_cents)}</p>
        </div>
    );
}

/** Ingresos por día del mes en curso (una serie, sin doble eje). */
export function IncomeChart({ data }: { data: DailyIncome[] }) {
    const rows = data.map((d) => ({ ...d, soles: d.total_cents / 100, day: Number(d.date.slice(8, 10)) }));

    return (
        <div className={WRAPPER}>
            <div className="h-48 w-full" role="img" aria-label="Ingresos por día del mes">
                <ResponsiveContainer width="100%" height="100%">
                    <BarChart data={rows} margin={{ top: 8, right: 8, bottom: 0, left: 0 }} barCategoryGap={2}>
                        <CartesianGrid vertical={false} stroke="var(--grid)" />
                        <XAxis dataKey="day" {...axisProps} interval="preserveStartEnd" minTickGap={8} />
                        <YAxis {...axisProps} width={48} tickFormatter={(v: number) => `S/ ${v}`} allowDecimals={false} />
                        <Tooltip content={<IncomeTooltip />} cursor={{ fill: 'var(--grid)', opacity: 0.5 }} />
                        <Bar dataKey="soles" name="Ingresos" fill="var(--series-1)" radius={[4, 4, 0, 0]} maxBarSize={18} />
                    </BarChart>
                </ResponsiveContainer>
            </div>
            <details className="mt-2 text-xs">
                <summary className="text-muted-foreground cursor-pointer select-none">Ver tabla de datos</summary>
                <table className="mt-2 w-full max-w-xs">
                    <tbody>
                        {data
                            .filter((d) => d.total_cents > 0)
                            .map((d) => (
                                <tr key={d.date} className="border-b last:border-0">
                                    <td className="py-1">{formatDate(d.date)}</td>
                                    <td className="py-1 text-right tabular-nums">{formatCents(d.total_cents)}</td>
                                </tr>
                            ))}
                    </tbody>
                </table>
            </details>
        </div>
    );
}
