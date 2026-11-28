<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { cn } from '@/lib/utils';
import type { DateValue } from '@internationalized/date';
import { DateFormatter, getLocalTimeZone, parseDate } from '@internationalized/date';
import { Calendar as CalendarIcon } from '@lucide/vue';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: string | null;
        placeholder?: string;
        id?: string;
        minValue?: DateValue;
        maxValue?: DateValue;
        disabled?: boolean;
    }>(),
    {
        placeholder: 'Pilih tanggal',
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string | null];
}>();

const df = new DateFormatter('id-ID', { dateStyle: 'long' });

const calendarValue = computed<DateValue | undefined>({
    get: () => {
        if (!props.modelValue) {
            return undefined;
        }

        try {
            return parseDate(props.modelValue);
        } catch {
            return undefined;
        }
    },
    set: (value) => emit('update:modelValue', value ? value.toString() : null),
});
</script>

<template>
    <Popover>
        <PopoverTrigger as-child>
            <Button
                :id="id"
                type="button"
                variant="outline"
                :disabled="disabled"
                :class="cn('w-full justify-start text-left font-normal', !calendarValue && 'text-muted-foreground')"
            >
                <CalendarIcon class="h-4 w-4" />
                {{ calendarValue ? df.format(calendarValue.toDate(getLocalTimeZone())) : placeholder }}
            </Button>
        </PopoverTrigger>
        <PopoverContent class="w-auto p-0">
            <Calendar v-model="calendarValue" initial-focus :min-value="minValue" :max-value="maxValue" />
        </PopoverContent>
    </Popover>
</template>
