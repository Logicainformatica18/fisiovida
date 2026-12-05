import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { type Option } from '@/types';

const ALL = '__all__';

interface Props {
    value: string;
    onChange: (value: string) => void;
    options: Option[];
    /** Texto de la opción "sin filtro" (valor vacío). */
    allLabel: string;
    className?: string;
    id?: string;
}

/** Select de filtro con una opción "Todos" que equivale a vacío. */
export function FilterSelect({ value, onChange, options, allLabel, className, id }: Props) {
    return (
        <Select value={value === '' ? ALL : value} onValueChange={(v) => onChange(v === ALL ? '' : v)}>
            <SelectTrigger id={id} className={className}>
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value={ALL}>{allLabel}</SelectItem>
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
