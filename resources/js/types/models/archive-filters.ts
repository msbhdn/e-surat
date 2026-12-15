import type { ArchiveLifecycleStatus } from './archive-record';

export type ArchiveDirection = 'in' | 'out';
export type ArchiveCategory = '1' | '2';
export type ArchiveSecurity = 'SR' | 'R' | 'T' | 'B';
export type ArchiveReceivedVia = 'email' | 'physical' | 'internal' | 'other';

export interface ArchiveFilters {
    search: string;
    direction: ArchiveDirection;
    category: ArchiveCategory | null;
    classification: string | null;
    security: ArchiveSecurity | null;
    received_via: ArchiveReceivedVia | null;
    year: string | null;
    date_from: string | null;
    date_to: string | null;
    status: ArchiveLifecycleStatus | null;
    storage_location_id: number | null;
    storage_box_id: number | null;
}

export interface ArchiveClassificationOption {
    kode: string;
    nama: string;
}
