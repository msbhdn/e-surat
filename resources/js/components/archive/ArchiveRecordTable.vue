<script setup lang="ts">
import SmartPagination from '@/components/SmartPagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { ScrollArea, ScrollBar } from '@/components/ui/scroll-area';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { useFormattedDate } from '@/composables/useFormattedDate';
import { usePermissions } from '@/composables/usePermissions';
import { categoryInbox } from '@/data/helpers';
import type { ArchiveLifecycleStatus, ArchiveRecord, PaginatedData } from '@/types';
import { Archive } from '@lucide/vue';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        archives: PaginatedData<ArchiveRecord>;
        showStorage?: boolean;
        showPlaceAction?: boolean;
    }>(),
    {
        showStorage: true,
        showPlaceAction: false,
    },
);

const emit = defineEmits<{
    open: [record: ArchiveRecord];
    place: [record: ArchiveRecord];
}>();

const { formatShortDate } = useFormattedDate();
const { can } = usePermissions();

const statusLabels: Record<ArchiveLifecycleStatus, string> = {
    active: 'Aktif',
    loaned: 'Dipinjam',
    overdue: 'Terlambat',
    disposed: 'Dimusnahkan',
};

const statusVariants: Record<ArchiveLifecycleStatus, 'default' | 'destructive' | 'secondary'> = {
    active: 'default',
    loaned: 'secondary',
    overdue: 'destructive',
    disposed: 'destructive',
};

const colspan = computed(() => 6 + (props.showStorage ? 1 : 0) + (props.showPlaceAction ? 1 : 0));

function categoryName(value: string): string {
    return categoryInbox.find((category) => category.value === value)?.name ?? '-';
}

function openRecord(record: ArchiveRecord) {
    if (can('arsip.show')) {
        emit('open', record);
    }
}
</script>

<template>
    <div class="space-y-6">
        <ScrollArea class="overflow-hidden rounded-lg border">
            <Table>
                <TableHeader class="bg-muted/30">
                    <TableRow class="hover:bg-transparent">
                        <TableHead class="min-w-35">Agenda</TableHead>
                        <TableHead class="min-w-45">Pengirim</TableHead>
                        <TableHead class="min-w-80">Nomor/Perihal</TableHead>
                        <TableHead class="min-w-34">Tgl Diterima</TableHead>
                        <TableHead class="min-w-34">Retensi Sampai</TableHead>
                        <TableHead v-if="showStorage" class="min-w-38">Lokasi / Box</TableHead>
                        <TableHead class="min-w-20">Status</TableHead>
                        <TableHead v-if="showPlaceAction" class="w-20 text-center">Aksi</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow
                        v-for="item in archives.data"
                        :key="item.id"
                        :tabindex="can('arsip.show') ? 0 : undefined"
                        class="focus-visible:bg-muted/50 focus-visible:outline-none"
                        :class="{ 'cursor-pointer': can('arsip.show') }"
                        @click="openRecord(item)"
                        @keydown.enter.prevent="openRecord(item)"
                        @keydown.space.prevent="openRecord(item)"
                    >
                        <TableCell class="align-top">
                            {{ item.letter?.agenda ?? '-' }}
                            <span v-if="item.classification_name" class="text-muted-foreground block text-xs">
                                Klasifikasi: {{ item.classification_name }}
                            </span>
                        </TableCell>
                        <TableCell class="align-top">
                            {{ item.letter?.sender ?? '-' }}
                            <span class="text-muted-foreground block text-xs"> Kategori: {{ categoryName(item.letter?.category ?? '') }} </span>
                        </TableCell>
                        <TableCell class="align-top">
                            <span class="text-muted-foreground block text-xs">
                                {{ item.letter?.number ?? '-' }}
                            </span>
                            {{ item.letter?.subject ?? '-' }}
                        </TableCell>
                        <TableCell class="align-top">{{ formatShortDate(item.letter?.receipt_date ?? '') }}</TableCell>
                        <TableCell class="align-top">
                            <span v-if="item.retention_until">{{ formatShortDate(item.retention_until) }}</span>
                            <span v-else class="text-muted-foreground">Perlu ditinjau</span>
                        </TableCell>
                        <TableCell v-if="showStorage" class="align-top">
                            {{ item.storage_box?.location?.name ?? '-' }}
                            <span v-if="item.storage_box?.code" class="text-muted-foreground block text-xs">{{ item.storage_box.code }}</span>
                        </TableCell>
                        <TableCell class="align-top">
                            <Badge :variant="statusVariants[item.lifecycle_status]">{{ statusLabels[item.lifecycle_status] }}</Badge>
                        </TableCell>
                        <TableCell v-if="showPlaceAction" class="text-center align-top">
                            <TooltipProvider>
                                <Tooltip>
                                    <TooltipTrigger>
                                        <Button
                                            type="button"
                                            size="icon-sm"
                                            variant="outline"
                                            @click.stop="emit('place', item)"
                                            @keydown.enter.stop
                                            @keydown.space.stop
                                        >
                                            <Archive />
                                        </Button>
                                    </TooltipTrigger>
                                    <TooltipContent>
                                        <p>Tempatkan</p>
                                    </TooltipContent>
                                </Tooltip>
                            </TooltipProvider>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="archives.data.length === 0">
                        <TableCell :colspan="colspan" class="text-muted-foreground text-center">Data tidak ditemukan.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
            <ScrollBar orientation="horizontal" />
        </ScrollArea>
        <SmartPagination :links="archives.links" :total="archives.total" :items-per-page="archives.per_page" class="justify-end" />
    </div>
</template>
