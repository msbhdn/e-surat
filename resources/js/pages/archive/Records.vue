<script setup lang="ts">
import ArchiveRecordTable from '@/components/archive/ArchiveRecordTable.vue';
import DatePicker from '@/components/DatePicker.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Combobox,
    ComboboxAnchor,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxItemIndicator,
    ComboboxList,
    ComboboxTrigger,
    ComboboxViewport,
} from '@/components/ui/combobox';
import { Input } from '@/components/ui/input';
import { InputGroup, InputGroupAddon, InputGroupInput } from '@/components/ui/input-group';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { categoryInbox, letterReceivedVia, letterSecurityClassification } from '@/data/helpers';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ArchiveClassificationOption, ArchiveFilters, ArchiveLifecycleStatus, ArchiveRecord, BreadcrumbItem, PaginatedData } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { Check, ChevronDown, Download, Printer, RotateCcw, Search } from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, nextTick, reactive } from 'vue';

const props = defineProps<{
    breadcrumbItems: BreadcrumbItem[];
    archives: PaginatedData<ArchiveRecord>;
    filters: ArchiveFilters;
    classifications: ArchiveClassificationOption[];
}>();

const page = usePage();

const archiveStatusOptions: { value: string; name: string }[] = [
    { value: 'active', name: 'Aktif' },
    { value: 'loaned', name: 'Dipinjam' },
    { value: 'overdue', name: 'Terlambat' },
    { value: 'disposed', name: 'Dimusnahkan' },
];

const filterState = reactive<Record<string, string | null>>({
    search: props.filters.search,
    category: props.filters.category ?? 'all',
    classification: props.filters.classification ?? 'all',
    security: props.filters.security ?? 'all',
    received_via: props.filters.received_via ?? 'all',
    year: props.filters.year ?? '',
    date_from: props.filters.date_from ?? null,
    date_to: props.filters.date_to ?? null,
    status: props.filters.status ?? 'all',
});

function applyFilters() {
    const query: Record<string, string> = {};

    for (const [key, value] of Object.entries(filterState)) {
        if (value !== null && value !== '' && value !== 'all') {
            query[key] = value;
        }
    }

    router.get(route('arsip.records'), query, {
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
        date_from: null,
        date_to: null,
        status: 'all',
    });

    nextTick(applyFilters);
}

watchDebounced(() => filterState.search, applyFilters, {
    debounce: 500,
    maxWait: 1000,
});

const classificationLabel = computed(() => {
    const selected = props.classifications.find((item) => item.kode === filterState.classification);

    return selected ? `${selected.kode} - ${selected.nama}` : 'Semua';
});

const exportUrl = computed(() => {
    const query = page.url.split('?')[1];

    return route('arsip.export') + (query ? `?${query}` : '');
});

const printUrl = computed(() => {
    const query = page.url.split('?')[1];

    return route('arsip.print') + (query ? `?${query}` : '');
});

function openRecord(item: ArchiveRecord) {
    if (!item.letter) {
        return;
    }

    router.get(route('arsip.show', item.letter.letter_id));
}
</script>

<template>
    <Head title="Semua Arsip" />

    <AppLayout :breadcrumbs="breadcrumbItems">
        <div class="px-4 py-6">
            <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <Heading class="mb-0!" title="Semua Arsip" description="Seluruh arsip surat masuk yang telah ditutup" />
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

            <div class="mb-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="grid gap-1.5">
                    <Label for="filter-classification" class="text-xs">Klasifikasi</Label>
                    <Combobox v-model="filterState.classification" @update:model-value="onFilterChange">
                        <ComboboxAnchor as-child>
                            <ComboboxTrigger as-child>
                                <Button id="filter-classification" type="button" variant="outline" class="w-full justify-between font-normal">
                                    {{ classificationLabel }}
                                    <ChevronDown class="text-muted-foreground" />
                                </Button>
                            </ComboboxTrigger>
                        </ComboboxAnchor>
                        <ComboboxList align="start" class="w-(--reka-combobox-trigger-width) min-w-(--reka-combobox-trigger-width)">
                            <ComboboxInput id="filter-classification-search" placeholder="Cari klasifikasi..." />
                            <ComboboxViewport class="max-h-65 w-full min-w-(--reka-combobox-trigger-width) p-1">
                                <ComboboxEmpty>Klasifikasi tidak ditemukan.</ComboboxEmpty>
                                <ComboboxItem value="all">
                                    Semua
                                    <ComboboxItemIndicator>
                                        <Check />
                                    </ComboboxItemIndicator>
                                </ComboboxItem>
                                <ComboboxItem v-for="item in classifications" :key="item.kode" :value="item.kode">
                                    {{ item.kode }} - {{ item.nama }}
                                    <ComboboxItemIndicator>
                                        <Check />
                                    </ComboboxItemIndicator>
                                </ComboboxItem>
                            </ComboboxViewport>
                        </ComboboxList>
                    </Combobox>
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
                        :model-value="filterState.year ?? ''"
                        type="number"
                        min="1900"
                        max="2100"
                        placeholder="Semua"
                        @update:model-value="filterState.year = String($event)"
                        @change="onFilterChange"
                        @keydown.enter.prevent="onFilterChange"
                    />
                </div>

                <div class="grid gap-1.5">
                    <Label for="filter-date-from" class="text-xs">Dari Tanggal</Label>
                    <DatePicker id="filter-date-from" v-model="filterState.date_from" placeholder="Semua" @update:model-value="onFilterChange" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="filter-date-to" class="text-xs">Sampai Tanggal</Label>
                    <DatePicker id="filter-date-to" v-model="filterState.date_to" placeholder="Semua" @update:model-value="onFilterChange" />
                </div>

                <div class="sm:col-span-2 lg:col-span-4">
                    <Button type="button" variant="outline" @click="resetFilters">
                        <RotateCcw class="size-4" />
                        Reset Filter
                    </Button>
                </div>
            </div>

            <InputGroup class="mb-6 sm:max-w-62.5">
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

            <ArchiveRecordTable :archives="archives" @open="openRecord" />
        </div>
    </AppLayout>
</template>
