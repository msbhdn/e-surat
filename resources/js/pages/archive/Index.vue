<script setup lang="ts">
import ArchiveRecordTable from '@/components/archive/ArchiveRecordTable.vue';
import PlaceArchiveDialog from '@/components/archive/PlaceArchiveDialog.vue';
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
import { usePermissions } from '@/composables/usePermissions';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ArchiveRecord, BreadcrumbItem, PaginatedData, StorageBox, StorageLocation } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Download, Pencil, Plus, Printer, Trash2 } from '@lucide/vue';
import { computed, shallowRef } from 'vue';
import { toast } from 'vue-sonner';

const props = defineProps<{
    breadcrumbItems: BreadcrumbItem[];
    locations: StorageLocation[];
    unplaced: PaginatedData<ArchiveRecord>;
    boxOptions: StorageBox[];
}>();

const { can } = usePermissions();

const locationDialogOpen = shallowRef(false);
const editingLocation = shallowRef<StorageLocation | null>(null);
const deleteLocationOpen = shallowRef(false);
const deleteLocationTarget = shallowRef<StorageLocation | null>(null);
const placeOpen = shallowRef(false);
const placing = shallowRef<ArchiveRecord | null>(null);

const totalBoxes = computed(() => props.locations.reduce((sum, location) => sum + (location.boxes_count ?? 0), 0));

function openCreateLocation() {
    editingLocation.value = null;
    locationDialogOpen.value = true;
}

function openEditLocation(location: StorageLocation) {
    editingLocation.value = location;
    locationDialogOpen.value = true;
}

function confirmDeleteLocation(location: StorageLocation) {
    deleteLocationTarget.value = location;
    deleteLocationOpen.value = true;
}

function deleteLocation() {
    if (!deleteLocationTarget.value) {
        return;
    }

    router.delete(route('arsip.locations.destroy', deleteLocationTarget.value.id), {
        preserveScroll: true,
        onError: (errors) => {
            toast.error(errors.storage_location ?? errors.storage_box ?? 'Gagal menghapus. Silakan periksa isi lokasi/box.');
        },
    });
}

function openRecord(record: ArchiveRecord) {
    if (!record.letter) {
        return;
    }

    router.get(route('arsip.show', record.letter.letter_id));
}

function openPlace(record: ArchiveRecord) {
    placing.value = record;
    placeOpen.value = true;
}
</script>

<template>
    <Head title="Arsip Surat" />

    <AppLayout :breadcrumbs="breadcrumbItems">
        <div class="px-4 py-6">
            <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <Heading class="mb-0!" title="Arsip Surat" description="Ringkasan lokasi penyimpanan dan arsip yang belum ditempatkan" />
                <div class="flex flex-wrap items-center gap-2">
                    <Button as-child variant="outline">
                        <Link :href="route('arsip.records')">Semua Arsip</Link>
                    </Button>
                    <Button v-if="can('arsip.store')" @click="openCreateLocation">
                        <Plus class="size-4" />
                        Tambah Lokasi
                    </Button>
                    <Button as-child variant="outline">
                        <a :href="route('arsip.export')">
                            <Download class="size-4" />
                            CSV
                        </a>
                    </Button>
                    <Button as-child variant="outline">
                        <a :href="route('arsip.print')" target="_blank" rel="noopener">
                            <Printer class="size-4" />
                            Cetak
                        </a>
                    </Button>
                </div>
            </div>

            <section v-if="locations.length === 0" class="rounded-lg border border-dashed p-6">
                <h2 class="text-sm font-medium">Belum ada lokasi penyimpanan</h2>
                <p class="text-muted-foreground mt-1 text-sm">
                    Buat lokasi penyimpanan arsip terlebih dahulu, misalnya Ruang Arsip Lantai 2, lalu tambahkan box di dalamnya.
                </p>
                <Button v-if="can('arsip.store')" class="mt-4" @click="openCreateLocation">
                    <Plus class="size-4" />
                    Tambah Lokasi
                </Button>
            </section>

            <template v-else>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-for="location in locations" :key="location.id" class="rounded-lg border p-4">
                        <div class="flex items-start justify-between gap-2">
                            <Link :href="route('arsip.locations.show', location.id)" class="font-medium hover:underline">
                                {{ location.name }}
                            </Link>
                            <div class="flex items-center gap-1">
                                <Button
                                    v-if="can('arsip.edit')"
                                    variant="ghost"
                                    size="icon"
                                    :aria-label="`Edit lokasi ${location.name}`"
                                    @click="openEditLocation(location)"
                                >
                                    <Pencil class="size-4" />
                                </Button>
                                <Button
                                    v-if="can('arsip.delete')"
                                    variant="ghost"
                                    size="icon"
                                    :aria-label="`Hapus lokasi ${location.name}`"
                                    @click="confirmDeleteLocation(location)"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                        </div>
                        <p class="text-muted-foreground mt-2 text-sm">
                            {{ location.boxes_count ?? 0 }} box · {{ location.records_count ?? 0 }} arsip
                        </p>
                        <Button as-child variant="outline" size="sm" class="mt-3">
                            <Link :href="route('arsip.locations.show', location.id)">Buka</Link>
                        </Button>
                    </div>
                </div>

                <section v-if="totalBoxes === 0" class="mt-6 rounded-lg border border-dashed p-6">
                    <h2 class="text-sm font-medium">Belum ada box penyimpanan</h2>
                    <p class="text-muted-foreground mt-1 text-sm">Tambahkan box atau ordner pada lokasi penyimpanan agar arsip dapat ditempatkan.</p>
                </section>
            </template>

            <section class="mt-8 space-y-4">
                <div>
                    <h2 class="text-sm font-medium">Arsip Belum Ditempatkan</h2>
                    <p class="text-muted-foreground text-sm">Arsip yang belum masuk ke box penyimpanan. Tempatkan agar mudah ditemukan kembali.</p>
                </div>
                <ArchiveRecordTable :archives="unplaced" :show-place-action="can('arsip.edit')" @open="openRecord" @place="openPlace" />
            </section>
        </div>

        <StorageLocationFormDialog v-model:open="locationDialogOpen" :location="editingLocation" />

        <AlertDialog v-model:open="deleteLocationOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Hapus lokasi penyimpanan?</AlertDialogTitle>
                    <AlertDialogDescription>
                        Lokasi {{ deleteLocationTarget?.name }} akan dihapus. Lokasi hanya dapat dihapus jika tidak memiliki box aktif.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Batal</AlertDialogCancel>
                    <AlertDialogAction class="bg-destructive hover:bg-destructive/90 text-white" @click="deleteLocation">Hapus</AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

        <PlaceArchiveDialog v-model:open="placeOpen" :archive="placing" :boxes="boxOptions" />
    </AppLayout>
</template>
