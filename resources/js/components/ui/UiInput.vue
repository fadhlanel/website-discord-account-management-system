<script setup lang="ts">
defineOptions({ inheritAttrs: false });

const model = defineModel<string | number | null>();

withDefaults(
    defineProps<{
        type?: string;
        placeholder?: string;
    }>(),
    { type: 'text' },
);
</script>

<template>
    <input v-model="model" :type="type" :placeholder="placeholder" class="field-base h-10" v-bind="$attrs" />
</template>
