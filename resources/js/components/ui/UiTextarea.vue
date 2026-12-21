<script setup lang="ts">
defineOptions({ inheritAttrs: false });

const model = defineModel<string | null>();

withDefaults(defineProps<{ placeholder?: string; rows?: number }>(), { rows: 4 });
</script>

<template>
    <textarea v-model="model" :rows="rows" :placeholder="placeholder" class="field-base min-h-[96px] resize-y py-2.5" v-bind="$attrs"></textarea>
</template>
