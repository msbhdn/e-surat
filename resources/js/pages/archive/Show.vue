<script setup lang="ts">
import DialogTimeline from '@/components/DialogTimeline.vue';
import Heading from '@/components/Heading.vue';
import LetterAuditTimeline from '@/components/letter/LetterAuditTimeline.vue';
import LetterDocs from '@/components/letter/LetterDocs.vue';
import LetterMeta from '@/components/letter/LetterMeta.vue';
import LetterRecipientTable from '@/components/letter/LetterRecipientTable.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { ScrollArea, ScrollBar } from '@/components/ui/scroll-area';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { useFormattedDate } from '@/composables/useFormattedDate';
import { useRecipientTimeline } from '@/composables/useRecipientTimeline';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ArchiveLifecycleStatus, ArchiveLoan, ArchiveRecord, BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { ChevronLeft } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    breadcrumbItems: BreadcrumbItem[];
    archive: ArchiveRecord;
}>();

const { formatDate, formatDateTime } = useFormattedDate();
const { data: timelineData, isOpen: isTimelineOpen, open: openTimeline } = useRecipientTimeline();

const letter = computed(() => props.archive.letter);

const closedAt = computed(() => {
    if (!props.archive.closed_at) {
        return '-';
    }

    const actor = props.archive.closed_by_user?.name;

    return `${formatDateTime(props.archive.closed_at)}${actor ? ` oleh ${actor}` : ''}`;
});

function statusLabel(status: ArchiveLifecycleStatus): string {
    const labels: Record<ArchiveLifecycleStatus, string> = {
        active: 'Aktif',
        loaned: 'Dipinjam',
        overdue: 'Terlambat',
        disposed: 'Dimusnahkan',
    };

    return labels[status];
}

function loanState(loan: ArchiveLoan): string {
    if (loan.returned_at) {
        return 'Kembali';
    }

    const today = new Date().toISOString().slice(0, 10);

    return loan.due_at < today ? 'Terlambat' : 'Dipinjam';
}

function goBack() {
    router.get(route('arsip.index'));
}
</script>

<template>
    <Head title="Lihat Arsip Surat" />

    <AppLayout :breadcrumbs="breadcrumbItems">
        <div class="px-4 py-6 2xl:px-12">
            <div class="flex flex-col gap-4 sm:flex-row sm:justify-between">
                <Heading class="mb-0!" title="Arsip Surat" description="Detail arsip surat masuk" />
                <div class="sm:text-end">
                    <Badge v-if="archive.lifecycle_status === 'disposed'" variant="destructive">Dimusnahkan</Badge>
                    <Badge v-else-if="archive.lifecycle_status === 'overdue'" variant="destructive">Terlambat</Badge>
                    <Badge v-else-if="archive.lifecycle_status === 'loaned'" variant="secondary">Dipinjam</Badge>
                    <Badge v-else>Aktif</Badge>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-between">
                <TooltipProvider>
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Button
                                variant="outline"
                                size="icon"
                                class="cursor-pointer rounded-full"
                                aria-label="Kembali ke daftar arsip surat"
                                @click="goBack"
                            >
                                <ChevronLeft class="size-5" />
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>
                            <p>Kembali</p>
                        </TooltipContent>
                    </Tooltip>
                </TooltipProvider>
            </div>

            <dl class="mt-6 grid gap-3 rounded-lg border p-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-muted-foreground">Klasifikasi</dt>
                    <dd>
                        <span v-if="archive.classification_code">{{ archive.classification_code }}</span>
                        <span v-else>-</span>
                        <span v-if="archive.classification_name"> — {{ archive.classification_name }}</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Retensi</dt>
                    <dd>
                        <span v-if="archive.retention_years">{{ archive.retention_years }} tahun</span>
                        <span v-else>Belum diatur</span>
                        <span class="text-muted-foreground"> ({{ archive.retention_action }})</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Retensi Sampai</dt>
                    <dd>{{ archive.retention_until ? formatDate(archive.retention_until) : 'Perlu ditinjau' }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Lokasi</dt>
                    <dd>{{ archive.storage_location ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Box</dt>
                    <dd>{{ archive.box_number ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Ditutup</dt>
                    <dd>{{ closedAt }}</dd>
                </div>
                <div v-if="archive.disposed_at" class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-muted-foreground">Dimusnahkan</dt>
                    <dd>
                        {{ formatDateTime(archive.disposed_at) }}
                        <span v-if="archive.disposed_by_user?.name"> oleh {{ archive.disposed_by_user.name }}</span>
                        <span v-if="archive.disposal_note" class="block">{{ archive.disposal_note }}</span>
                    </dd>
                </div>
            </dl>

            <template v-if="letter">
                <LetterMeta :letter="letter" show-category />
                <LetterRecipientTable :recipients="letter.recipients ?? []" @open="openTimeline" />
                <LetterDocs :docs="letter.docs ?? []" />
            </template>

            <section v-if="(archive.loans ?? []).length > 0" class="mt-8">
                <h2 class="mb-3 text-sm font-medium">Riwayat Peminjaman</h2>
                <ScrollArea class="rounded-lg border">
                    <Table>
                        <TableHeader class="bg-muted/30">
                            <TableRow class="hover:bg-transparent">
                                <TableHead class="min-w-40">Peminjam</TableHead>
                                <TableHead class="min-w-36">Dipinjam</TableHead>
                                <TableHead class="min-w-32">Jatuh Tempo</TableHead>
                                <TableHead class="min-w-36">Dikembalikan</TableHead>
                                <TableHead class="w-28">Status</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="loan in archive.loans" :key="loan.id">
                                <TableCell>{{ loan.borrower?.name ?? '-' }}</TableCell>
                                <TableCell>{{ formatDateTime(loan.borrowed_at) }}</TableCell>
                                <TableCell>{{ formatDate(loan.due_at) }}</TableCell>
                                <TableCell>{{ loan.returned_at ? formatDateTime(loan.returned_at) : '-' }}</TableCell>
                                <TableCell>{{ loanState(loan) }}</TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <ScrollBar orientation="horizontal" />
                </ScrollArea>
            </section>

            <LetterAuditTimeline v-if="letter" :activities="letter.activities ?? []" />
        </div>

        <DialogTimeline v-model:open-dialog="isTimelineOpen" :data="timelineData" />
    </AppLayout>
</template>
