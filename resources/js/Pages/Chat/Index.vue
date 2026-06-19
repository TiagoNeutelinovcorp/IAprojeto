<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import ChatSidebar from '@/Components/Chat/ChatSidebar.vue';
import ChatMessages from '@/Components/Chat/ChatMessages.vue';
import ChatInput from '@/Components/Chat/ChatInput.vue';
import {
    createConversation,
    deleteConversation,
    streamChatMessage,
} from '@/composables/useChatApi';

const props = defineProps({
    conversations: {
        type: Array,
        default: () => [],
    },
    activeConversation: {
        type: Object,
        default: null,
    },
    models: {
        type: Array,
        default: () => [],
    },
    openRouterConfigured: Boolean,
    defaultModel: String,
    defaults: {
        type: Object,
        default: () => ({
            temperature: 0.7,
            max_tokens: 1024,
        }),
    },
});

const conversationList = ref([...props.conversations]);
const activeConversation = ref(
    props.activeConversation
        ? { ...props.activeConversation, messages: [...props.activeConversation.messages] }
        : null,
);

const messageInput = ref('');
const selectedModel = ref(
    activeConversation.value?.model ??
        props.defaultModel ??
        props.models[0]?.id ??
        '',
);
const temperature = ref(
    activeConversation.value?.temperature ?? props.defaults.temperature,
);
const maxTokens = ref(
    activeConversation.value?.max_tokens ?? props.defaults.max_tokens,
);
const searchQuery = ref('');
const showSettings = ref(false);
const isStreaming = ref(false);
const streamingContent = ref('');
const errorMessage = ref('');

const messages = computed(() => activeConversation.value?.messages ?? []);

const ensureConversation = async () => {
    if (activeConversation.value?.id) {
        return activeConversation.value;
    }

    const conversation = await createConversation({
        model: selectedModel.value,
        temperature: temperature.value,
        maxTokens: maxTokens.value,
    });

    activeConversation.value = {
        ...conversation,
        messages: [],
    };

    conversationList.value = [
        {
            id: conversation.id,
            title: conversation.title,
            model: conversation.model,
            messages_count: 0,
            updated_at: conversation.updated_at,
        },
        ...conversationList.value,
    ];

    return activeConversation.value;
};

const handleNewConversation = () => {
    activeConversation.value = null;
    messageInput.value = '';
    errorMessage.value = '';
    streamingContent.value = '';
};

const handleSelectConversation = async (conversationId) => {
    if (isStreaming.value) {
        return;
    }

    const conversation = conversationList.value.find(
        (item) => item.id === conversationId,
    );

    if (!conversation) {
        return;
    }

    const response = await fetch(
        route('chat.conversations.show', conversationId),
        {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        },
    );

    if (!response.ok) {
        errorMessage.value = 'Não foi possível carregar a conversa.';
        return;
    }

    const data = await response.json();

    activeConversation.value = data.conversation;
    selectedModel.value = data.conversation.model ?? selectedModel.value;
    temperature.value = data.conversation.temperature ?? temperature.value;
    maxTokens.value = data.conversation.max_tokens ?? maxTokens.value;
    errorMessage.value = '';
};

const handleDeleteConversation = async (conversationId) => {
    if (isStreaming.value) {
        return;
    }

    try {
        await deleteConversation(conversationId);
        conversationList.value = conversationList.value.filter(
            (conversation) => conversation.id !== conversationId,
        );

        if (activeConversation.value?.id === conversationId) {
            handleNewConversation();
        }
    } catch (error) {
        errorMessage.value = error.message;
    }
};

const updateConversationInList = (conversation) => {
    const index = conversationList.value.findIndex(
        (item) => item.id === conversation.id,
    );

    const listItem = {
        id: conversation.id,
        title: conversation.title,
        model: conversation.model,
        messages_count: activeConversation.value?.messages.length ?? 0,
        updated_at: new Date().toISOString(),
    };

    if (index === -1) {
        conversationList.value = [listItem, ...conversationList.value];
        return;
    }

    conversationList.value[index] = {
        ...conversationList.value[index],
        ...listItem,
    };

    conversationList.value = [...conversationList.value].sort(
        (a, b) => new Date(b.updated_at) - new Date(a.updated_at),
    );
};

const handleSubmit = async () => {
    const content = messageInput.value.trim();

    if (!content || isStreaming.value || !props.openRouterConfigured) {
        return;
    }

    errorMessage.value = '';
    isStreaming.value = true;
    streamingContent.value = '';

    try {
        const conversation = await ensureConversation();
        const outgoing = content;
        messageInput.value = '';

        await streamChatMessage({
            conversationId: conversation.id,
            content: outgoing,
            model: selectedModel.value,
            temperature: temperature.value,
            maxTokens: maxTokens.value,
            onStart: (payload) => {
                if (!activeConversation.value) {
                    return;
                }

                activeConversation.value.title =
                    payload.conversation.title ??
                    activeConversation.value.title;
                activeConversation.value.model = payload.conversation.model;
                activeConversation.value.temperature =
                    payload.conversation.temperature;
                activeConversation.value.max_tokens =
                    payload.conversation.max_tokens;

                activeConversation.value.messages.push(payload.user_message);
                updateConversationInList(payload.conversation);
            },
            onChunk: (chunk) => {
                streamingContent.value += chunk;
            },
            onDone: (payload) => {
                if (activeConversation.value) {
                    activeConversation.value.messages.push(
                        payload.assistant_message,
                    );
                }

                streamingContent.value = '';
                isStreaming.value = false;
            },
            onError: (message) => {
                errorMessage.value = message;
                streamingContent.value = '';
                isStreaming.value = false;
            },
        });
    } catch (error) {
        errorMessage.value = error.message;
        isStreaming.value = false;
        streamingContent.value = '';
    }
};
</script>

<template>
    <Head title="Chat" />

    <div class="flex h-screen bg-background">
        <ChatSidebar
            :conversations="conversationList"
            :active-conversation-id="activeConversation?.id ?? null"
            :search-query="searchQuery"
            @new-conversation="handleNewConversation"
            @select-conversation="handleSelectConversation"
            @delete-conversation="handleDeleteConversation"
            @update:search-query="searchQuery = $event"
        />

        <div class="flex min-w-0 flex-1 flex-col">
            <header
                class="flex items-center justify-between border-b border-border px-6 py-4"
            >
                <div>
                    <h2 class="text-lg font-semibold">
                        {{
                            activeConversation?.title ?? 'Nova conversa'
                        }}
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{
                            selectedModel
                                ? `Modelo: ${selectedModel}`
                                : 'Seleccione um modelo'
                        }}
                    </p>
                </div>
            </header>

            <ChatMessages
                :messages="messages"
                :streaming-content="streamingContent"
                :is-streaming="isStreaming"
            />

            <ChatInput
                v-model="messageInput"
                v-model:selected-model="selectedModel"
                v-model:temperature="temperature"
                v-model:max-tokens="maxTokens"
                v-model:show-settings="showSettings"
                :models="models"
                :disabled="isStreaming"
                :open-router-configured="openRouterConfigured"
                :error-message="errorMessage"
                @submit="handleSubmit"
            />
        </div>
    </div>
</template>
