import { cn } from '@/lib/utils';
import { Fragment, type ReactNode } from 'react';

/**
 * Muestra el texto del consentimiento: párrafos separados por línea en blanco,
 * saltos de línea simples y **negrita**. No interpreta HTML (sin dangerouslySetInnerHTML).
 */
export function ConsentText({ body, className }: { body: string; className?: string }) {
    const paragraphs = body.trim().split(/\n\s*\n/);

    return (
        <div className={cn('space-y-3 text-sm leading-relaxed', className)}>
            {paragraphs.map((paragraph, i) => (
                <p key={i}>
                    {paragraph.split('\n').map((line, j, lines) => (
                        <Fragment key={j}>
                            {renderBold(line)}
                            {j < lines.length - 1 && <br />}
                        </Fragment>
                    ))}
                </p>
            ))}
        </div>
    );
}

function renderBold(line: string): ReactNode[] {
    return line
        .split(/(\*\*[^*]+\*\*)/g)
        .map((part, i) =>
            part.startsWith('**') && part.endsWith('**') ? <strong key={i}>{part.slice(2, -2)}</strong> : <Fragment key={i}>{part}</Fragment>,
        );
}
