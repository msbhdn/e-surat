<script setup lang="ts">
import { useFormattedDate } from '@/composables/useFormattedDate';
import { categoryInbox, letterReceivedVia, letterSecurityClassification } from '@/data/helpers';
import type { ArchiveFilters, ArchiveLifecycleStatus, ArchiveRecord } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Printer } from '@lucide/vue';

const props = defineProps<{
    filters: ArchiveFilters;
    archives: ArchiveRecord[];
    total: number;
    truncated: boolean;
    printedAt: string;
    scopeLabel?: string | null;
}>();

const { formatDate, formatDateTime } = useFormattedDate();

const statusLabels: Record<ArchiveLifecycleStatus, string> = {
    active: 'Aktif',
    loaned: 'Dipinjam',
    overdue: 'Terlambat',
    disposed: 'Dimusnahkan',
};

function labelOf(options: { value: string; name: string }[], value?: string | null): string {
    return options.find((option) => option.value === value)?.name ?? '-';
}

function printPage() {
    window.print();
}
</script>

<template>
    <Head title="Cetak Arsip Surat" />

    <div class="mx-auto max-w-500 p-6 print:p-0">
        <div class="mb-4 flex items-start justify-between gap-4 print:hidden">
            <div>
                <h1 class="text-xl font-semibold">Arsip Surat</h1>
                <p class="text-muted-foreground text-sm">{{ total }} record · dicetak {{ formatDateTime(printedAt) }}</p>
            </div>
            <button type="button" class="inline-flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm" @click="printPage">
                <Printer class="size-4" />
                Cetak
            </button>
        </div>

        <p v-if="scopeLabel" class="mb-2 text-sm font-medium">Lingkup: {{ scopeLabel }}</p>

        <p v-if="truncated" class="mb-4 rounded-md border border-amber-500/50 bg-amber-500/10 p-3 text-sm">
            Tampilan cetak dibatasi 2.000 baris pertama. Gunakan unduhan CSV untuk daftar lengkap.
        </p>

        <table class="w-full border-collapse text-[10px]">
            <thead>
                <tr class="border-b text-left">
                    <th class="p-1">Agenda</th>
                    <th class="p-1">Arah</th>
                    <th class="p-1">Kategori</th>
                    <th class="p-1">Kode Klasifikasi</th>
                    <th class="p-1">Nama Klasifikasi</th>
                    <th class="p-1">Nomor Surat</th>
                    <th class="p-1">Pengirim</th>
                    <th class="p-1">Perihal</th>
                    <th class="p-1">Tanggal Diterima</th>
                    <th class="p-1">Sifat Surat</th>
                    <th class="p-1">Sumber Penerimaan</th>
                    <th class="p-1">Status</th>
                    <th class="p-1">Retensi Sampai</th>
                    <th class="p-1">Lokasi</th>
                    <th class="p-1">Box</th>
                    <th class="p-1">Tanggal Pemusnahan</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="item in archives" :key="item.id" class="border-b align-top">
                    <td class="p-1">{{ item.letter?.agenda ?? '-' }}</td>
                    <td class="p-1">{{ item.letter?.type ?? '-' }}</td>
                    <td class="p-1">{{ labelOf(categoryInbox, item.letter?.category) }}</td>
                    <td class="p-1">{{ item.classification_code ?? '-' }}</td>
                    <td class="p-1">{{ item.classification_name ?? '-' }}</td>
                    <td class="p-1">{{ item.letter?.number ?? '-' }}</td>
                    <td class="p-1">{{ item.letter?.sender ?? '-' }}</td>
                    <td class="p-1">{{ item.letter?.subject ?? '-' }}</td>
                    <td class="p-1">{{ formatDate(item.letter?.receipt_date) }}</td>
                    <td class="p-1">{{ labelOf(letterSecurityClassification, item.letter?.security_classification) }}</td>
                    <td class="p-1">{{ labelOf(letterReceivedVia, item.letter?.received_via) }}</td>
                    <td class="p-1">{{ statusLabels[item.lifecycle_status] }}</td>
                    <td class="p-1">{{ item.retention_until ? formatDate(item.retention_until) : 'Perlu ditinjau' }}</td>
                    <td class="p-1">{{ item.storage_box?.location?.name ?? '-' }}</td>
                    <td class="p-1">{{ item.storage_box?.code ?? '-' }}</td>
                    <td class="p-1">{{ item.disposed_at ? formatDate(item.disposed_at) : '-' }}</td>
                </tr>
                <tr v-if="archives.length === 0">
                    <td colspan="16" class="p-3 text-center">Data tidak ditemukan.</td>
                </tr>
            </tbody>
        </table>

        <p class="text-muted-foreground mt-3 text-xs print:hidden">
            Filter aktif: {{ filters.direction }}<span v-if="filters.search"> · pencarian "{{ filters.search }}"</span>
        </p>
    </div>
</template>

<style>
@media print {
    @page {
        size: A4 landscape;
        margin: 10mm;
    }
}
</style>
