import { type Option } from '@/types';

export type RecordStatus = 'abierta' | 'alta' | 'abandono';

export interface ClinicalRecordRow {
    id: number;
    opened_on: string;
    closed_on: string | null;
    chief_complaint: string;
    physio_diagnosis: string | null;
    status: RecordStatus;
    status_label: string;
    physiotherapist: string | null;
    assessments_count: number;
}

export interface ClinicalRecordDetail extends ClinicalRecordRow {
    medical_diagnosis: string | null;
    referring_doctor: string | null;
    treatment_goals: string | null;
    treatment_plan: string | null;
    discharge_notes: string | null;
    physiotherapist_id: number;
    created_at: string | null;
    created_by: string | null;
    updated_at: string | null;
    updated_by: string | null;
    revisions_url: string;
    can: { update: boolean; close: boolean; reopen: boolean; delete: boolean; addEntries: boolean; viewRevisions: boolean };
}

export interface AssessmentRow {
    id: number;
    type: 'inicial' | 'reevaluacion' | 'alta';
    type_label: string;
    assessed_on: string;
    assessor: string | null;
    pain_score: number | null;
    rom_count: number;
    strength_count: number;
}

export interface RomMeasurement {
    joint: string;
    joint_label: string;
    movement: string;
    movement_label: string;
    side: string;
    side_label: string;
    mode: string;
    mode_label: string;
    degrees: number;
    normal: [number, number] | null;
    flag: 'limitado' | 'aumentado' | null;
}

export interface StrengthMeasurement {
    muscle_group: string;
    muscle_label: string;
    side: string;
    side_label: string;
    grade: number;
}

export interface AssessmentDetail extends AssessmentRow {
    pain_location: string | null;
    special_tests: string | null;
    observations: string | null;
    rom: RomMeasurement[];
    strength: StrengthMeasurement[];
    updated_at: string | null;
    updated_by: string | null;
    revisions_url: string;
    can: { update: boolean; delete: boolean; viewRevisions: boolean } | null;
}

export interface CatalogMovement {
    value: string;
    label: string;
    normal: [number, number];
    sided: boolean;
}

export interface CatalogJoint {
    value: string;
    label: string;
    movements: CatalogMovement[];
}

export interface CatalogMuscle {
    value: string;
    label: string;
    sided: boolean;
}

export interface AssessmentOptions {
    types: Option[];
    sides: Option[];
    modes: Option[];
    joints: CatalogJoint[];
    muscleGroups: CatalogMuscle[];
    strengthGrades: Option[];
}

export interface Revision {
    id: number;
    field: string;
    old_value: string | null;
    changed_by: string | null;
    changed_at: string | null;
}

export function recordStatusTone(status: RecordStatus): 'info' | 'success' | 'neutral' {
    return status === 'abierta' ? 'info' : status === 'alta' ? 'success' : 'neutral';
}

/** Color del dolor EVA 0–10 (verde → ámbar → rojo). */
export function painColor(score: number): string {
    if (score <= 3) return 'bg-emerald-500 text-white';
    if (score <= 6) return 'bg-amber-500 text-white';
    return 'bg-red-600 text-white';
}
