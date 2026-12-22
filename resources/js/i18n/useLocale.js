import { ref, watch } from 'vue';
import en from './en';
import my from './my';

export function useLocale() {
    let initial = 'en';
    try {
        initial = localStorage.getItem('jewelry-language') === 'my' ? 'my' : 'en';
    } catch {
        // Language switching also works when browser storage is unavailable.
    }

    const language = ref(initial);
    const dictionaries = { en, my };
    const tr = key => dictionaries[language.value][key] ?? en[key] ?? key;

    watch(language, value => {
        document.documentElement.lang = value;
        try {
            localStorage.setItem('jewelry-language', value);
        } catch {
            // Keep the preference in memory for this page.
        }
    }, { immediate: true });

    return { language, tr };
}
