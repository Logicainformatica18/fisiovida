export interface DiscountInfo {
    name: string;
    description: string;
    amount_cents: number;
    is_manual: boolean;
    reason: string | null;
    applied_by: string | null;
}

export interface PackageUsageRow {
    id: number;
    used_on: string;
    note: string | null;
    registered_by: string | null;
    reverted: boolean;
    revert_reason: string | null;
    appointment_id: number | null;
}

export interface PatientPackageRow {
    id: number;
    name: string;
    service: string | null;
    sessions_total: number;
    sessions_used: number;
    sessions_remaining: number;
    list_price_cents: number;
    discount_cents: number;
    total_cents: number;
    paid_cents: number;
    balance_cents: number;
    discount: DiscountInfo | null;
    purchased_on: string;
    expires_on: string | null;
    status: 'activo' | 'agotado' | 'vencido' | 'anulado';
    status_label: string;
    cancelled_at: string | null;
    cancel_reason: string | null;
    sold_by: string | null;
    usages: PackageUsageRow[];
    extensions: { previous: string | null; new: string; reason: string; by: string | null; at: string | null }[];
    can: { use: boolean; revert: boolean; extend: boolean; cancel: boolean };
}

export const PACKAGE_TONE = { activo: 'success', agotado: 'neutral', vencido: 'warning', anulado: 'danger' } as const;
