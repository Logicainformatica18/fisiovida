import { type DiscountInfo } from '@/components/packages/types';

export interface Charge {
    key: string;
    type: 'appointment' | 'patient_package';
    id: number;
    description: string;
    date: string;
    status_label: string;
    is_debt: boolean;
    list_cents: number;
    discount_cents: number;
    total_cents: number;
    paid_cents: number;
    balance_cents: number;
    discount: DiscountInfo | null;
    can_discount: boolean;
}

export interface PaymentRow {
    id: number;
    number: string;
    patient: { id: number; full_name: string } | null;
    paid_on: string;
    method: string;
    method_label: string;
    amount_cents: number;
    reference: string | null;
    notes: string | null;
    registered_by: string | null;
    created_at: string | null;
    voided: boolean;
    voided_at: string | null;
    voided_by: string | null;
    void_reason: string | null;
    allocations: { description: string; amount_cents: number }[];
    receipt_url: string;
    can: { void: boolean };
}
