<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import SmartPagination from '@/components/SmartPagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { InputGroup, InputGroupAddon, InputGroupInput } from '@/components/ui/input-group';
import { Label } from '@/components/ui/label';
import { ScrollArea, ScrollBar } from '@/components/ui/scroll-area';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useFormattedDate } from '@/composables/useFormattedDate';
import { usePermissions } from '@/composables/usePermissions';
import { categoryInbox, letterReceivedVia, letterSecurityClassification } from '@/data/helpers';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ArchiveClassificationOption, ArchiveFilters, ArchiveLifecycleStatus, ArchiveRecord, BreadcrumbItem, PaginatedData } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { Download, Printer, RotateCcw, Search } from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, nextTick, reactive } from 'vue';

const props = defineProps<{
    breadcrumbItems: BreadcrumbItem[];
    archives: PaginatedData<ArchiveRecord>;
    filters: ArchiveFilters;
    classifications: ArchiveClassificationOption[];
}>();

const { formatDate } = useFormattedDate();
const { can } = usePermissions();
const page = usePage();

const archiveStatusOptions: { value: string; name: string }[] = [
    { value: 'active', name: 'Aktif' },
    { value: 'loaned', name: 'Dipinjam' },
    { value: 'overdue', name: 'Terlambat' },
    { value: 'disposed', name: 'Dimusnahkan' },
];

const filterState = reactive<Record<string, string>>({
    search: props.filters.search,
    category: props.filters.category ?? 'all',
    classification: props.filters.classification ?? 'all',
    security: props.filters.security ?? 'all',
    received_via: props.filters.received_via ?? 'all',
    year: props.filters.year ?? '',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
    status: props.filters.status ?? 'all',
});

function applyFilters() {
    const query: Record<string, string> = {};

    for (const [key, value] of Object.entries(filterState)) {
        if (value !== '' && value !== 'all') {
            query[key] = value;
        }
    }

    router.get(route('arsip.index'), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function onFilterChange() {
    nextTick(applyFilters);
}

function resetFilters() {
    Object.assign(filterState, {
        search: '',
        category: 'all',
        classification: 'all',
        security: 'all',
        received_via: 'all',
        year: '',
        date_from: '',
        date_to: '',
        status: 'all',
    });

    nextTick(applyFilters);
}

watchDebounced(() => filterState.search, applyFilters, {
    debounce: 500,
    maxWait: 1000,
});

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
                            v-model="filterState.search"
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

            <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="grid gap-1.5">
                    <Label for="filter-classification" class="text-xs">Klasifikasi</Label>
                    <Select v-model="filterState.classification" @update:model-value="onFilterChange">
                        <SelectTrigger id="filter-classification" class="w-full">
                            <SelectValue placeholder="Semua" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua</SelectItem>
                            <SelectItem v-for="item in classifications" :key="item.kode" :value="item.kode">
                                {{ item.kode }} — {{ item.nama }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="grid gap-1.5">
                    <Label for="filter-status" class="text-xs">Status</Label>
                    <Select v-model="filterState.status" @update:model-value="onFilterChange">
                        <SelectTrigger id="filter-status" class="w-full">
                            <SelectValue placeholder="Semua" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua</SelectItem>
                            <SelectItem v-for="item in archiveStatusOptions" :key="item.value" :value="item.value">
                                {{ item.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="grid gap-1.5">
                    <Label for="filter-security" class="text-xs">Sifat Surat</Label>
                    <Select v-model="filterState.security" @update:model-value="onFilterChange">
                        <SelectTrigger id="filter-security" class="w-full">
                            <SelectValue placeholder="Semua" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua</SelectItem>
                            <SelectItem v-for="item in letterSecurityClassification" :key="item.value" :value="item.value">
                                {{ item.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="grid gap-1.5">
                    <Label for="filter-received-via" class="text-xs">Sumber Penerimaan</Label>
                    <Select v-model="filterState.received_via" @update:model-value="onFilterChange">
                        <SelectTrigger id="filter-received-via" class="w-full">
                            <SelectValue placeholder="Semua" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua</SelectItem>
                            <SelectItem v-for="item in letterReceivedVia" :key="item.value" :value="item.value">
                                {{ item.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="grid gap-1.5">
                    <Label for="filter-category" class="text-xs">Kategori</Label>
                    <Select v-model="filterState.category" @update:model-value="onFilterChange">
                        <SelectTrigger id="filter-category" class="w-full">
                            <SelectValue placeholder="Semua" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua</SelectItem>
                            <SelectItem v-for="item in categoryInbox" :key="item.value" :value="item.value">
                                {{ item.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="grid gap-1.5">
                    <Label for="filter-year" class="text-xs">Tahun Diterima</Label>
                    <Input
                        id="filter-year"
                        v-model="filterState.year"
                        type="number"
                        min="1900"
                        max="2100"
                        placeholder="Semua"
                        @change="onFilterChange"
                        @keydown.enter.prevent="onFilterChange"
                    />
                </div>

                <div class="grid gap-1.5">
                    <Label for="filter-date-from" class="text-xs">Dari Tanggal</Label>
                    <Input id="filter-date-from" v-model="filterState.date_from" type="date" @change="onFilterChange" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="filter-date-to" class="text-xs">Sampai Tanggal</Label>
                    <Input id="filter-date-to" v-model="filterState.date_to" type="date" @change="onFilterChange" />
                </div>

                <div class="sm:col-span-2 lg:col-span-4">
                    <Button type="button" variant="outline" @click="resetFilters">
                        <RotateCcw class="size-4" />
                        Reset Filter
                    </Button>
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
                                <TableHead class="min-w-36">Nomor Surat</TableHead>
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
                                <TableCell class="align-top">
                                    {{ item.letter?.sender ?? '-' }}
                                    <span class="text-muted-foreground block text-xs">{{ categoryName(item.letter?.category ?? '') }}</span>
                                </TableCell>
                                <TableCell class="align-top">{{ item.letter?.subject ?? '-' }}</TableCell>
                                <TableCell class="align-top">{{ item.letter?.number ?? '-' }}</TableCell>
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
                                    <Badge v-if="item.lifecycle_status === 'disposed'" variant="destructive">
                                        {{ statusLabel(item.lifecycle_status) }}
                                    </Badge>
                                    <Badge v-else-if="item.lifecycle_status === 'overdue'" variant="destructive">
                                        {{ statusLabel(item.lifecycle_status) }}
                                    </Badge>
                                    <Badge v-else-if="item.lifecycle_status === 'loaned'" variant="secondary">
                                        {{ statusLabel(item.lifecycle_status) }}
                                    </Badge>
                                    <Badge v-else>{{ statusLabel(item.lifecycle_status) }}</Badge>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="archives.data.length === 0">
                                <TableCell colspan="9" class="text-muted-foreground text-center">Data tidak ditemukan.</TableCell>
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
