import { watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';

/** Turns server flash messages (success / error / info) into PrimeVue toasts. */
export function useFlash() {
    const page = usePage();
    const toast = useToast();

    watch(
        () => page.props.flash,
        (flash) => {
            if (!flash) return;
            const map = {
                success: { severity: 'success', summary: 'Done', life: 4000 },
                error: { severity: 'error', summary: 'Something went wrong', life: 7000 },
                info: { severity: 'info', summary: 'Heads up', life: 5000 },
            };
            Object.entries(map).forEach(([key, base]) => {
                if (flash[key]) toast.add({ ...base, detail: flash[key] });
            });
        },
        { immediate: true, deep: true },
    );
}
