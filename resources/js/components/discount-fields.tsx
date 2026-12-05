import { FormField } from '@/components/form-field';
import { OptionSelect } from '@/components/option-select';
import { Input } from '@/components/ui/input';
import { formatCents } from '@/lib/format';
import { type Option } from '@/types';

export type DiscountOption = Option & { type: 'porcentaje' | 'monto'; amount: number };

export interface DiscountFormData {
    discount_id: string;
    manual_discount_type: string;
    manual_discount_value: string;
    discount_reason: string;
}

export const emptyDiscount: DiscountFormData = { discount_id: '', manual_discount_type: '', manual_discount_value: '', discount_reason: '' };

const MANUAL = '__manual__';

/** Monto que se descontaría (en céntimos), igual que en el servidor. */
export function discountAmount(data: DiscountFormData, options: DiscountOption[], baseCents: number): number {
    let amount = 0;
    if (data.discount_id) {
        const d = options.find((o) => o.value === data.discount_id);
        if (d) amount = d.type === 'porcentaje' ? Math.round((baseCents * d.amount) / 100) : d.amount;
    } else if (data.manual_discount_type && data.manual_discount_value) {
        const v = Number(data.manual_discount_value);
        if (!Number.isNaN(v))
            amount = data.manual_discount_type === 'porcentaje' ? Math.round((baseCents * Math.round(v)) / 100) : Math.round(v * 100);
    }
    return Math.max(0, Math.min(amount, baseCents));
}

/** Selector de descuento: predefinidos (todos) o manual con motivo (solo admin). */
export function DiscountFields({
    data,
    setData,
    errors,
    options,
    allowManual,
    baseCents,
}: {
    data: DiscountFormData;
    setData: (key: keyof DiscountFormData, value: string) => void;
    errors: Partial<Record<keyof DiscountFormData, string>>;
    options: DiscountOption[];
    allowManual: boolean;
    baseCents: number | null;
}) {
    const manual = data.manual_discount_type !== '';
    const selectValue = manual ? MANUAL : data.discount_id;
    const choices: Option[] = [...options, ...(allowManual ? [{ value: MANUAL, label: 'Descuento manual…' }] : [])];

    if (choices.length === 0) return null;

    const onSelect = (v: string) => {
        if (v === MANUAL) {
            setData('discount_id', '');
            setData('manual_discount_type', 'porcentaje');
        } else {
            setData('discount_id', v);
            setData('manual_discount_type', '');
            setData('manual_discount_value', '');
            setData('discount_reason', '');
        }
    };

    const amount = baseCents === null ? 0 : discountAmount(data, options, baseCents);

    return (
        <div className="space-y-3 rounded-md border p-3">
            <FormField id="discount_id" label="Descuento" error={errors.discount_id}>
                <OptionSelect id="discount_id" value={selectValue} onChange={onSelect} options={choices} clearable placeholder="Sin descuento" />
            </FormField>
            {manual && (
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField id="manual_discount_type" label="Tipo" error={errors.manual_discount_type} required>
                        <OptionSelect
                            id="manual_discount_type"
                            value={data.manual_discount_type}
                            onChange={(v) => setData('manual_discount_type', v)}
                            options={[
                                { value: 'porcentaje', label: 'Porcentaje (%)' },
                                { value: 'monto', label: 'Monto fijo (S/)' },
                            ]}
                        />
                    </FormField>
                    <FormField
                        id="manual_discount_value"
                        label={data.manual_discount_type === 'porcentaje' ? 'Porcentaje' : 'Monto (S/)'}
                        error={errors.manual_discount_value}
                        required
                    >
                        <Input
                            id="manual_discount_value"
                            inputMode="decimal"
                            value={data.manual_discount_value}
                            onChange={(e) => setData('manual_discount_value', e.target.value)}
                        />
                    </FormField>
                    <FormField id="discount_reason" label="Motivo" error={errors.discount_reason} required className="sm:col-span-2">
                        <Input
                            id="discount_reason"
                            value={data.discount_reason}
                            onChange={(e) => setData('discount_reason', e.target.value)}
                            maxLength={500}
                        />
                    </FormField>
                </div>
            )}
            {baseCents !== null && amount > 0 && (
                <p className="text-sm">
                    Descuento: <span className="font-medium">− {formatCents(amount)}</span> · Total:{' '}
                    <span className="font-semibold">{formatCents(baseCents - amount)}</span>
                </p>
            )}
        </div>
    );
}
