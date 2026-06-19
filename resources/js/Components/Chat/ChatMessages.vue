<script setup>
import { nextTick, ref, watch } from 'vue';
import Badge from '@/Components/ui/Badge.vue';
import { Bot, User } from 'lucide-vue-next';

const props = defineProps({
    messages: {
        type: Array,
        default: () => [],
    },
    streamingContent: {
        type: String,
        default: '',
    },
    isStreaming: Boolean,
});

const container = ref(null);

const scrollToBottom = async () => {
    await nextTick();

    if (container.value) {
        container.value.scrollTop = container.value.scrollHeight;
    }
};

watch(
    () => [props.messages.length, props.streamingContent, props.isStreaming],
    () => scrollToBottom(),
    { deep: true },
);
</script>

<template>
    <div ref="container" class="flex-1 overflow-y-auto px-4 py-6">
        <div
            v-if="messages.length === 0 && !isStreaming"
            class="flex h-full flex-col items-center justify-center text-center"
        >
            <Bot class="mb-4 h-12 w-12 text-muted-foreground" />
            <h2 class="text-xl font-semibold">Como posso ajudar?</h2>
            <p class="mt-2 max-w-md text-sm text-muted-foreground">
                Escolha um modelo, escreva a sua mensagem e comece uma nova
                conversa com IA.
            </p>
        </div>

        <div v-else class="mx-auto flex max-w-3xl flex-col gap-4">
            <div
                v-for="message in messages"
                :key="message.id ?? `${message.role}-${message.created_at}`"
                class="flex gap-3"
                :class="message.role === 'user' ? 'justify-end' : 'justify-start'"
            >
                <div
                    v-if="message.role === 'assistant'"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground"
                >
                    <Bot class="h-4 w-4" />
                </div>

                <div
                    class="max-w-[85%] rounded-2xl px-4 py-3 text-sm leading-relaxed"
                    :class="
                        message.role === 'user'
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-muted text-foreground'
                    "
                >
                    <p class="whitespace-pre-wrap">{{ message.content }}</p>
                    <div
                        v-if="message.role === 'assistant' && message.model"
                        class="mt-2"
                    >
                        <Badge variant="outline">{{ message.model }}</Badge>
                    </div>
                </div>

                <div
                    v-if="message.role === 'user'"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-secondary text-secondary-foreground"
                >
                    <User class="h-4 w-4" />
                </div>
            </div>

            <div v-if="isStreaming" class="flex gap-3">
                <div
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground"
                >
                    <Bot class="h-4 w-4" />
                </div>

                <div class="max-w-[85%] rounded-2xl bg-muted px-4 py-3 text-sm">
                    <p class="whitespace-pre-wrap">
                        {{ streamingContent }}
                        <span class="inline-block animate-pulse">▍</span>
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
