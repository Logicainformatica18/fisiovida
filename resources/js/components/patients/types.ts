import { type Option } from '@/types';

export interface PatientRow {
    id: number;
    code: string;
    full_name: string;
    sortable_name: string;
    document: string;
    age: number;
    is_minor: boolean;
    phone: string | null;
    has_consent: boolean;
    deleted_at: string | null;
}

export interface PatientHeader extends PatientRow {
    first_name: string;
    last_name: string;
    birth_date: string;
    sex_label: string;
    has_guardian: boolean;
    should_resign: boolean;
}

export interface PatientDetail {
    id: number;
    code: string;
    first_name: string;
    last_name: string;
    document_type: string;
    document_type_label: string;
    document_number: string;
    birth_date: string;
    age: number;
    sex: string;
    sex_label: string;
    phone: string | null;
    email: string | null;
    address: string | null;
    district: string | null;
    occupation: string | null;
    emergency_contact_name: string | null;
    emergency_contact_phone: string | null;
    emergency_contact_relationship: string | null;
    referral_source: string | null;
    referral_source_label: string | null;
    referral_detail: string | null;
    notes: string | null;
    guardian_name: string | null;
    guardian_document_type: string | null;
    guardian_document_label: string | null;
    guardian_document_number: string | null;
    guardian_relationship: string | null;
    guardian_relationship_label: string | null;
    guardian_phone: string | null;
    created_at: string | null;
    created_by: string | null;
    updated_at: string | null;
    updated_by: string | null;
}

export interface PatientOptions {
    documentTypes: Option[];
    sexes: Option[];
    referralSources: Option[];
    guardianRelationships: Option[];
}

export interface Consent {
    id: number;
    version: string | null;
    accepted_at: string;
    signed_by: 'paciente' | 'apoderado';
    signed_by_label: string;
    signer_name: string;
    signer_document: string;
    signer_relationship_label: string | null;
    accepts_data_processing: boolean;
    accepts_media: boolean;
    accepts_reminders: boolean;
    is_active: boolean;
    revoked_at: string | null;
    revoked_by: string | null;
    revoked_reason: string | null;
    registered_by: string | null;
    document: { url: string; mime: string; size: number; name: string } | null;
}

/** Edad en años a partir de "YYYY-MM-DD" (null si la fecha no es válida). */
export function ageFromBirthDate(value: string): number | null {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return null;
    const [y, m, d] = value.split('-').map(Number);
    const today = new Date();
    let age = today.getFullYear() - y;
    if (today.getMonth() + 1 < m || (today.getMonth() + 1 === m && today.getDate() < d)) age--;
    return age >= 0 && age < 130 ? age : null;
}
