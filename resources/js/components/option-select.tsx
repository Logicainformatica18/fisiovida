import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { type Option } from '@/types';

const NONE = '__none__';

interface Props {
    id: string;
    value: string;
    onChange: (value: string) => void;
    options: Option[];
    placeholder?: string;
    /** Permite dejarlo vacío con una opción "—". */
    clearable?: boolean;
}

/** Select de formulario a partir de una lista de opciones {value, label}. */
export function OptionSelect({ id, value, onChange, options, placeholder = 'Selecciona…', clearable = false }: Props) {
    return (
        <Select value={value === '' ? (clearable ? NONE : undefined) : value} onValueChange={(v) => onChange(v === NONE ? '' : v)}>
            <SelectTrigger id={id}>
                <SelectValue placeholder={placeholder} />
            </SelectTrigger>
            <SelectContent>
                {clearable && <SelectItem value={NONE}>—</SelectItem>}
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
