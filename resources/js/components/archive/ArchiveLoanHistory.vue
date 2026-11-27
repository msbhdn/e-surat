<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { ScrollArea, ScrollBar } from '@/components/ui/scroll-area';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useFormattedDate } from '@/composables/useFormattedDate';
import { usePermissions } from '@/composables/usePermissions';
import type { ArchiveLoan, ArchiveRecord } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Undo2 } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    archive: ArchiveRecord;
}>();

const { formatDate, formatDateTime } = useFormattedDate();
const { can } = usePermissions();

const form = useForm({});
const archiveError = computed(() => (form.errors as Record<string, string | undefined>).archive);

function loanState(loan: ArchiveLoan): string {
    if (loan.returned_at) {
        return 'Kembali';
    }

    return loan.due_at < new Date().toLocaleDateString('en-CA') ? 'Terlambat' : 'Dipinjam';
}

function returnLoan(loan: ArchiveLoan) {
    const letterId = props.archive.letter?.letter_id;

    if (!letterId) {
        return;
    }

    form.patch(route('arsip.loan.return', [letterId, loan.id]), { preserveScroll: true });
}
</script>

<template>
    <section v-if="(archive.loans ?? []).length > 0" class="space-y-4">
        <div>
            <h2 class="text-sm font-medium">Riwayat Peminjaman</h2>
            <p class="text-muted-foreground text-sm">Seluruh peminjaman dan pengembalian arsip.</p>
            <p v-if="archiveError" class="text-destructive mt-2 text-sm">{{ archiveError }}</p>
        </div>

        <ScrollArea class="rounded-lg border">
            <Table>
                <TableHeader class="bg-muted/30">
                    <TableRow class="hover:bg-transparent">
                        <TableHead class="min-w-40">Peminjam</TableHead>
                        <TableHead class="min-w-36">Dipinjam</TableHead>
                        <TableHead class="min-w-32">Jatuh Tempo</TableHead>
                        <TableHead class="min-w-36">Dikembalikan</TableHead>
                        <TableHead class="w-28">Status</TableHead>
                        <TableHead v-if="can('arsip.update')" class="w-28">Aksi</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="loan in archive.loans" :key="loan.id">
                        <TableCell>{{ loan.borrower?.name ?? '-' }}</TableCell>
                        <TableCell>{{ formatDateTime(loan.borrowed_at) }}</TableCell>
                        <TableCell>{{ formatDate(loan.due_at) }}</TableCell>
                        <TableCell>{{ loan.returned_at ? formatDateTime(loan.returned_at) : '-' }}</TableCell>
                        <TableCell>
                            <Badge v-if="loanState(loan) === 'Kembali'" variant="secondary">Kembali</Badge>
                            <Badge v-else-if="loanState(loan) === 'Terlambat'" variant="destructive">Terlambat</Badge>
                            <Badge v-else>Dipinjam</Badge>
                        </TableCell>
                        <TableCell v-if="can('arsip.update')">
                            <Button v-if="!loan.returned_at" type="button" variant="outline" size="sm" @click="returnLoan(loan)">
                                <Undo2 class="size-4" />
                                Kembalikan
                            </Button>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
            <ScrollBar orientation="horizontal" />
        </ScrollArea>
    </section>
</template>
