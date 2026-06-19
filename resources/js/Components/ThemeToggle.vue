<script setup>
import Button from '@/Components/ui/Button.vue';
import { Moon, Sun } from 'lucide-vue-next';
import { useTheme } from '@/composables/useTheme';

const { theme, toggle } = useTheme();
</script>

<template>
    <Button
        variant="ghost"
        size="icon"
        type="button"
        :title="theme === 'dark' ? 'Modo claro' : 'Modo escuro'"
        :aria-label="theme === 'dark' ? 'Activar modo claro' : 'Activar modo escuro'"
        @click="toggle"
    >
        <Sun v-if="theme === 'dark'" class="h-4 w-4" />
        <Moon v-else class="h-4 w-4" />
    </Button>
</template>
