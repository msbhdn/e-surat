<script setup lang="ts">
import StorageBoxFormDialog from '@/components/archive/StorageBoxFormDialog.vue';
import StorageLocationFormDialog from '@/components/archive/StorageLocationFormDialog.vue';
import Heading from '@/components/Heading.vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { usePermissions } from '@/composables/usePermissions';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, StorageBox, StorageLocation } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Download, Pencil, Plus, Printer, Settings2, Trash2 } from '@lucide/vue';
import { computed, shallowRef } from 'vue';
import { toast } from 'vue-sonner';

const props = defineProps<{
    breadcrumbItems: BreadcrumbItem[];
    location: StorageLocation;
    locations: StorageLocation[];
}>();

const { can } = usePermissions();

const exportUrl = computed(() => `${route('arsip.export')}?storage_location_id=${props.location.id}`);
const printUrl = computed(() => `${route('arsip.print')}?storage_location_id=${props.location.id}`);

const boxDialogOpen = shallowRef(false);
const editingBox = shallowRef<StorageBox | null>(null);
const deleteBoxOpen = shallowRef(false);
const deleteBoxTarget = shallowRef<StorageBox | null>(null);
const locationDialogOpen = shallowRef(false);
const deleteLocationOpen = shallowRef(false);

const boxes = computed(() => props.location.boxes ?? []);

function openCreateBox() {
    editingBox.value = null;
    boxDialogOpen.value = true;
}

function openEditBox(box: StorageBox) {
    editingBox.value = box;
    boxDialogOpen.value = true;
}

function confirmDeleteBox(box: StorageBox) {
    deleteBoxTarget.value = box;
    deleteBoxOpen.value = true;
}

function deleteBox() {
    if (!deleteBoxTarget.value) {
        return;
    }

    router.delete(route('arsip.boxes.destroy', [props.location.id, deleteBoxTarget.value.id]), {
        preserveScroll: true,
        onError: (errors) => {
            toast.error(errors.storage_location ?? errors.storage_box ?? 'Gagal menghapus. Silakan periksa isi lokasi/box.');
        },
    });
}

function deleteLocation() {
    router.delete(route('arsip.locations.destroy', props.location.id), {
        preserveScroll: true,
        onError: (errors) => {
            toast.error(errors.storage_location ?? errors.storage_box ?? 'Gagal menghapus. Silakan periksa isi lokasi/box.');
        },
    });
}
</script>

<template>
    <Head :title="location.name" />

    <AppLayout :breadcrumbs="breadcrumbItems">
        <div class="px-4 py-6">
            <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <Heading
                    class="mb-0!"
                    :title="location.name"
                    :description="`${location.boxes_count ?? 0} box | ${location.records_count ?? 0} arsip`"
                />
                <div class="flex flex-wrap items-center gap-2">
                    <Button v-if="can('arsip.edit')" variant="outline" @click="locationDialogOpen = true">
                        <Settings2 class="size-4" />
                        Edit Lokasi
                    </Button>
                    <Button v-if="can('arsip.delete')" variant="outline" @click="deleteLocationOpen = true">
                        <Trash2 class="size-4" />
                        Hapus Lokasi
                    </Button>
                </div>
            </div>

            <div class="mb-6 flex flex-wrap items-center gap-2">
                <Button v-if="can('arsip.store') && boxes.length > 0" @click="openCreateBox">
                    <Plus class="size-4" />
                    Tambah Box
                </Button>
                <Button as-child variant="outline">
                    <a :href="exportUrl">
                        <Download class="size-4" />
                        CSV
                    </a>
                </Button>
                <Button as-child variant="outline">
                    <a :href="printUrl" target="_blank" rel="noopener">
                        <Printer class="size-4" />
                        Cetak
                    </a>
                </Button>
            </div>

            <section v-if="boxes.length === 0" class="border-warning rounded-lg border border-dashed p-6">
                <h2 class="text-sm font-medium">Belum ada box di lokasi ini</h2>
                <p class="text-muted-foreground mt-1 text-sm">Tambahkan box atau ordner agar arsip dapat ditempatkan di {{ location.name }}.</p>
                <Button v-if="can('arsip.store')" class="mt-4" @click="openCreateBox">
                    <Plus class="size-4" />
                    Tambah Box
                </Button>
            </section>

            <div v-else class="overflow-hidden rounded-lg border">
                <Table>
                    <TableHeader class="bg-muted/30">
                        <TableRow class="hover:bg-transparent">
                            <TableHead class="min-w-40">Kode Box</TableHead>
                            <TableHead class="min-w-32">Jumlah Arsip</TableHead>
                            <TableHead v-if="can('arsip.edit') || can('arsip.delete')" class="w-28">Aksi</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="box in boxes" :key="box.id">
                            <TableCell>
                                <Link :href="route('arsip.boxes.show', [location.id, box.id])" class="font-medium hover:underline">
                                    {{ box.code }}
                                </Link>
                            </TableCell>
                            <TableCell>{{ box.records_count ?? 0 }} arsip</TableCell>
                            <TableCell v-if="can('arsip.edit') || can('arsip.delete')">
                                <div class="flex items-center gap-1">
                                    <Button
                                        v-if="can('arsip.edit')"
                                        variant="ghost"
                                        size="icon"
                                        :aria-label="`Edit box ${box.code}`"
                                        @click="openEditBox(box)"
                                    >
                                        <Pencil class="size-4" />
                                    </Button>
                                    <Button
                                        v-if="can('arsip.delete')"
                                        variant="ghost"
                                        size="icon"
                                        :aria-label="`Hapus box ${box.code}`"
                                        @click="confirmDeleteBox(box)"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>
        </div>

        <StorageBoxFormDialog v-model:open="boxDialogOpen" :location-id="location.id" :locations="locations" :box="editingBox" />

        <StorageLocationFormDialog v-model:open="locationDialogOpen" :location="location" />

        <AlertDialog v-model:open="deleteBoxOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Hapus box penyimpanan?</AlertDialogTitle>
                    <AlertDialogDescription>
                        Box {{ deleteBoxTarget?.code }} akan dihapus. Box hanya dapat dihapus jika tidak memiliki arsip.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Batal</AlertDialogCancel>
                    <AlertDialogAction class="bg-destructive hover:bg-destructive/90 text-white" @click="deleteBox">Hapus</AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

        <AlertDialog v-model:open="deleteLocationOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Hapus lokasi penyimpanan?</AlertDialogTitle>
                    <AlertDialogDescription>
                        Lokasi {{ location.name }} akan dihapus. Lokasi hanya dapat dihapus jika tidak memiliki box aktif.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Batal</AlertDialogCancel>
                    <AlertDialogAction class="bg-destructive hover:bg-destructive/90 text-white" @click="deleteLocation">Hapus</AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </AppLayout>
</template>
