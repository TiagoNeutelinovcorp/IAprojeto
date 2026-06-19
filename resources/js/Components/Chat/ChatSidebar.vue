<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import Input from '@/Components/ui/Input.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { MessageSquarePlus, Search, Trash2 } from 'lucide-vue-next';

const props = defineProps({
    conversations: {
        type: Array,
        default: () => [],
    },
    activeConversationId: {
        type: [Number, null],
        default: null,
    },
    searchQuery: {
        type: String,
        default: '',
    },
});

const emit = defineEmits([
    'new-conversation',
    'select-conversation',
    'delete-conversation',
    'update:searchQuery',
]);

const filteredConversations = computed(() => {
    const query = props.searchQuery.trim().toLowerCase();

    if (!query) {
        return props.conversations;
    }

    return props.conversations.filter((conversation) =>
        conversation.title.toLowerCase().includes(query),
    );
});

const formatDate = (isoDate) => {
    return new Intl.DateTimeFormat('pt-PT', {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(isoDate));
};
</script>

<template>
    <aside
        class="flex h-full w-72 shrink-0 flex-col border-r border-border bg-card"
    >
        <div class="border-b border-border p-4">
            <div class="mb-4 flex items-center justify-between">
                <h1 class="text-lg font-semibold">Chat IA</h1>
                <div class="flex items-center gap-1">
                    <ThemeToggle />
                    <Link
                        :href="route('profile.edit')"
                        class="px-2 text-xs text-muted-foreground hover:text-foreground"
                    >
                        Perfil
                    </Link>
                </div>
            </div>

            <Button class="w-full" @click="emit('new-conversation')">
                <MessageSquarePlus class="mr-2 h-4 w-4" />
                Nova conversa
            </Button>
        </div>

        <div class="border-b border-border p-4">
            <div class="relative">
                <Search
                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    :model-value="searchQuery"
                    class="pl-9"
                    placeholder="Pesquisar conversas..."
                    @update:model-value="emit('update:searchQuery', $event)"
                />
            </div>
        </div>

        <div class="flex-1 overflow-y-auto p-2">
            <button
                v-for="conversation in filteredConversations"
                :key="conversation.id"
                type="button"
                class="group mb-1 flex w-full items-start justify-between rounded-lg px-3 py-2 text-left transition-colors hover:bg-accent"
                :class="{
                    'bg-accent': conversation.id === activeConversationId,
                }"
                @click="emit('select-conversation', conversation.id)"
            >
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium">
                        {{ conversation.title }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ formatDate(conversation.updated_at) }}
                    </p>
                </div>

                <button
                    type="button"
                    class="ml-2 hidden rounded p-1 text-muted-foreground hover:bg-destructive/10 hover:text-destructive group-hover:block"
                    @click.stop="emit('delete-conversation', conversation.id)"
                >
                    <Trash2 class="h-4 w-4" />
                </button>
            </button>

            <p
                v-if="filteredConversations.length === 0"
                class="px-3 py-6 text-center text-sm text-muted-foreground"
            >
                Nenhuma conversa encontrada.
            </p>
        </div>
    </aside>
</template>
