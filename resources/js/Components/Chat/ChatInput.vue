<script setup>
import { computed, ref } from 'vue';
import Button from '@/Components/ui/Button.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';
import Select from '@/Components/ui/Select.vue';
import Textarea from '@/Components/ui/Textarea.vue';
import { AlertCircle, Send, Settings2 } from 'lucide-vue-next';

const props = defineProps({
    modelValue: String,
    selectedModel: String,
    models: {
        type: Array,
        default: () => [],
    },
    temperature: Number,
    maxTokens: Number,
    disabled: Boolean,
    openRouterConfigured: Boolean,
    errorMessage: String,
    showSettings: Boolean,
});

const emit = defineEmits([
    'update:modelValue',
    'update:selectedModel',
    'update:temperature',
    'update:maxTokens',
    'update:showSettings',
    'submit',
]);

const modelFilter = ref('');

const filteredModels = computed(() => {
    const query = modelFilter.value.trim().toLowerCase();

    if (!query) {
        return props.models;
    }

    return props.models.filter((model) => {
        const name = (model.name ?? model.id).toLowerCase();
        const id = model.id.toLowerCase();

        return name.includes(query) || id.includes(query);
    });
});

const canSubmit = computed(() => {
    return (
        props.openRouterConfigured &&
        !props.disabled &&
        props.modelValue.trim().length > 0 &&
        props.selectedModel
    );
});

const onSubmit = () => {
    if (!canSubmit.value) {
        return;
    }

    emit('submit');
};

const onKeydown = (event) => {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        onSubmit();
    }
};
</script>

<template>
    <div class="border-t border-border bg-background p-4">
        <div
            v-if="!openRouterConfigured"
            class="mb-4 flex items-start gap-3 rounded-lg border border-destructive/30 bg-destructive/5 p-4 text-sm text-destructive"
        >
            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
            <div>
                <p class="font-medium">OpenRouter não configurado</p>
                <p class="mt-1 text-destructive/80">
                    Configure a variável
                    <code class="rounded bg-destructive/10 px-1">OPENROUTER_API_KEY</code>
                    no ficheiro <code class="rounded bg-destructive/10 px-1">.env</code>
                    para enviar mensagens.
                </p>
            </div>
        </div>

        <div
            v-if="errorMessage"
            class="mb-4 flex items-start gap-3 rounded-lg border border-destructive/30 bg-destructive/5 p-4 text-sm text-destructive"
        >
            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
            <p>{{ errorMessage }}</p>
        </div>

        <div
            v-if="showSettings"
            class="mb-4 grid gap-4 rounded-lg border border-border bg-card p-4 md:grid-cols-3"
        >
            <div class="space-y-2 md:col-span-3">
                <Label for="model_filter">Filtrar modelos</Label>
                <Input
                    id="model_filter"
                    v-model="modelFilter"
                    placeholder="Pesquisar por nome do modelo..."
                    :disabled="disabled"
                />
            </div>

            <div class="space-y-2">
                <Label for="model">Modelo</Label>
                <Select
                    id="model"
                    :model-value="selectedModel"
                    :disabled="disabled || !openRouterConfigured"
                    @update:model-value="emit('update:selectedModel', $event)"
                >
                    <option value="" disabled>Seleccionar modelo</option>
                    <option
                        v-for="model in filteredModels"
                        :key="model.id"
                        :value="model.id"
                    >
                        {{ model.name }}
                    </option>
                </Select>
            </div>

            <div class="space-y-2">
                <Label for="temperature">
                    Temperature ({{ temperature }})
                </Label>
                <input
                    id="temperature"
                    type="range"
                    min="0"
                    max="2"
                    step="0.1"
                    :value="temperature"
                    :disabled="disabled"
                    class="w-full"
                    @input="
                        emit(
                            'update:temperature',
                            Number($event.target.value),
                        )
                    "
                />
            </div>

            <div class="space-y-2">
                <Label for="max_tokens">Max tokens</Label>
                <Input
                    id="max_tokens"
                    type="number"
                    min="1"
                    max="32000"
                    :model-value="String(maxTokens)"
                    :disabled="disabled"
                    @update:model-value="
                        emit('update:maxTokens', Number($event))
                    "
                />
            </div>
        </div>

        <div class="mx-auto flex max-w-3xl items-end gap-3">
            <Button
                variant="outline"
                size="icon"
                :disabled="disabled"
                @click="emit('update:showSettings', !showSettings)"
            >
                <Settings2 class="h-4 w-4" />
            </Button>

            <div class="flex-1">
                <Textarea
                    :model-value="modelValue"
                    :disabled="disabled || !openRouterConfigured"
                    placeholder="Escreva a sua mensagem..."
                    rows="3"
                    class="resize-none"
                    @update:model-value="emit('update:modelValue', $event)"
                    @keydown="onKeydown"
                />
            </div>

            <Button
                :disabled="!canSubmit"
                size="icon"
                class="shrink-0"
                @click="onSubmit"
            >
                <Send class="h-4 w-4" />
            </Button>
        </div>
    </div>
</template>
