<script setup lang="ts">
import DatePicker from '@/components/DatePicker.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { ArchiveRecord } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { getLocalTimeZone, today } from '@internationalized/date';
import { Loader2, Plus } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    archive: ArchiveRecord;
    borrowers: { id: number; name: string }[];
}>();

const letterId = computed(() => props.archive.letter?.letter_id);

const form = useForm({
    borrower_id: '',
    due_at: null as string | null,
    purpose: '',
});

const archiveError = computed(() => (form.errors as Record<string, string | undefined>).archive);

function submit() {
    if (!letterId.value) {
        return;
    }

    form.post(route('arsip.loan.store', letterId.value), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <section class="space-y-4">
        <div>
            <h2 class="text-sm font-medium">Pinjamkan Arsip</h2>
            <p class="text-muted-foreground text-sm">Catat peminjaman fisik arsip kepada pengguna aktif.</p>
        </div>

        <form class="grid gap-4 sm:grid-cols-3" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="borrower_id">Peminjam</Label>
                <Select v-model="form.borrower_id">
                    <SelectTrigger id="borrower_id" class="w-full">
                        <SelectValue placeholder="Pilih peminjam" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="user in borrowers" :key="user.id" :value="String(user.id)">
                            {{ user.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="form.errors.borrower_id" />
            </div>

            <div class="grid gap-2">
                <Label for="due_at">Jatuh Tempo</Label>
                <DatePicker id="due_at" v-model="form.due_at" :min-value="today(getLocalTimeZone())" />
                <InputError :message="form.errors.due_at" />
            </div>

            <div class="grid gap-2">
                <Label for="purpose">Keperluan</Label>
                <Input id="purpose" v-model="form.purpose" autocomplete="off" placeholder="Opsional" />
                <InputError :message="form.errors.purpose" />
            </div>

            <InputError :message="archiveError" class="sm:col-span-3" />

            <div class="sm:col-span-3">
                <Button type="submit" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="size-4 animate-spin" />
                    <Plus v-else class="size-4" />
                    Catat Peminjaman
                </Button>
            </div>
        </form>
    </section>
</template>
