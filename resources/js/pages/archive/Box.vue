<script setup lang="ts">
import ArchiveRecordTable from '@/components/archive/ArchiveRecordTable.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ArchiveRecord, BreadcrumbItem, PaginatedData, StorageBox, StorageLocation } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Download, Printer } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    breadcrumbItems: BreadcrumbItem[];
    location: StorageLocation;
    box: StorageBox;
    archives: PaginatedData<ArchiveRecord>;
}>();

const exportUrl = computed(() => `${route('arsip.export')}?storage_box_id=${props.box.id}`);
const printUrl = computed(() => `${route('arsip.print')}?storage_box_id=${props.box.id}`);

function openRecord(record: ArchiveRecord) {
    if (!record.letter) {
        return;
    }

    router.get(route('arsip.show', record.letter.letter_id));
}
</script>

<template>
    <Head :title="box.code" />

    <AppLayout :breadcrumbs="breadcrumbItems">
        <div class="px-4 py-6">
            <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <Heading class="mb-0!" :title="box.code" :description="`Box di ${location.name}`" />
                <div class="flex flex-wrap items-center gap-2">
                    <Button as-child variant="outline">
                        <a :href="exportUrl">
                            <Download class="size-4" />
                            CSV
                        </a>
                    </Button>
                    <Button as-child variant="outline">
                        <a :href="printUrl" target="_blank" rel="noopener">
                            <Printer class="size-4" />
                            Cetak
                        </a>
                    </Button>
                </div>
            </div>

            <p class="text-muted-foreground mb-3 block text-xs">Terdapat {{ archives.total }} arsip</p>
            <ArchiveRecordTable :archives="archives" :show-storage="false" @open="openRecord" />
        </div>
    </AppLayout>
</template>
