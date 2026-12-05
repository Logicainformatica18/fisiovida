import { Button } from '@/components/ui/button';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { ChevronsUpDown, LoaderCircle } from 'lucide-react';
import { useEffect, useState } from 'react';
import { type PatientSearchResult } from './types';

/** Busca pacientes por nombre, documento, teléfono o N.° de historia (mínimo 2 letras). */
export function PatientCombobox({
    value,
    onChange,
    id,
}: {
    value: PatientSearchResult | null;
    onChange: (patient: PatientSearchResult) => void;
    id?: string;
}) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<PatientSearchResult[]>([]);
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        if (query.trim().length < 2) {
            setResults([]);
            return;
        }
        const controller = new AbortController();
        const timer = setTimeout(() => {
            setLoading(true);
            fetch(`${route('agenda.patients')}?q=${encodeURIComponent(query.trim())}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: controller.signal,
            })
                .then((r) => (r.ok ? r.json() : { patients: [] }))
                .then((data: { patients: PatientSearchResult[] }) => setResults(data.patients))
                .catch(() => undefined)
                .finally(() => setLoading(false));
        }, 250);
        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [query]);

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <Button id={id} type="button" variant="outline" role="combobox" aria-expanded={open} className="w-full justify-between font-normal">
                    <span className={value ? '' : 'text-muted-foreground'}>{value ? `${value.name} · ${value.code}` : 'Buscar paciente…'}</span>
                    <ChevronsUpDown className="opacity-50" />
                </Button>
            </PopoverTrigger>
            <PopoverContent className="w-[var(--radix-popover-trigger-width)] min-w-72 p-0" align="start">
                <Command shouldFilter={false}>
                    <CommandInput placeholder="Nombre, DNI, teléfono o HC…" value={query} onValueChange={setQuery} />
                    <CommandList>
                        {loading && (
                            <div className="flex justify-center py-4">
                                <LoaderCircle className="size-4 animate-spin" />
                            </div>
                        )}
                        {!loading && <CommandEmpty>{query.trim().length < 2 ? 'Escribe al menos 2 letras.' : 'Sin resultados.'}</CommandEmpty>}
                        <CommandGroup>
                            {results.map((p) => (
                                <CommandItem
                                    key={p.id}
                                    value={String(p.id)}
                                    onSelect={() => {
                                        onChange(p);
                                        setOpen(false);
                                    }}
                                >
                                    <div className="flex flex-col">
                                        <span>{p.name}</span>
                                        <span className="text-muted-foreground text-xs">
                                            {p.code} · {p.document}
                                            {p.phone && ` · ${p.phone}`}
                                        </span>
                                    </div>
                                </CommandItem>
                            ))}
                        </CommandGroup>
                    </CommandList>
                </Command>
            </PopoverContent>
        </Popover>
    );
}
