<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { ArchiveRecord } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Loader2, Trash2 } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    archive: ArchiveRecord;
}>();

const letterId = computed(() => props.archive.letter?.letter_id);
const today = new Date().toLocaleDateString('en-CA');

const blockedReason = computed(() => {
    if (props.archive.retention_action === 'permanent') {
        return 'Arsip dengan retensi permanen tidak dapat dimusnahkan.';
    }

    if (!props.archive.retention_until) {
        return 'Tanggal retensi belum ditetapkan.';
    }

    if (props.archive.retention_until > today) {
        return 'Arsip belum mencapai tanggal retensi.';
    }

    if (props.archive.active_loan) {
        return 'Arsip masih dipinjam.';
    }

    return null;
});

const form = useForm({
    note: '',
});

const archiveError = computed(() => (form.errors as Record<string, string | undefined>).archive);

function submit() {
    if (!letterId.value || blockedReason.value) {
        return;
    }

    form.post(route('arsip.dispose', letterId.value), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <section class="space-y-4">
        <HeadingSmall
            title="Pemusnahan Final"
            description="Data surat, arsip, dan audit tetap tersimpan; status dimusnahkan tidak dapat dipulihkan."
        />

        <p v-if="blockedReason" class="bg-warning/10 text-warning rounded-md p-3 text-sm">{{ blockedReason }}</p>

        <form class="space-y-4" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="disposal_note">Catatan Pemusnahan</Label>
                <Textarea id="disposal_note" v-model="form.note" placeholder="Dasar dan pelaksana pemusnahan" class="dark:bg-input/30" />
                <InputError :message="form.errors.note" />
                <InputError :message="archiveError" />
            </div>

            <Button type="submit" variant="destructive" :disabled="form.processing || blockedReason !== null">
                <Loader2 v-if="form.processing" class="size-4 animate-spin" />
                <Trash2 v-else class="size-4" />
                Tandai Dimusnahkan
            </Button>
        </form>
    </section>
</template>
