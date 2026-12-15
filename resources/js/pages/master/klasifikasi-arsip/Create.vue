<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/AppLayout.vue';
import MasterLayout from '@/layouts/master/Layout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Loader2, Save, Undo2 } from '@lucide/vue';
import { onMounted, ref } from 'vue';

defineProps<{
    breadcrumbItems: BreadcrumbItem[];
}>();

const form = useForm({
    kode: '',
    nama: '',
    retention_years: '',
    retention_action: 'review',
});

const hasHistory = ref(false);

const goBack = () => {
    window.history.back();
};

onMounted(() => {
    hasHistory.value = window.history.length > 1;
});

const submit = () => {
    form.post(route('ref.klasifikasi.store'));
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Tambah Baru Klasifikasi Arsip" />

        <MasterLayout>
            <div class="flex flex-col space-y-6">
                <HeadingSmall title="Tambah Baru" description="Buat baru referensi klasifikasi arsip" />

                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid gap-2">
                        <Label for="kode">Kode</Label>
                        <Input id="kode" type="number" class="w-full" v-model="form.kode" autocomplete="off" placeholder="3 digit angka" />
                        <InputError class="mt-1" :message="form.errors.kode" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="nama">Nama</Label>
                        <Input id="nama" type="text" class="w-full" v-model="form.nama" autocomplete="off" placeholder="Masukkan nama klasifikasi" />
                        <InputError class="mt-1" :message="form.errors.nama" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="retention_years">Masa Retensi (tahun)</Label>
                            <Input
                                id="retention_years"
                                type="number"
                                min="1"
                                max="999"
                                class="w-full"
                                v-model="form.retention_years"
                                autocomplete="off"
                                placeholder="Kosongkan bila belum ditetapkan"
                            />
                            <InputError class="mt-1" :message="form.errors.retention_years" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="retention_action">Tindakan Retensi</Label>
                            <Select v-model="form.retention_action">
                                <SelectTrigger id="retention_action" class="w-full">
                                    <SelectValue placeholder="Pilih tindakan" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="review">Tinjau</SelectItem>
                                    <SelectItem value="destroy">Musnah</SelectItem>
                                    <SelectItem value="permanent">Permanen</SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError class="mt-1" :message="form.errors.retention_action" />
                        </div>
                    </div>

                    <div class="flex flex-col gap-4 lg:flex-row">
                        <Button type="submit" :disabled="form.processing">
                            <Loader2 v-if="form.processing" class="size-4 animate-spin" />
                            <Save v-else class="size-4" />
                            Simpan
                        </Button>
                        <Button v-if="hasHistory" type="button" variant="outline" @click="goBack">
                            <Undo2 class="size-4" />
                            Batal
                        </Button>
                    </div>
                </form>
            </div>
        </MasterLayout>
    </AppLayout>
</template>
