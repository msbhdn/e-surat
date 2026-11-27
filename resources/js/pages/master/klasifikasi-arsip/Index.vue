<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import SmartPagination from '@/components/SmartPagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { InputGroup, InputGroupAddon, InputGroupInput } from '@/components/ui/input-group';
import { ScrollArea, ScrollBar } from '@/components/ui/scroll-area';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import AppLayout from '@/layouts/AppLayout.vue';
import MasterLayout from '@/layouts/master/Layout.vue';
import type { BreadcrumbItem, PaginatedData, RefKdKlasifikasi } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { CirclePlus, FilePenLine, Search, Settings2 } from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { shallowRef } from 'vue';

const retentionActionLabels: Record<string, string> = {
    review: 'Tinjau',
    destroy: 'Musnah',
    permanent: 'Permanen',
};

defineProps<{
    breadcrumbItems: BreadcrumbItem[];
    data: PaginatedData<RefKdKlasifikasi>;
}>();

const page = usePage();
const query = new URLSearchParams(page.url.split('?')[1] ?? '');
const search = shallowRef(query.get('search') ?? '');
watchDebounced(
    search,
    () => {
        router.get(
            route('ref.klasifikasi.index'),
            { search: search.value },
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
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Master Data Klasifikasi Arsip" />

        <MasterLayout>
            <div class="space-y-6">
                <HeadingSmall title="Klasifikasi Arsip" description="Kelola data referensi klasifikasi arsip" />

                <div class="space-y-2 sm:flex sm:items-center sm:justify-between sm:space-y-0">
                    <InputGroup class="w-full sm:w-62.5">
                        <InputGroupInput id="search-klasifikasi" v-model="search" aria-label="Cari data" placeholder="Cari" />
                        <InputGroupAddon>
                            <Search aria-hidden="true" />
                        </InputGroupAddon>
                    </InputGroup>
                    <Button as-child>
                        <Link :href="route('ref.klasifikasi.create')">
                            <CirclePlus class="size-5" />
                            Tambah Baru
                        </Link>
                    </Button>
                </div>
                <ScrollArea class="rounded-lg border">
                    <TooltipProvider>
                        <Table>
                            <TableHeader class="bg-muted/30">
                                <TableRow class="hover:bg-transparent">
                                    <TableHead class="min-w-25">Kode</TableHead>
                                    <TableHead class="min-w-65">Nama</TableHead>
                                    <TableHead class="min-w-40">Retensi</TableHead>
                                    <TableHead class="min-w-31">Status</TableHead>
                                    <TableHead class="w-25 text-center">Action</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="value in data.data" :key="value.id">
                                    <TableCell>{{ value.kode }}</TableCell>
                                    <TableCell>{{ value.nama }}</TableCell>
                                    <TableCell>
                                        {{ value.retention_years ? `${value.retention_years} tahun` : '-' }}
                                        <span class="text-muted-foreground block text-xs">{{ retentionActionLabels[value.retention_action] }}</span>
                                    </TableCell>
                                    <TableCell>
                                        <Badge v-if="value.is_active">Aktif</Badge>
                                        <Badge v-else variant="destructive">Non Aktif</Badge>
                                    </TableCell>
                                    <TableCell class="text-center">
                                        <Tooltip>
                                            <TooltipTrigger>
                                                <Button as-child variant="ghost" size="icon-sm">
                                                    <Link :href="route('ref.klasifikasi.edit', value.id)">
                                                        <Settings2 />
                                                    </Link>
                                                </Button>
                                            </TooltipTrigger>
                                            <TooltipContent>
                                                <p>Perbarui klasifikasi</p>
                                            </TooltipContent>
                                        </Tooltip>
                                    </TableCell>
                                </TableRow>
                                <TableRow v-if="data.data.length === 0">
                                    <TableCell colspan="5" class="text-muted-foreground text-center">Data tidak ditemukan.</TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </TooltipProvider>
                    <ScrollBar orientation="horizontal" />
                </ScrollArea>
                <SmartPagination :links="data.links" :total="data.total" :items-per-page="data.per_page" class="justify-end" />
            </div>
        </MasterLayout>
    </AppLayout>
</template>
