<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ArchiveRecord } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Loader2, Save } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    archive: ArchiveRecord;
}>();

const letterId = computed(() => props.archive.letter?.letter_id);

const form = useForm({
    storage_location: props.archive.storage_location ?? '',
    box_number: props.archive.box_number ?? '',
});

const archiveError = computed(() => (form.errors as Record<string, string | undefined>).archive);

function submit() {
    if (!letterId.value) {
        return;
    }

    form.patch(route('arsip.metadata.update', letterId.value), {
        preserveScroll: true,
    });
}
</script>

<template>
    <section class="space-y-4">
        <div>
            <h2 class="text-sm font-medium">Metadata Penyimpanan</h2>
            <p class="text-muted-foreground text-sm">Perbarui lokasi fisik dan nomor box arsip.</p>
        </div>

        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="storage_location">Lokasi Penyimpanan</Label>
                <Input id="storage_location" v-model="form.storage_location" autocomplete="off" placeholder="Contoh: Ruang Arsip Lantai 2" />
                <InputError :message="form.errors.storage_location" />
            </div>

            <div class="grid gap-2">
                <Label for="box_number">Nomor Box</Label>
                <Input id="box_number" v-model="form.box_number" autocomplete="off" placeholder="Contoh: BOX-07" />
                <InputError :message="form.errors.box_number" />
            </div>

            <InputError :message="archiveError" class="sm:col-span-2" />

            <div class="sm:col-span-2">
                <Button type="submit" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="size-4 animate-spin" />
                    <Save v-else class="size-4" />
                    Simpan Metadata
                </Button>
            </div>
        </form>
    </section>
</template>
