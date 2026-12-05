import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

type Filters = Record<string, string>;

/**
 * Filtros de una tabla paginada en el servidor. Los valores viven en la URL
 * (?search=...&role=...) para que se puedan recargar y compartir.
 * Los campos de texto se aplican con un pequeño retraso (debounce).
 */
export function useFilters<T extends Filters>(initial: T, delay = 350) {
    const [filters, setFilters] = useState<T>(initial);
    const timer = useRef<ReturnType<typeof setTimeout>>(undefined);
    const firstRender = useRef(true);

    const apply = (values: T) => {
        const query = Object.fromEntries(Object.entries(values).filter(([, v]) => v !== '' && v !== undefined));
        router.get(window.location.pathname, query, { preserveState: true, preserveScroll: true, replace: true });
    };

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;
            return;
        }
        clearTimeout(timer.current);
        timer.current = setTimeout(() => apply(filters), delay);
        return () => clearTimeout(timer.current);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [filters]);

    const setFilter = (key: keyof T, value: string) => setFilters((current) => ({ ...current, [key]: value }));

    const reset = () => setFilters(Object.fromEntries(Object.keys(filters).map((k) => [k, ''])) as T);

    const hasFilters = Object.values(filters).some((v) => v !== '');

    return { filters, setFilter, reset, hasFilters };
}
