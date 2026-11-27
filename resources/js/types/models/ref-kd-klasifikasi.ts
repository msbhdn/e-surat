import type { RefAgendaSurat } from './ref-agenda-surat';

export type RetentionAction = 'review' | 'destroy' | 'permanent';

export interface RefKdKlasifikasi {
    id: number;
    kode: string;
    nama: string;
    is_active: boolean;
    retention_years: number | null;
    retention_action: RetentionAction;
    created_at: string;
    updated_at: string;

    // Relationships
    agenda_surats?: RefAgendaSurat[];
    agendaSurats?: RefAgendaSurat[];
}
