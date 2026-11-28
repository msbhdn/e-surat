<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { StorageBox, StorageLocation } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Loader2, Save } from '@lucide/vue';
import { computed, watch } from 'vue';

const props = defineProps<{
    open: boolean;
    locationId: number;
    locations: StorageLocation[];
    box?: StorageBox | null;
}>();

const emit = defineEmits<{
    'update:open': [open: boolean];
}>();

const isOpen = computed({
    get: () => props.open,
    set: (value: boolean) => emit('update:open', value),
});

const form = useForm({
    code: '',
    storage_location_id: '',
});

watch(
    () => props.open,
    (open) => {
        if (open) {
            form.code = props.box?.code ?? '';
            form.storage_location_id = String(props.box?.storage_location_id ?? props.locationId);
            form.clearErrors();
        }
    },
);

function close() {
    emit('update:open', false);
}

function submit() {
    if (props.box) {
        form.patch(route('arsip.boxes.update', [props.locationId, props.box.id]), { preserveScroll: true, onSuccess: close });
    } else {
        form.post(route('arsip.boxes.store', props.locationId), { preserveScroll: true, onSuccess: close });
    }
}
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogContent>
            <form class="space-y-6" @submit.prevent="submit">
                <DialogHeader class="space-y-3">
                    <DialogTitle>{{ box ? 'Edit Box Arsip' : 'Tambah Box Arsip' }}</DialogTitle>
                    <DialogDescription>
                        {{ box ? 'Perbarui kode box atau pindahkan box ke lokasi lain.' : 'Buat box atau ordner baru di lokasi ini.' }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="box-code">Kode Box</Label>
                    <Input id="box-code" v-model="form.code" autocomplete="off" placeholder="Contoh: BOX-07" />
                    <InputError :message="form.errors.code" />
                </div>

                <div v-if="box" class="grid gap-2">
                    <Label for="box-location">Lokasi</Label>
                    <Select v-model="form.storage_location_id">
                        <SelectTrigger id="box-location" class="w-full">
                            <SelectValue placeholder="Pilih lokasi" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="location in locations" :key="location.id" :value="String(location.id)">
                                {{ location.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.storage_location_id" />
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
