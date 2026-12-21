<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Chart, type ChartData, type ChartOptions } from 'chart.js';
import { ensureChartsRegistered } from '@/lib/chart';

const props = withDefaults(
    defineProps<{
        type: 'line' | 'bar';
        data: ChartData;
        options?: ChartOptions;
        height?: number;
        label?: string;
    }>(),
    { height: 260, label: 'Grafik data' },
);

const canvas = ref<HTMLCanvasElement | null>(null);
let chart: Chart | null = null;

function render(): void {
    if (!canvas.value) {
        return;
    }

    ensureChartsRegistered();

    chart = new Chart(canvas.value, {
        type: props.type,
        data: props.data as never,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            ...(props.options ?? {}),
        } as never,
    });
}

onMounted(render);

watch(
    () => props.data,
    (data) => {
        if (chart) {
            chart.data = data as never;
            chart.update();
        }
    },
    { deep: true },
);

onBeforeUnmount(() => {
    chart?.destroy();
    chart = null;
});
</script>

<template>
    <div class="relative w-full" :style="{ height: `${height}px` }">
        <canvas ref="canvas" role="img" :aria-label="label"></canvas>
    </div>
</template>
