import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/Textarea';
import AdminSettingsLayout from '@/layouts/admin-settings-layout';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

interface Settings {
    clinic_name: string;
    ruc: string | null;
    address: string | null;
    phone: string | null;
    email: string | null;
    receipt_footer: string | null;
    anpd_registration: string | null;
    default_appointment_minutes: number;
    active_patient_days: number;
}

export default function ClinicSettings({ settings }: { settings: Settings }) {
    const { data, setData, put, processing, errors } = useForm({
        clinic_name: settings.clinic_name ?? '',
        ruc: settings.ruc ?? '',
        address: settings.address ?? '',
        phone: settings.phone ?? '',
        email: settings.email ?? '',
        receipt_footer: settings.receipt_footer ?? '',
        anpd_registration: settings.anpd_registration ?? '',
        default_appointment_minutes: String(settings.default_appointment_minutes),
        active_patient_days: String(settings.active_patient_days),
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put(route('admin.settings.clinic.update'), { preserveScroll: true });
    };

    return (
        <AdminSettingsLayout title="Datos de la clínica">
            <form onSubmit={submit} className="space-y-8">
                <section className="space-y-4">
                    <HeadingSmall title="Datos para el recibo" description="Aparecen en el encabezado y pie del recibo interno." />

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field id="clinic_name" label="Nombre de la clínica" error={errors.clinic_name} className="sm:col-span-2">
                            <Input id="clinic_name" value={data.clinic_name} onChange={(e) => setData('clinic_name', e.target.value)} required />
                        </Field>
                        <Field id="ruc" label="RUC (opcional)" error={errors.ruc}>
                            <Input id="ruc" inputMode="numeric" maxLength={11} value={data.ruc} onChange={(e) => setData('ruc', e.target.value)} />
                        </Field>
                        <Field id="phone" label="Teléfono" error={errors.phone}>
                            <Input id="phone" type="tel" value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                        </Field>
                        <Field id="address" label="Dirección" error={errors.address} className="sm:col-span-2">
                            <Input id="address" value={data.address} onChange={(e) => setData('address', e.target.value)} />
                        </Field>
                        <Field id="email" label="Correo" error={errors.email} className="sm:col-span-2">
                            <Input id="email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} />
                        </Field>
                        <Field id="receipt_footer" label="Pie del recibo" error={errors.receipt_footer} className="sm:col-span-2">
                            <Textarea
                                id="receipt_footer"
                                rows={3}
                                className="w-full bg-transparent"
                                value={data.receipt_footer}
                                onChange={(e) => setData('receipt_footer', e.target.value)}
                                placeholder="Ej.: Gracias por su preferencia."
                            />
                        </Field>
                    </div>
                </section>

                <section className="space-y-4">
                    <HeadingSmall
                        title="Protección de datos personales"
                        description="Aparece en el texto del consentimiento. Si está vacío, el documento impreso muestra [en trámite]."
                    />
                    <Field id="anpd_registration" label="N.° de inscripción del banco de datos ante la ANPD" error={errors.anpd_registration}>
                        <Input
                            id="anpd_registration"
                            value={data.anpd_registration}
                            onChange={(e) => setData('anpd_registration', e.target.value)}
                            placeholder="[en trámite]"
                        />
                    </Field>
                </section>

                <section className="space-y-4">
                    <HeadingSmall title="Parámetros" />
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            id="default_appointment_minutes"
                            label="Duración de cita por defecto (minutos)"
                            error={errors.default_appointment_minutes}
                        >
                            <Input
                                id="default_appointment_minutes"
                                type="number"
                                min={15}
                                max={240}
                                step={5}
                                value={data.default_appointment_minutes}
                                onChange={(e) => setData('default_appointment_minutes', e.target.value)}
                            />
                        </Field>
                        <Field id="active_patient_days" label="Paciente activo: con citas en los últimos (días)" error={errors.active_patient_days}>
                            <Input
                                id="active_patient_days"
                                type="number"
                                min={7}
                                max={365}
                                value={data.active_patient_days}
                                onChange={(e) => setData('active_patient_days', e.target.value)}
                            />
                        </Field>
                    </div>
                </section>

                <div className="flex justify-end">
                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="animate-spin" />}
                        Guardar
                    </Button>
                </div>
            </form>
        </AdminSettingsLayout>
    );
}

function Field({
    id,
    label,
    error,
    className,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    className?: string;
    children: React.ReactNode;
}) {
    return (
        <div className={`grid gap-2 ${className ?? ''}`}>
            <Label htmlFor={id}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}
