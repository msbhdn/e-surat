<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import SmartPagination from '@/components/SmartPagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { InputGroup, InputGroupAddon, InputGroupInput } from '@/components/ui/input-group';
import { ScrollArea, ScrollBar } from '@/components/ui/scroll-area';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useFormattedDate } from '@/composables/useFormattedDate';
import { usePermissions } from '@/composables/usePermissions';
import { categoryInbox } from '@/data/helpers';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ArchiveFilters, ArchiveLifecycleStatus, ArchiveRecord, BreadcrumbItem, PaginatedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Download, Printer, Search } from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, shallowRef } from 'vue';

const props = defineProps<{
    breadcrumbItems: BreadcrumbItem[];
    archives: PaginatedData<ArchiveRecord>;
    filters: ArchiveFilters;
}>();

const { formatDate } = useFormattedDate();
const { can } = usePermissions();
const page = usePage();
const search = shallowRef(props.filters.search);

function currentQuery(): Record<string, string> {
    const params = new URLSearchParams(page.url.split('?')[1] ?? '');
    const query: Record<string, string> = {};

    params.forEach((value, key) => {
        if (value !== '') {
            query[key] = value;
        }
    });

    return query;
}

watchDebounced(
    search,
    () => {
        router.get(
            route('arsip.index'),
            { ...currentQuery(), search: search.value },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    },
    {
        debounce: 500,
        maxWait: 1000,
    },
);

const exportUrl = computed(() => {
    const query = page.url.split('?')[1];

    return route('arsip.export') + (query ? `?${query}` : '');
});

const printUrl = computed(() => {
    const query = page.url.split('?')[1];

    return route('arsip.print') + (query ? `?${query}` : '');
});

function categoryName(value: string): string {
    return categoryInbox.find((category) => category.value === value)?.name ?? '-';
}

function statusLabel(status: ArchiveLifecycleStatus): string {
    const labels: Record<ArchiveLifecycleStatus, string> = {
        active: 'Aktif',
        loaned: 'Dipinjam',
        overdue: 'Terlambat',
        disposed: 'Dimusnahkan',
    };

    return labels[status];
}

function goToDetail(item: ArchiveRecord) {
    if (!can('arsip.show') || !item.letter) {
        return;
    }

    router.get(route('arsip.show', item.letter.letter_id));
}
</script>

<template>
    <Head title="Arsip Surat" />

    <AppLayout :breadcrumbs="breadcrumbItems">
        <div class="px-4 py-6">
            <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <Heading class="mb-0!" title="Arsip Surat" description="Pengelolaan arsip surat masuk yang telah ditutup" />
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
                    <InputGroup class="sm:max-w-62.5">
                        <InputGroupInput
                            id="search-archive-letter"
                            v-model="search"
                            aria-label="Cari arsip surat"
                            autocomplete="off"
                            placeholder="Cari"
                        />
                        <InputGroupAddon>
                            <Search aria-hidden="true" />
                        </InputGroupAddon>
                    </InputGroup>
                </div>
            </div>

            <div class="space-y-6">
                <ScrollArea class="rounded-lg border">
                    <Table>
                        <TableHeader class="bg-muted/30">
                            <TableRow class="hover:bg-transparent">
                                <TableHead class="min-w-32">Agenda</TableHead>
                                <TableHead class="min-w-32">Klasifikasi</TableHead>
                                <TableHead class="min-w-42">Pengirim</TableHead>
                                <TableHead class="min-w-46">Perihal</TableHead>
                                <TableHead class="min-w-38">Tanggal Diterima</TableHead>
                                <TableHead class="min-w-34">Retensi Sampai</TableHead>
                                <TableHead class="min-w-38">Lokasi / Box</TableHead>
                                <TableHead class="w-28">Status</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="item in archives.data"
                                :key="item.id"
                                :tabindex="can('arsip.show') ? 0 : undefined"
                                class="focus-visible:bg-muted/50 focus-visible:outline-none"
                                :class="{ 'cursor-pointer': can('arsip.show') }"
                                @click="goToDetail(item)"
                                @keydown.enter.prevent="goToDetail(item)"
                                @keydown.space.prevent="goToDetail(item)"
                            >
                                <TableCell class="align-top">{{ item.letter?.agenda ?? '-' }}</TableCell>
                                <TableCell class="align-top">
                                    <span v-if="item.classification_code">{{ item.classification_code }}</span>
                                    <span v-else class="text-muted-foreground">-</span>
                                    <span v-if="item.classification_name" class="text-muted-foreground block text-xs">
                                        {{ item.classification_name }}
                                    </span>
                                </TableCell>
                                <TableCell class="align-top">{{ item.letter?.sender ?? '-' }}</TableCell>
                                <TableCell class="align-top">{{ item.letter?.subject ?? '-' }}</TableCell>
                                <TableCell class="align-top">{{ formatDate(item.letter?.receipt_date) }}</TableCell>
                                <TableCell class="align-top">
                                    <span v-if="item.retention_until">{{ formatDate(item.retention_until) }}</span>
                                    <span v-else class="text-muted-foreground">Perlu ditinjau</span>
                                </TableCell>
                                <TableCell class="align-top">
                                    {{ item.storage_location ?? '-' }}
                                    <span v-if="item.box_number" class="text-muted-foreground block text-xs">Box {{ item.box_number }}</span>
                                </TableCell>
                                <TableCell class="align-top">
                                    <Badge v-if="item.lifecycle_status === 'disposed'" variant="destructive">Dimusnahkan</Badge>
                                    <Badge v-else-if="item.lifecycle_status === 'overdue'" variant="destructive">Terlambat</Badge>
                                    <Badge v-else-if="item.lifecycle_status === 'loaned'" variant="secondary">Dipinjam</Badge>
                                    <Badge v-else>Aktif</Badge>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="archives.data.length === 0">
                                <TableCell colspan="8" class="text-muted-foreground text-center">Data tidak ditemukan.</TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <ScrollBar orientation="horizontal" />
                </ScrollArea>
                <SmartPagination :links="archives.links" :total="archives.total" :items-per-page="archives.per_page" class="justify-end" />
            </div>
        </div>
    </AppLayout>
</template>
