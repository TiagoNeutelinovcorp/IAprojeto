export async function streamChatMessage({
    conversationId,
    content,
    model,
    temperature,
    maxTokens,
    onStart,
    onChunk,
    onDone,
    onError,
}) {
    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    const response = await fetch(
        route('chat.messages.store', conversationId),
        {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'text/event-stream',
                'X-CSRF-TOKEN': csrfToken ?? '',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                content,
                model,
                temperature,
                max_tokens: maxTokens,
            }),
        },
    );

    if (!response.ok) {
        let message = 'Erro ao enviar mensagem.';

        try {
            const data = await response.json();
            message = data.message ?? message;
        } catch {
            message = (await response.text()) || message;
        }

        throw new Error(message);
    }

    const reader = response.body?.getReader();

    if (!reader) {
        throw new Error('Streaming não suportado neste navegador.');
    }

    const decoder = new TextDecoder();
    let buffer = '';

    while (true) {
        const { done, value } = await reader.read();

        if (done) {
            break;
        }

        buffer += decoder.decode(value, { stream: true });

        let boundary = buffer.indexOf('\n\n');

        while (boundary !== -1) {
            const rawEvent = buffer.slice(0, boundary).trim();
            buffer = buffer.slice(boundary + 2);

            rawEvent.split('\n').forEach((line) => {
                if (!line.startsWith('data: ')) {
                    return;
                }

                const payload = JSON.parse(line.slice(6));

                switch (payload.type) {
                    case 'start':
                        onStart?.(payload);
                        break;
                    case 'chunk':
                        onChunk?.(payload.content);
                        break;
                    case 'done':
                        onDone?.(payload);
                        break;
                    case 'error':
                        onError?.(payload.message);
                        break;
                    default:
                        break;
                }
            });

            boundary = buffer.indexOf('\n\n');
        }
    }
}

export async function createConversation({
    model,
    temperature,
    maxTokens,
}) {
    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    const response = await fetch(route('chat.conversations.store'), {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken ?? '',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({
            model,
            temperature,
            max_tokens: maxTokens,
        }),
    });

    if (!response.ok) {
        throw new Error('Não foi possível criar a conversa.');
    }

    const data = await response.json();

    return data.conversation;
}

export async function deleteConversation(conversationId) {
    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    const response = await fetch(
        route('chat.conversations.destroy', conversationId),
        {
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken ?? '',
                'X-Requested-With': 'XMLHttpRequest',
            },
        },
    );

    if (!response.ok) {
        throw new Error('Não foi possível eliminar a conversa.');
    }
}
