<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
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
import { cn } from '@/lib/utils';
import type { ArchiveRecord, StorageBox } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Archive, Loader2 } from '@lucide/vue';
import { Check, ChevronDown } from '@lucide/vue';
import { computed, watch } from 'vue';

const props = defineProps<{
    open: boolean;
    archive: ArchiveRecord | null;
    boxes: StorageBox[];
}>();

const emit = defineEmits<{
    'update:open': [open: boolean];
}>();

const isOpen = computed({
    get: () => props.open,
    set: (value: boolean) => emit('update:open', value),
});

const form = useForm({ storage_box_id: '' });

const letterId = computed(() => props.archive?.letter?.letter_id);

const archiveError = computed(() => (form.errors as Record<string, string | undefined>).archive);

const selectedBox = computed<StorageBox | null>({
    get: () => props.boxes.find((box) => String(box.id) === form.storage_box_id) ?? null,
    set: (box: StorageBox | null | undefined) => {
        form.storage_box_id = box ? String(box.id) : '';
    },
});

watch(
    () => props.open,
    (open) => {
        if (open) {
            form.storage_box_id = '';
            form.clearErrors();
        }
    },
);

function close() {
    emit('update:open', false);
}

function boxLabel(box: StorageBox): string {
    return box.location?.name ? `${box.location.name} | ${box.code}` : box.code;
}

function submit() {
    if (!letterId.value) {
        return;
    }

    form.patch(route('arsip.metadata.update', letterId.value), {
        preserveScroll: true,
        onSuccess: close,
    });
}
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Tempatkan Arsip</DialogTitle>
                <DialogDescription>Pilih box penyimpanan untuk arsip {{ archive?.letter?.agenda ?? '' }}</DialogDescription>
            </DialogHeader>
            <form class="space-y-6" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="place-storage-box">Box Penyimpanan</Label>
                    <Combobox v-model="selectedBox" by="id">
                        <ComboboxAnchor as-child>
                            <ComboboxTrigger as-child>
                                <Button
                                    id="place-storage-box"
                                    type="button"
                                    variant="outline"
                                    :class="cn('w-full justify-between font-normal', !selectedBox && 'text-muted-foreground')"
                                >
                                    {{ selectedBox ? boxLabel(selectedBox) : 'Pilih box' }}
                                    <ChevronDown class="text-muted-foreground" />
                                </Button>
                            </ComboboxTrigger>
                        </ComboboxAnchor>
                        <ComboboxList align="start" class="w-(--reka-combobox-trigger-width) min-w-(--reka-combobox-trigger-width)">
                            <ComboboxInput id="search-storage-box" placeholder="Cari box..." />
                            <ComboboxViewport class="max-h-65 w-full min-w-(--reka-combobox-trigger-width) p-1">
                                <ComboboxEmpty>Box tidak ditemukan.</ComboboxEmpty>
                                <ComboboxItem v-for="box in boxes" :key="box.id" :value="box">
                                    {{ boxLabel(box) }}
                                    <ComboboxItemIndicator>
                                        <Check />
                                    </ComboboxItemIndicator>
                                </ComboboxItem>
                            </ComboboxViewport>
                        </ComboboxList>
                    </Combobox>
                    <InputError :message="form.errors.storage_box_id" />
                    <InputError :message="archiveError" />
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary" @click="close">Batal</Button>
                    </DialogClose>

                    <Button type="submit" :disabled="form.processing">
                        <Loader2 v-if="form.processing" class="size-4 animate-spin" />
                        <Archive v-else class="size-4" />
                        Simpan
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
