<script setup>
import { cn } from '@/lib/utils';

defineProps({
    id: String,
    disabled: Boolean,
    modelValue: [String, Number],
});

defineEmits(['update:modelValue']);
</script>

<template>
    <select
        :id="id"
        :disabled="disabled"
        :value="modelValue"
        :class="
            cn(
                'flex h-10 w-full items-center justify-between rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50',
                $attrs.class,
            )
        "
        @change="$emit('update:modelValue', $event.target.value)"
    >
        <slot />
    </select>
</template>
