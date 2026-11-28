<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { StorageLocation } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Loader2, Save } from '@lucide/vue';
import { computed, watch } from 'vue';

const props = defineProps<{
    open: boolean;
    location?: StorageLocation | null;
}>();

const emit = defineEmits<{
    'update:open': [open: boolean];
}>();

const isOpen = computed({
    get: () => props.open,
    set: (value: boolean) => emit('update:open', value),
});

const form = useForm({ name: '' });

watch(
    () => props.open,
    (open) => {
        if (open) {
            form.name = props.location?.name ?? '';
            form.clearErrors();
        }
    },
);

function close() {
    emit('update:open', false);
}

function submit() {
    if (props.location) {
        form.patch(route('arsip.locations.update', props.location.id), { preserveScroll: true, onSuccess: close });
    } else {
        form.post(route('arsip.locations.store'), { preserveScroll: true, onSuccess: close });
    }
}
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogContent>
            <form class="space-y-6" @submit.prevent="submit">
                <DialogHeader class="space-y-3">
                    <DialogTitle>{{ location ? 'Edit Lokasi Penyimpanan' : 'Tambah Lokasi Penyimpanan' }}</DialogTitle>
                    <DialogDescription>
                        {{
                            location
                                ? 'Perbarui nama lokasi penyimpanan arsip.'
                                : 'Buat lokasi penyimpanan arsip baru, misalnya Ruang Arsip Lantai 2.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="location-name">Nama Lokasi</Label>
                    <Input id="location-name" v-model="form.name" autocomplete="off" placeholder="Contoh: Ruang Arsip Lantai 2" />
                    <InputError :message="form.errors.name" />
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary" @click="close">Batal</Button>
                    </DialogClose>

                    <Button type="submit" :disabled="form.processing">
                        <Loader2 v-if="form.processing" class="size-4 animate-spin" />
                        <Save v-else class="size-4" />
                        Simpan
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
