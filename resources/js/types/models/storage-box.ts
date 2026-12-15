import type { ArchiveRecord } from './archive-record';
import type { StorageLocation } from './storage-location';

export interface StorageBox {
    id: number;
    storage_location_id: number;
    code: string;
    created_at: string;
    updated_at: string;
    deleted_at?: string | null;
    records_count?: number;
    location?: StorageLocation;
    records?: ArchiveRecord[];
}
