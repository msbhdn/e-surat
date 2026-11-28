import type { RetentionAction } from './ref-kd-klasifikasi';
import type { ArchiveLoan } from './archive-loan';
import type { Letter } from './letter';
import type { StorageBox } from './storage-box';
import type { User } from './user';

export type ArchiveLifecycleStatus = 'active' | 'loaned' | 'overdue' | 'disposed';

export interface ArchiveRecord {
    id: number;
    letter_id: number;
    classification_code: string | null;
    classification_name: string | null;
    retention_years: number | null;
    retention_action: RetentionAction;
    retention_until: string | null;
    closed_at: string | null;
    closed_by: number | null;
    storage_box_id: number | null;
    // Legacy columns dropped in Task 1; Task 7 removes these two fields together with their last page usages.
    storage_location?: string | null;
    box_number?: string | null;
    disposed_at: string | null;
    disposed_by: number | null;
    disposal_note: string | null;
    lifecycle_status: ArchiveLifecycleStatus;
    created_at: string;
    updated_at: string;

    // Relationships
    storage_box?: StorageBox | null;
    letter?: Letter;
    loans?: ArchiveLoan[];
    active_loan?: ArchiveLoan | null;
    closed_by_user?: User | null;
    disposed_by_user?: User | null;
}
