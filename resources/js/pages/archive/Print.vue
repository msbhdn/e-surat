<script setup lang="ts">
import { useFormattedDate } from '@/composables/useFormattedDate';
import type { ArchiveFilters, ArchiveRecord } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Printer } from '@lucide/vue';

const props = defineProps<{
    filters: ArchiveFilters;
    archives: ArchiveRecord[];
    total: number;
    truncated: boolean;
    printedAt: string;
}>();

const { formatDate, formatDateTime } = useFormattedDate();

function printPage() {
    window.print();
}
</script>

<template>
    <Head title="Cetak Arsip Surat" />

    <div class="mx-auto max-w-350 p-6 print:p-0">
        <div class="mb-4 flex items-start justify-between gap-4 print:hidden">
            <div>
                <h1 class="text-xl font-semibold">Arsip Surat</h1>
                <p class="text-muted-foreground text-sm">
                    {{ total }} record · dicetak {{ formatDateTime(printedAt) }}
                </p>
            </div>
            <button type="button" class="inline-flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm" @click="printPage">
                <Printer class="size-4" />
                Cetak
            </button>
        </div>

        <p v-if="truncated" class="mb-4 rounded-md border border-amber-500/50 bg-amber-500/10 p-3 text-sm">
            Tampilan cetak dibatasi 2.000 baris pertama. Gunakan unduhan CSV untuk daftar lengkap.
        </p>

        <table class="w-full border-collapse text-xs">
            <thead>
                <tr class="border-b text-left">
                    <th class="p-1.5">Agenda</th>
                    <th class="p-1.5">Klasifikasi</th>
                    <th class="p-1.5">Pengirim</th>
                    <th class="p-1.5">Perihal</th>
                    <th class="p-1.5">Diterima</th>
                    <th class="p-1.5">Retensi Sampai</th>
                    <th class="p-1.5">Lokasi / Box</th>
                    <th class="p-1.5">Status</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="item in archives" :key="item.id" class="border-b align-top">
                    <td class="p-1.5">{{ item.letter?.agenda ?? '-' }}</td>
                    <td class="p-1.5">{{ item.classification_code ?? '-' }}</td>
                    <td class="p-1.5">{{ item.letter?.sender ?? '-' }}</td>
                    <td class="p-1.5">{{ item.letter?.subject ?? '-' }}</td>
                    <td class="p-1.5">{{ formatDate(item.letter?.receipt_date) }}</td>
                    <td class="p-1.5">{{ item.retention_until ? formatDate(item.retention_until) : 'Perlu ditinjau' }}</td>
                    <td class="p-1.5">
                        {{ item.storage_location ?? '-' }}
                        <span v-if="item.box_number"> / Box {{ item.box_number }}</span>
                    </td>
                    <td class="p-1.5">{{ item.lifecycle_status }}</td>
                </tr>
                <tr v-if="archives.length === 0">
                    <td colspan="8" class="p-3 text-center">Data tidak ditemukan.</td>
                </tr>
            </tbody>
        </table>

        <p class="text-muted-foreground mt-3 text-xs print:hidden">
            Filter aktif: {{ filters.direction }}<span v-if="filters.search"> · pencarian "{{ filters.search }}"</span>
        </p>
    </div>
</template>
