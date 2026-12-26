// Tiny data-loading composable: const { data, loading, error, reload } = useFetch('/student/dashboard')
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import api from './api';

export function useFetch(url, { refetchOnLocale = true } = {}) {
    const data = ref(null);
    const loading = ref(true);
    const error = ref(null);
    const { locale } = useI18n();

    async function reload() {
        loading.value = true;
        error.value = null;
        try {
            data.value = (await api.get(typeof url === 'function' ? url() : url)).data;
        } catch (e) {
            error.value = e.userMessage || 'Error';
        } finally {
            loading.value = false;
        }
    }

    reload();
    // Server-resolved bilingual fields (title, description) follow the language.
    if (refetchOnLocale) watch(locale, reload);

    return { data, loading, error, reload };
}
