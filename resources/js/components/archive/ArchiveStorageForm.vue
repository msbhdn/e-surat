<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectGroup, SelectItem, SelectLabel, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { ArchiveRecord, StorageBox } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Loader2, Save } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    archive: ArchiveRecord;
    boxes: StorageBox[];
}>();

// reka-ui forbids empty-string item values; this sentinel maps to null (no box) on submit.
const NO_BOX = 'none';

const letterId = computed(() => props.archive.letter?.letter_id);

const form = useForm({
    storage_box_id: props.archive.storage_box_id ? String(props.archive.storage_box_id) : NO_BOX,
});

const archiveError = computed(() => (form.errors as Record<string, string | undefined>).archive);

const boxGroups = computed(() => {
    const groups = new Map<number, { name: string; boxes: StorageBox[] }>();

    for (const box of props.boxes) {
        const group = groups.get(box.storage_location_id) ?? { name: box.location?.name ?? '-', boxes: [] };
        group.boxes.push(box);
        groups.set(box.storage_location_id, group);
    }

    return [...groups.values()].sort((a, b) => a.name.localeCompare(b.name, 'id'));
});

function submit() {
    if (!letterId.value) {
        return;
    }

    form.transform((data) => ({ storage_box_id: data.storage_box_id === NO_BOX ? null : Number(data.storage_box_id) })).patch(
        route('arsip.metadata.update', letterId.value),
        { preserveScroll: true },
    );
}
</script>

<template>
    <section class="space-y-4">
        <div>
            <h2 class="text-sm font-medium">Lokasi Penyimpanan</h2>
            <p class="text-muted-foreground text-sm">Pilih box penyimpanan arsip, atau tanpa box bila belum tersedia.</p>
        </div>

        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="storage_box_id">Box Penyimpanan</Label>
                <Select v-model="form.storage_box_id">
                    <SelectTrigger id="storage_box_id" class="w-full">
                        <SelectValue placeholder="Pilih box" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem :value="NO_BOX">Tanpa box</SelectItem>
                        <SelectGroup v-for="group in boxGroups" :key="group.name">
                            <SelectLabel>{{ group.name }}</SelectLabel>
                            <SelectItem v-for="box in group.boxes" :key="box.id" :value="String(box.id)">
                                {{ box.code }}
                            </SelectItem>
                        </SelectGroup>
                    </SelectContent>
                </Select>
                <InputError :message="form.errors.storage_box_id" />
            </div>

            <InputError :message="archiveError" class="sm:col-span-2" />

            <div class="sm:col-span-2">
                <Button type="submit" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="size-4 animate-spin" />
                    <Save v-else class="size-4" />
                    Simpan Lokasi
                </Button>
            </div>
        </form>
    </section>
</template>
