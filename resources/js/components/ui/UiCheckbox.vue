<script setup lang="ts">
const model = defineModel<boolean>({ default: false });
</script>

<template>
    <label class="inline-flex cursor-pointer items-center gap-2.5 text-[13px] text-ink select-none">
        <input v-model="model" type="checkbox" class="size-4 cursor-pointer rounded-[4px] border-line bg-inset" />
        <span><slot /></span>
    </label>
</template>
