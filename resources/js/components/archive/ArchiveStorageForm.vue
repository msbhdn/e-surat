<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Combobox,
    ComboboxAnchor,
    ComboboxEmpty,
    ComboboxGroup,
    ComboboxInput,
    ComboboxItem,
    ComboboxItemIndicator,
    ComboboxList,
    ComboboxTrigger,
    ComboboxViewport,
} from '@/components/ui/combobox';
import type { ArchiveRecord, StorageBox } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Check, ChevronDown, Loader2, Save } from '@lucide/vue';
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

const selectedBoxLabel = computed(() => {
    if (form.storage_box_id === NO_BOX) {
        return 'Tanpa box';
    }

    const box = props.boxes.find((item) => String(item.id) === form.storage_box_id);

    return box ? box.code : 'Pilih box';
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
        <HeadingSmall title="Lokasi Penyimpanan" description="Pilih box penyimpanan arsip, atau tanpa box bila belum tersedia." />

        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="storage_box_id">Box Penyimpanan</Label>
                <Combobox v-model="form.storage_box_id">
                    <ComboboxAnchor as-child>
                        <ComboboxTrigger as-child>
                            <Button id="storage_box_id" type="button" variant="outline" class="w-full justify-between font-normal">
                                {{ selectedBoxLabel }}
                                <ChevronDown class="text-muted-foreground" />
                            </Button>
                        </ComboboxTrigger>
                    </ComboboxAnchor>
                    <ComboboxList align="start" class="w-(--reka-combobox-trigger-width) min-w-(--reka-combobox-trigger-width)">
                        <ComboboxInput id="storage-box-search" placeholder="Cari box..." />
                        <ComboboxViewport class="max-h-65 w-full min-w-(--reka-combobox-trigger-width) p-1">
                            <ComboboxEmpty>Box tidak ditemukan.</ComboboxEmpty>
                            <ComboboxItem :value="NO_BOX">
                                Tanpa box
                                <ComboboxItemIndicator>
                                    <Check />
                                </ComboboxItemIndicator>
                            </ComboboxItem>
                            <ComboboxGroup v-for="group in boxGroups" :key="group.name" :heading="group.name">
                                <ComboboxItem v-for="box in group.boxes" :key="box.id" :value="String(box.id)">
                                    {{ box.code }}
                                    <ComboboxItemIndicator>
                                        <Check />
                                    </ComboboxItemIndicator>
                                </ComboboxItem>
                            </ComboboxGroup>
                        </ComboboxViewport>
                    </ComboboxList>
                </Combobox>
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
