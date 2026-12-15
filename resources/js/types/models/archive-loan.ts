import type { User } from './user';

export interface ArchiveLoan {
    id: number;
    archive_record_id: number;
    borrower_id: number | null;
    issued_by_user_id: number | null;
    borrowed_at: string;
    due_at: string;
    returned_at: string | null;
    returned_by_user_id: number | null;
    purpose: string | null;
    notes: string | null;
    created_at: string;
    updated_at: string;

    // Relationships
    borrower?: User | null;
    issued_by?: User | null;
    returned_by?: User | null;
}
