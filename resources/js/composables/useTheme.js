import { onMounted, onUnmounted, ref } from 'vue';

const STORAGE_KEY = 'theme';

function getSystemDark() {
    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

function resolveDark(theme) {
    if (theme === 'dark') {
        return true;
    }

    if (theme === 'light') {
        return false;
    }

    return getSystemDark();
}

function applyTheme(theme) {
    document.documentElement.classList.toggle('dark', resolveDark(theme));
}

function getStoredTheme() {
    const stored = localStorage.getItem(STORAGE_KEY);

    if (stored === 'dark' || stored === 'light') {
        return stored;
    }

    return getSystemDark() ? 'dark' : 'light';
}

export function useTheme() {
    const theme = ref(
        typeof document !== 'undefined' && document.documentElement.classList.contains('dark')
            ? 'dark'
            : 'light',
    );

    let mediaQuery = null;

    const onSystemChange = () => {
        const stored = localStorage.getItem(STORAGE_KEY);

        if (!stored) {
            theme.value = getSystemDark() ? 'dark' : 'light';
            applyTheme(theme.value);
        }
    };

    onMounted(() => {
        theme.value = getStoredTheme();
        applyTheme(theme.value);

        mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        mediaQuery.addEventListener('change', onSystemChange);
    });

    onUnmounted(() => {
        mediaQuery?.removeEventListener('change', onSystemChange);
    });

    const setTheme = (value) => {
        theme.value = value;
        localStorage.setItem(STORAGE_KEY, value);
        applyTheme(value);
    };

    const toggle = () => {
        setTheme(theme.value === 'dark' ? 'light' : 'dark');
    };

    return {
        theme,
        isDarkMode: theme,
        setTheme,
        toggle,
    };
}
