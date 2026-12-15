import type { StorageBox } from './storage-box';

export interface StorageLocation {
    id: number;
    name: string;
    created_at: string;
    updated_at: string;
    deleted_at?: string | null;
    boxes_count?: number;
    records_count?: number;
    boxes?: StorageBox[];
}
