import { ref } from 'vue';

export interface Toast {
    id: number;
    type: 'success' | 'error' | 'info';
    message: string;
}

const toasts = ref<Toast[]>([]);
let nextId = 1;

function dismiss(id: number): void {
    toasts.value = toasts.value.filter((toast) => toast.id !== id);
}

function push(type: Toast['type'], message: string): void {
    const id = nextId++;
    toasts.value.push({ id, type, message });

    window.setTimeout(() => dismiss(id), 4500);
}

export function useToast() {
    return {
        success: (message: string) => push('success', message),
        error: (message: string) => push('error', message),
        info: (message: string) => push('info', message),
        dismiss,
    };
}

export function useToastState() {
    return toasts;
}
