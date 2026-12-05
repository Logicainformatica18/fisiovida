import { type RoleValue } from '@/types';

export interface AdminUser {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role: RoleValue;
    role_label: string;
    attends_patients: boolean;
    agenda_color: string | null;
    is_active: boolean;
    must_change_password: boolean;
}
