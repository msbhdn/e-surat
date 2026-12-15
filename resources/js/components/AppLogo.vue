<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
</script>

<template>
    <div
        class="bg-background dark:bg-input/30 text-foreground flex aspect-square size-10 items-center justify-center rounded-lg border group-data-[collapsible=icon]:size-8"
    >
        <AppLogoIcon class="text-foreground size-5 fill-current" />
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold">eSurat</span>
    </div>
</template>
