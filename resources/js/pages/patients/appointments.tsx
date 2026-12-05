import { STATUS_TONE, type AppointmentItem } from '@/components/agenda/types';
import { type PatientHeader } from '@/components/patients/types';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import PatientLayout from '@/layouts/patient-layout';
import { formatCents, formatDate, formatWeekday, todayIso } from '@/lib/format';
import { Link } from '@inertiajs/react';
import { CalendarDays } from 'lucide-react';

export default function PatientAppointments({ patient, appointments }: { patient: PatientHeader; appointments: AppointmentItem[] }) {
    const today = todayIso();
    const upcoming = appointments.filter((a) => a.date >= today && a.status !== 'cancelada').reverse();
    const past = appointments.filter((a) => !(a.date >= today && a.status !== 'cancelada'));

    return (
        <PatientLayout
            patient={patient}
            title="Citas"
            actions={
                <Button asChild>
                    <Link href={route('agenda.index')}>
                        <CalendarDays /> Ir a la agenda
                    </Link>
                </Button>
            }
        >
            <div className="space-y-4">
                <AppointmentTable title="Próximas citas" items={upcoming} empty="No tiene citas próximas." />
                <AppointmentTable title="Historial" items={past} empty="Sin citas anteriores." />
            </div>
        </PatientLayout>
    );
}

function AppointmentTable({ title, items, empty }: { title: string; items: AppointmentItem[]; empty: string }) {
    return (
        <Card>
            <CardContent className="space-y-2 pt-6">
                <h2 className="text-base font-semibold">{title}</h2>
                {items.length === 0 ? (
                    <p className="text-muted-foreground text-sm">{empty}</p>
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Hora</TableHead>
                                <TableHead>Profesional</TableHead>
                                <TableHead>Servicio</TableHead>
                                <TableHead className="text-right">Precio</TableHead>
                                <TableHead>Estado</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {items.map((a) => (
                                <TableRow key={a.id}>
                                    <TableCell>
                                        <Link href={route('agenda.index', { fecha: a.date })} className="hover:underline">
                                            {formatWeekday(a.date).slice(0, 3)} {formatDate(a.date)}
                                        </Link>
                                    </TableCell>
                                    <TableCell className="tabular-nums">
                                        {a.start}–{a.end}
                                    </TableCell>
                                    <TableCell>{a.professional}</TableCell>
                                    <TableCell>{a.package ? `${a.service} (paquete)` : a.service}</TableCell>
                                    <TableCell className="text-right tabular-nums">{a.package ? '—' : formatCents(a.price_cents)}</TableCell>
                                    <TableCell>
                                        <StatusBadge tone={STATUS_TONE[a.status]}>{a.status_label}</StatusBadge>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </CardContent>
        </Card>
    );
}
