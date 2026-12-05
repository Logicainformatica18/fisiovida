import { Button } from '@/components/ui/button';
import { Head } from '@inertiajs/react';

const messages: Record<number, { title: string; description: string }> = {
    403: { title: 'Acceso no permitido', description: 'Tu rol no tiene permiso para ver esta página.' },
    404: { title: 'Página no encontrada', description: 'La página que buscas no existe o fue movida.' },
    500: { title: 'Error del servidor', description: 'Ocurrió un problema inesperado. Inténtalo de nuevo en unos minutos.' },
    503: { title: 'En mantenimiento', description: 'Estamos realizando tareas de mantenimiento. Vuelve en unos minutos.' },
};

/**
 * Página de error. No usa el layout de la app porque puede mostrarse sin sesión
 * ni datos compartidos (por ejemplo, un 404 fuera de las rutas).
 */
export default function ErrorPage({ status }: { status: number }) {
    const { title, description } = messages[status] ?? messages[500];

    return (
        <div className="bg-background flex min-h-svh flex-col items-center justify-center gap-4 p-6 text-center">
            <Head title={title} />
            <p className="text-muted-foreground text-5xl font-semibold tabular-nums">{status}</p>
            <h1 className="text-xl font-semibold">{title}</h1>
            <p className="text-muted-foreground max-w-sm">{description}</p>
            <Button asChild>
                <a href="/dashboard">Volver al inicio</a>
            </Button>
        </div>
    );
}
