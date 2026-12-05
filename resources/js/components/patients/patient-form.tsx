import { FormField } from '@/components/form-field';
import { OptionSelect } from '@/components/option-select';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/Textarea';
import { LIMA_DISTRICTS } from '@/lib/lima-districts';
import { Baby, Lock } from 'lucide-react';
import { ageFromBirthDate, type PatientDetail, type PatientOptions } from './types';

export interface PatientFormData {
    first_name: string;
    last_name: string;
    document_type: string;
    document_number: string;
    birth_date: string;
    sex: string;
    phone: string;
    email: string;
    address: string;
    district: string;
    occupation: string;
    emergency_contact_name: string;
    emergency_contact_phone: string;
    emergency_contact_relationship: string;
    referral_source: string;
    referral_detail: string;
    notes: string;
    guardian_name: string;
    guardian_document_type: string;
    guardian_document_number: string;
    guardian_relationship: string;
    guardian_phone: string;
}

export function emptyPatientForm(): PatientFormData {
    return {
        first_name: '',
        last_name: '',
        document_type: 'dni',
        document_number: '',
        birth_date: '',
        sex: '',
        phone: '',
        email: '',
        address: '',
        district: '',
        occupation: '',
        emergency_contact_name: '',
        emergency_contact_phone: '',
        emergency_contact_relationship: '',
        referral_source: '',
        referral_detail: '',
        notes: '',
        guardian_name: '',
        guardian_document_type: 'dni',
        guardian_document_number: '',
        guardian_relationship: '',
        guardian_phone: '',
    };
}

export function patientFormFrom(p: PatientDetail): PatientFormData {
    const s = (v: string | null) => v ?? '';
    return {
        first_name: p.first_name,
        last_name: p.last_name,
        document_type: p.document_type,
        document_number: p.document_number,
        birth_date: p.birth_date,
        sex: p.sex,
        phone: s(p.phone),
        email: s(p.email),
        address: s(p.address),
        district: s(p.district),
        occupation: s(p.occupation),
        emergency_contact_name: s(p.emergency_contact_name),
        emergency_contact_phone: s(p.emergency_contact_phone),
        emergency_contact_relationship: s(p.emergency_contact_relationship),
        referral_source: s(p.referral_source),
        referral_detail: s(p.referral_detail),
        notes: s(p.notes),
        guardian_name: s(p.guardian_name),
        guardian_document_type: p.guardian_document_type ?? 'dni',
        guardian_document_number: s(p.guardian_document_number),
        guardian_relationship: s(p.guardian_relationship),
        guardian_phone: s(p.guardian_phone),
    };
}

interface Props {
    data: PatientFormData;
    setData: <K extends keyof PatientFormData>(key: K, value: PatientFormData[K]) => void;
    errors: Partial<Record<keyof PatientFormData, string>>;
    options: PatientOptions;
}

const documentPlaceholder: Record<string, string> = { dni: '8 dígitos', ce: '9 a 12 caracteres', pasaporte: '6 a 12 caracteres' };

/** Formulario de datos personales del paciente (alta y edición). */
export function PatientForm({ data, setData, errors, options }: Props) {
    const age = ageFromBirthDate(data.birth_date);
    const isMinor = age !== null && age < 18;
    const showGuardian = isMinor || data.guardian_name !== '';

    return (
        <div className="flex flex-col gap-4">
            <Card>
                <CardHeader>
                    <CardTitle>Identificación</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-4 sm:grid-cols-2">
                    <FormField id="first_name" label="Nombres" error={errors.first_name} required>
                        <Input id="first_name" value={data.first_name} onChange={(e) => setData('first_name', e.target.value)} autoComplete="off" />
                    </FormField>
                    <FormField id="last_name" label="Apellidos" error={errors.last_name} required>
                        <Input id="last_name" value={data.last_name} onChange={(e) => setData('last_name', e.target.value)} autoComplete="off" />
                    </FormField>
                    <FormField id="document_type" label="Tipo de documento" error={errors.document_type} required>
                        <OptionSelect
                            id="document_type"
                            value={data.document_type}
                            onChange={(v) => setData('document_type', v)}
                            options={options.documentTypes}
                        />
                    </FormField>
                    <FormField id="document_number" label="Número de documento" error={errors.document_number} required>
                        <Input
                            id="document_number"
                            value={data.document_number}
                            onChange={(e) => setData('document_number', e.target.value.toUpperCase())}
                            inputMode={data.document_type === 'dni' ? 'numeric' : 'text'}
                            placeholder={documentPlaceholder[data.document_type]}
                            autoComplete="off"
                        />
                    </FormField>
                    <FormField
                        id="birth_date"
                        label="Fecha de nacimiento"
                        error={errors.birth_date}
                        hint={age !== null ? `${age} ${age === 1 ? 'año' : 'años'}${isMinor ? ' · menor de edad' : ''}` : undefined}
                        required
                    >
                        <Input id="birth_date" type="date" value={data.birth_date} onChange={(e) => setData('birth_date', e.target.value)} />
                    </FormField>
                    <FormField id="sex" label="Sexo" error={errors.sex} required>
                        <OptionSelect id="sex" value={data.sex} onChange={(v) => setData('sex', v)} options={options.sexes} />
                    </FormField>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Contacto</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-4 sm:grid-cols-2">
                    <FormField
                        id="phone"
                        label="Teléfono"
                        error={errors.phone}
                        required={!isMinor}
                        hint={isMinor ? 'Opcional: para menores basta el teléfono del apoderado.' : undefined}
                    >
                        <Input
                            id="phone"
                            type="tel"
                            value={data.phone}
                            onChange={(e) => setData('phone', e.target.value)}
                            placeholder="987 654 321"
                        />
                    </FormField>
                    <FormField id="email" label="Correo" error={errors.email}>
                        <Input id="email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} />
                    </FormField>
                    <FormField id="address" label="Dirección" error={errors.address} className="sm:col-span-2">
                        <Input id="address" value={data.address} onChange={(e) => setData('address', e.target.value)} />
                    </FormField>
                    <FormField id="district" label="Distrito" error={errors.district}>
                        <Input
                            id="district"
                            list="lima-districts"
                            value={data.district}
                            onChange={(e) => setData('district', e.target.value)}
                            autoComplete="off"
                        />
                        <datalist id="lima-districts">
                            {LIMA_DISTRICTS.map((d) => (
                                <option key={d} value={d} />
                            ))}
                        </datalist>
                    </FormField>
                    <FormField id="occupation" label="Ocupación" error={errors.occupation}>
                        <Input id="occupation" value={data.occupation} onChange={(e) => setData('occupation', e.target.value)} />
                    </FormField>
                </CardContent>
            </Card>

            {showGuardian && (
                <Card className={isMinor ? 'border-amber-300 dark:border-amber-700' : undefined}>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Baby className="size-5" /> Apoderado
                        </CardTitle>
                        <CardDescription>
                            {isMinor
                                ? 'El paciente es menor de edad: los datos del apoderado son obligatorios. El apoderado firma el consentimiento.'
                                : 'Datos del apoderado registrados cuando el paciente era menor de edad.'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            id="guardian_name"
                            label="Nombre completo"
                            error={errors.guardian_name}
                            required={isMinor}
                            className="sm:col-span-2"
                        >
                            <Input id="guardian_name" value={data.guardian_name} onChange={(e) => setData('guardian_name', e.target.value)} />
                        </FormField>
                        <FormField id="guardian_document_type" label="Tipo de documento" error={errors.guardian_document_type} required={isMinor}>
                            <OptionSelect
                                id="guardian_document_type"
                                value={data.guardian_document_type}
                                onChange={(v) => setData('guardian_document_type', v)}
                                options={options.documentTypes}
                            />
                        </FormField>
                        <FormField
                            id="guardian_document_number"
                            label="Número de documento"
                            error={errors.guardian_document_number}
                            required={isMinor}
                        >
                            <Input
                                id="guardian_document_number"
                                value={data.guardian_document_number}
                                onChange={(e) => setData('guardian_document_number', e.target.value.toUpperCase())}
                                placeholder={documentPlaceholder[data.guardian_document_type]}
                            />
                        </FormField>
                        <FormField id="guardian_relationship" label="Parentesco" error={errors.guardian_relationship} required={isMinor}>
                            <OptionSelect
                                id="guardian_relationship"
                                value={data.guardian_relationship}
                                onChange={(v) => setData('guardian_relationship', v)}
                                options={options.guardianRelationships}
                            />
                        </FormField>
                        <FormField id="guardian_phone" label="Teléfono" error={errors.guardian_phone} required={isMinor}>
                            <Input
                                id="guardian_phone"
                                type="tel"
                                value={data.guardian_phone}
                                onChange={(e) => setData('guardian_phone', e.target.value)}
                            />
                        </FormField>
                    </CardContent>
                </Card>
            )}

            <Card>
                <CardHeader>
                    <CardTitle>Contacto de emergencia</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-4 sm:grid-cols-3">
                    <FormField id="emergency_contact_name" label="Nombre" error={errors.emergency_contact_name}>
                        <Input
                            id="emergency_contact_name"
                            value={data.emergency_contact_name}
                            onChange={(e) => setData('emergency_contact_name', e.target.value)}
                        />
                    </FormField>
                    <FormField id="emergency_contact_phone" label="Teléfono" error={errors.emergency_contact_phone}>
                        <Input
                            id="emergency_contact_phone"
                            type="tel"
                            value={data.emergency_contact_phone}
                            onChange={(e) => setData('emergency_contact_phone', e.target.value)}
                        />
                    </FormField>
                    <FormField id="emergency_contact_relationship" label="Parentesco" error={errors.emergency_contact_relationship}>
                        <Input
                            id="emergency_contact_relationship"
                            value={data.emergency_contact_relationship}
                            onChange={(e) => setData('emergency_contact_relationship', e.target.value)}
                            placeholder="Ej.: esposa, hijo"
                        />
                    </FormField>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Otros datos</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-4 sm:grid-cols-2">
                    <FormField id="referral_source" label="¿Cómo nos conoció?" error={errors.referral_source}>
                        <OptionSelect
                            id="referral_source"
                            value={data.referral_source}
                            onChange={(v) => setData('referral_source', v)}
                            options={options.referralSources}
                            clearable
                        />
                    </FormField>
                    <FormField id="referral_detail" label="Detalle" error={errors.referral_detail}>
                        <Input
                            id="referral_detail"
                            value={data.referral_detail}
                            onChange={(e) => setData('referral_detail', e.target.value)}
                            placeholder="Ej.: nombre de quien lo recomendó"
                        />
                    </FormField>
                    <FormField id="notes" label="Observaciones" error={errors.notes} className="sm:col-span-2">
                        <Textarea
                            id="notes"
                            rows={3}
                            className="border-input w-full bg-transparent"
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                        />
                    </FormField>
                    <Alert className="sm:col-span-2">
                        <Lock />
                        <AlertDescription>Las observaciones se guardan cifradas.</AlertDescription>
                    </Alert>
                </CardContent>
            </Card>
        </div>
    );
}
