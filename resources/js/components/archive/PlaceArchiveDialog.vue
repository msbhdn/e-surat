<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { ArchiveRecord, StorageBox } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Loader2, MapPin } from '@lucide/vue';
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
    return box.location?.name ? `${box.location.name} — ${box.code}` : box.code;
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
            <form class="space-y-6" @submit.prevent="submit">
                <DialogHeader class="space-y-3">
                    <DialogTitle>Tempatkan Arsip</DialogTitle>
                    <DialogDescription>Pilih box penyimpanan untuk arsip {{ archive?.letter?.agenda ?? '' }}.</DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="place-storage-box">Box Penyimpanan</Label>
                    <Select v-model="form.storage_box_id">
                        <SelectTrigger id="place-storage-box" class="w-full">
                            <SelectValue placeholder="Pilih box" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="box in boxes" :key="box.id" :value="String(box.id)">
                                {{ boxLabel(box) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.storage_box_id" />
                    <InputError :message="archiveError" />
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary" @click="close">Batal</Button>
                    </DialogClose>

                    <Button type="submit" :disabled="form.processing">
                        <Loader2 v-if="form.processing" class="size-4 animate-spin" />
                        <MapPin v-else class="size-4" />
                        Tempatkan
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
