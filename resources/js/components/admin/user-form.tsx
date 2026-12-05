import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { type Option, type RoleValue } from '@/types';

export interface UserFormData {
    name: string;
    email: string;
    phone: string;
    role: RoleValue;
    attends_patients: boolean;
    agenda_color: string;
}

interface Props {
    data: UserFormData;
    setData: <K extends keyof UserFormData>(key: K, value: UserFormData[K]) => void;
    errors: Partial<Record<keyof UserFormData, string>>;
    roles: Option[];
    /** El propio admin no puede cambiar su rol desde aquí. */
    roleLocked?: boolean;
}

const roleHelp: Record<RoleValue, string> = {
    admin: 'Acceso total, incluida la gestión de usuarios y la configuración.',
    fisioterapeuta: 'Pacientes, historia clínica, evolución, agenda y pagos. Siempre aparece en la agenda.',
    recepcion: 'Datos personales de pacientes, agenda, servicios y pagos. No ve datos clínicos.',
};

/** Campos comunes de crear/editar usuario. */
export function UserForm({ data, setData, errors, roles, roleLocked = false }: Props) {
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <div className="grid gap-2 sm:col-span-2">
                <Label htmlFor="name">Nombre completo</Label>
                <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} autoComplete="off" required />
                <InputError message={errors.name} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="email">Correo electrónico</Label>
                <Input id="email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} autoComplete="off" required />
                <InputError message={errors.email} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="phone">Teléfono (opcional)</Label>
                <Input id="phone" type="tel" value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                <InputError message={errors.phone} />
            </div>

            <div className="grid gap-2 sm:col-span-2">
                <Label htmlFor="role">Rol</Label>
                <Select value={data.role} onValueChange={(v) => setData('role', v as RoleValue)} disabled={roleLocked}>
                    <SelectTrigger id="role">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {roles.map((role) => (
                            <SelectItem key={role.value} value={role.value}>
                                {role.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <p className="text-muted-foreground text-sm">{roleLocked ? 'No puedes cambiar tu propio rol.' : roleHelp[data.role]}</p>
                <InputError message={errors.role} />
            </div>

            {data.role === 'admin' && (
                <div className="flex items-start gap-3 sm:col-span-2">
                    <Checkbox
                        id="attends_patients"
                        checked={data.attends_patients}
                        onCheckedChange={(checked) => setData('attends_patients', checked === true)}
                    />
                    <div className="grid gap-1">
                        <Label htmlFor="attends_patients">Atiende pacientes</Label>
                        <p className="text-muted-foreground text-sm">Aparece en la agenda como profesional.</p>
                    </div>
                </div>
            )}

            {(data.role === 'fisioterapeuta' || (data.role === 'admin' && data.attends_patients)) && (
                <div className="grid gap-2">
                    <Label htmlFor="agenda_color">Color en la agenda</Label>
                    <div className="flex items-center gap-2">
                        <Input
                            id="agenda_color"
                            type="color"
                            className="h-9 w-16 p-1"
                            value={data.agenda_color || '#0ea5e9'}
                            onChange={(e) => setData('agenda_color', e.target.value)}
                        />
                        <span className="text-muted-foreground text-sm">{data.agenda_color || 'Sin color'}</span>
                    </div>
                    <InputError message={errors.agenda_color} />
                </div>
            )}
        </div>
    );
}
