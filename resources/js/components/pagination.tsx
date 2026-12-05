import { Button } from '@/components/ui/button';
import { type Paginated } from '@/types';
import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

/** Paginación de un paginador de Laravel: "Mostrando 1–15 de 40" + anterior/siguiente. */
export function Pagination({ paginator }: { paginator: Paginated<unknown> }) {
    if (paginator.total === 0) return null;

    const prev = paginator.links[0]?.url;
    const next = paginator.links[paginator.links.length - 1]?.url;

    return (
        <div className="text-muted-foreground flex flex-col items-center justify-between gap-3 text-sm sm:flex-row">
            <p>
                Mostrando {paginator.from}–{paginator.to} de {paginator.total}
            </p>
            {paginator.last_page > 1 && (
                <div className="flex items-center gap-2">
                    <PageButton href={prev} label="Anterior" icon="prev" />
                    <span>
                        Página {paginator.current_page} de {paginator.last_page}
                    </span>
                    <PageButton href={next} label="Siguiente" icon="next" />
                </div>
            )}
        </div>
    );
}

function PageButton({ href, label, icon }: { href: string | null | undefined; label: string; icon: 'prev' | 'next' }) {
    const content = (
        <>
            {icon === 'prev' && <ChevronLeft />}
            <span className="sr-only sm:not-sr-only">{label}</span>
            {icon === 'next' && <ChevronRight />}
        </>
    );

    if (!href) {
        return (
            <Button variant="outline" size="sm" disabled>
                {content}
            </Button>
        );
    }

    return (
        <Button variant="outline" size="sm" asChild>
            <Link href={href} preserveScroll preserveState>
                {content}
            </Link>
        </Button>
    );
}
