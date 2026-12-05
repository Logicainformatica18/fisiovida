import { type Option } from '@/types';

export interface AppointmentItem {
    id: number;
    patient: { id: number; name: string | null; code: string | null; phone: string | null };
    professional_id: number;
    professional: string | null;
    service_id: number | null;
    service: string | null;
    color: string | null;
    package_id: number | null;
    package: string | null;
    date: string;
    start: string;
    end: string;
    duration_minutes: number;
    status: 'programada' | 'confirmada' | 'atendida' | 'no_asistio' | 'cancelada';
    status_label: string;
    price_cents: number;
    notes: string | null;
    cancel_reason: string | null;
    can: { update: boolean; changeStatus: boolean; cancel: boolean };
}

export interface PatientSearchResult {
    id: number;
    name: string;
    code: string;
    document: string;
    phone: string | null;
    packages: (Option & { service_id: number })[];
}

export type ServiceOption = Option & { duration: number; price_cents: number };

export const STATUS_TONE = {
    programada: 'info',
    confirmada: 'success',
    atendida: 'neutral',
    no_asistio: 'warning',
    cancelada: 'danger',
} as const;

export function toMinutes(time: string): number {
    const [h, m] = time.split(':').map(Number);
    return h * 60 + m;
}

export function fromMinutes(minutes: number): string {
    return `${String(Math.floor(minutes / 60)).padStart(2, '0')}:${String(minutes % 60).padStart(2, '0')}`;
}
