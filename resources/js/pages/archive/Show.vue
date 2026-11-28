<script setup lang="ts">
import ArchiveDisposalForm from '@/components/archive/ArchiveDisposalForm.vue';
import ArchiveLoanForm from '@/components/archive/ArchiveLoanForm.vue';
import ArchiveLoanHistory from '@/components/archive/ArchiveLoanHistory.vue';
import ArchiveStorageForm from '@/components/archive/ArchiveStorageForm.vue';
import DialogTimeline from '@/components/DialogTimeline.vue';
import Heading from '@/components/Heading.vue';
import LetterAuditTimeline from '@/components/letter/LetterAuditTimeline.vue';
import LetterDocs from '@/components/letter/LetterDocs.vue';
import LetterMeta from '@/components/letter/LetterMeta.vue';
import LetterRecipientTable from '@/components/letter/LetterRecipientTable.vue';
import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from '@/components/ui/accordion';
import { Button } from '@/components/ui/button';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { useFormattedDate } from '@/composables/useFormattedDate';
import { usePermissions } from '@/composables/usePermissions';
import { useRecipientTimeline } from '@/composables/useRecipientTimeline';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ArchiveLifecycleStatus, ArchiveRecord, BreadcrumbItem, StorageBox } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { ChevronLeft } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    breadcrumbItems: BreadcrumbItem[];
    archive: ArchiveRecord;
    borrowers: { id: number; name: string }[];
    boxes: StorageBox[];
}>();

const { formatDate, formatDateTime } = useFormattedDate();
const { can } = usePermissions();
const { data: timelineData, isOpen: isTimelineOpen, open: openTimeline } = useRecipientTimeline();

const letter = computed(() => props.archive.letter);
const isDisposed = computed(() => props.archive.lifecycle_status === 'disposed');

const statusLabels: Record<ArchiveLifecycleStatus, string> = {
    active: 'Aktif',
    loaned: 'Dipinjam',
    overdue: 'Terlambat',
    disposed: 'Dimusnahkan',
};

const retentionActionLabels: Record<string, string> = {
    review: 'Tinjau',
    destroy: 'Musnah',
    permanent: 'Permanen',
};

const closedAt = computed(() => {
    if (!props.archive.closed_at) {
        return '-';
    }

    const actor = props.archive.closed_by_user?.name;

    return `${formatDateTime(props.archive.closed_at)}${actor ? ` oleh ${actor}` : ''}`;
});

function goBack() {
    router.get(route('arsip.index'));
}
</script>

<template>
    <Head title="Lihat Arsip Surat" />

    <AppLayout :breadcrumbs="breadcrumbItems">
        <div class="px-4 py-6 2xl:px-12">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <Heading class="mb-0!" title="Arsip Surat" description="Detail arsip surat masuk" />
                <div class="flex items-center justify-between gap-1 text-sm sm:flex-col sm:items-end">
                    <p class="text-muted-foreground text-xs">Status Arsip</p>
                    <p>{{ statusLabels[archive.lifecycle_status] }}</p>
                </div>
            </div>

            <div class="mt-6">
                <Accordion type="single" collapsible default-value="archive">
                    <AccordionItem value="archive">
                        <AccordionTrigger class="cursor-pointer text-sm">Klasifikasi & Lokasi:</AccordionTrigger>
                        <AccordionContent>
                            <dl class="grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                                <div>
                                    <dt class="text-muted-foreground">Klasifikasi</dt>
                                    <dd>
                                        <span v-if="archive.classification_code">{{ archive.classification_code }}</span>
                                        <span v-else>-</span>
                                        <span v-if="archive.classification_name"> - {{ archive.classification_name }}</span>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">Retensi</dt>
                                    <dd>
                                        <span v-if="archive.retention_years">{{ archive.retention_years }} tahun</span>
                                        <span v-else>Belum diatur</span>
                                        <span class="text-muted-foreground"> ({{ retentionActionLabels[archive.retention_action] }})</span>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">Retensi Sampai</dt>
                                    <dd>{{ archive.retention_until ? formatDate(archive.retention_until) : 'Perlu ditinjau' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">Lokasi</dt>
                                    <dd>{{ archive.storage_box?.location?.name ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">Box</dt>
                                    <dd>{{ archive.storage_box?.code ?? '-' }}</dd>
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
                        </AccordionContent>
                    </AccordionItem>
                </Accordion>
            </div>

            <template v-if="letter">
                <div class="mt-6">
                    <Accordion type="single" collapsible>
                        <AccordionItem value="letter">
                            <AccordionTrigger class="cursor-pointer text-sm">Detail Surat:</AccordionTrigger>
                            <AccordionContent class="mb-4">
                                <LetterMeta :letter="letter" show-category />
                            </AccordionContent>
                        </AccordionItem>
                    </Accordion>
                </div>
                <LetterRecipientTable :recipients="letter.recipients ?? []" @open="openTimeline" />
                <LetterDocs :docs="letter.docs ?? []" />
                <LetterAuditTimeline :activities="letter.activities ?? []" />
            </template>

            <div v-if="!isDisposed" class="mt-8 space-y-8">
                <ArchiveStorageForm v-if="can('arsip.edit')" :archive="archive" :boxes="boxes" />
                <ArchiveLoanForm v-if="can('arsip.store')" :archive="archive" :borrowers="borrowers" />
                <ArchiveLoanHistory :archive="archive" />
                <ArchiveDisposalForm v-if="can('arsip.delete')" :archive="archive" />
            </div>
        </div>

        <DialogTimeline v-model:open-dialog="isTimelineOpen" :data="timelineData" />
    </AppLayout>
</template>
