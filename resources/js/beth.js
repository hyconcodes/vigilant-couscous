let bethController = null;
let bethWidget = null;
let bethSelection = '';
let bethConversation = null;
let bethResumeAttempted = false;
let bethBusy = false;

const bethActionLabels = {
    explain: 'Explain',
    break_down: 'Break down',
    step_by_step: 'Step by step',
};

const escapeHtml = (value) =>
    value
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

const renderMarkdown = (text) => {
    const codeBlocks = [];
    let source = escapeHtml(text).replace(/```([a-zA-Z0-9_-]*)\n?([\s\S]*?)```/g, (_, language, code) => {
        const index = codeBlocks.push(`<pre class="ink-panel my-3 whitespace-pre-wrap"><code>${code.trim()}</code></pre>`) - 1;

        return `\u0000CODE${index}\u0000`;
    });

    source = source
        .replace(/^### (.*)$/gm, '<p class="mt-3 font-bold">$1</p>')
        .replace(/^## (.*)$/gm, '<p class="mt-3 font-bold">$1</p>')
        .replace(/^# (.*)$/gm, '<p class="mt-3 font-bold">$1</p>')
        .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
        .replace(/`([^`]+)`/g, '<code class="rounded bg-chip px-1 py-0.5 font-mono text-[0.85em]">$1</code>')
        .replace(/^\s*[-*]\s+(.*)$/gm, '<span class="mt-1 block pl-4">• $1</span>')
        .replace(/\n{2,}/g, '</p><p class="mt-2">')
        .replace(/\n/g, '<br>');

    source = `<p>${source}</p>`;

    return source.replace(/\u0000CODE(\d+)\u0000/g, (_, index) => codeBlocks[Number(index)]);
};

const bethElement = (widget, selector) => widget.querySelector(selector);

const currentContext = (widget) => ({
    buildId: bethConversation ? bethConversation.build_id : (widget.dataset.buildId || null),
    stepId: bethConversation ? bethConversation.step_id : (widget.dataset.stepId || null),
});

const setSubtitle = (widget, text = '') => {
    const subtitle = bethElement(widget, '[data-beth-subtitle]');

    if (!subtitle) {
        return;
    }

    subtitle.textContent = text || bethConversation?.title || 'Your learning companion';
};

const scrollThread = (widget) => {
    const view = bethElement(widget, '[data-beth-chat-view]');

    if (view) {
        view.scrollTop = view.scrollHeight;
    }
};

const clearThread = (widget) => {
    const thread = bethElement(widget, '[data-beth-thread]');

    if (thread) {
        thread.innerHTML = '';
    }
};

const hideError = (widget) => {
    const error = bethElement(widget, '[data-beth-error]');

    if (error) {
        error.textContent = '';
        error.classList.add('hidden');
    }
};

const showError = (widget, message) => {
    const error = bethElement(widget, '[data-beth-error]');

    if (!error) {
        return;
    }

    error.textContent = message;
    error.classList.remove('hidden');
};

const appendBubble = (widget, role, content, action = null) => {
    const thread = bethElement(widget, '[data-beth-thread]');

    if (!thread) {
        return null;
    }

    const bubble = document.createElement('div');

    if (role === 'user') {
        bubble.className = 'ml-auto max-w-[88%] rounded-control bg-brand-50 px-3 py-2 text-brand-fg';

        if (action && bethActionLabels[action]) {
            const label = document.createElement('p');
            label.className = 'text-[10px] font-semibold uppercase tracking-wide opacity-70';
            label.textContent = bethActionLabels[action];
            bubble.append(label);
        }

        const text = document.createElement('p');
        text.className = 'mt-0.5 whitespace-pre-wrap text-sm';
        text.textContent = content;
        bubble.append(text);
    } else {
        bubble.className = 'lesson max-w-[92%] rounded-control bg-chip px-3 py-2 text-sm text-fg';
        bubble.innerHTML = content === '' ? '<span class="text-muted">…</span>' : renderMarkdown(content);
    }

    thread.append(bubble);
    scrollThread(widget);

    return bubble;
};

const renderConversation = (widget, conversation, messages) => {
    bethConversation = conversation;
    bethResumeAttempted = true;

    setSubtitle(widget);
    clearThread(widget);

    messages.forEach((message) => {
        appendBubble(widget, message.role, message.content, message.action);
    });

    showChatView(widget);
    scrollThread(widget);
};

const setSelection = (widget, text) => {
    bethSelection = text.slice(0, 4000);

    const wrap = bethElement(widget, '[data-beth-selection-wrap]');
    const label = bethElement(widget, '[data-beth-selection]');

    if (!wrap || !label) {
        return;
    }

    if (bethSelection !== '') {
        label.textContent = bethSelection;
        wrap.classList.remove('hidden');
    } else {
        label.textContent = '';
        wrap.classList.add('hidden');
    }
};

const showChatView = (widget) => {
    bethElement(widget, '[data-beth-chat-view]')?.classList.remove('hidden');
    bethElement(widget, '[data-beth-history-view]')?.classList.add('hidden');
    bethElement(widget, '[data-beth-composer]')?.classList.remove('hidden');
    setSubtitle(widget);
};

const showHistoryView = (widget) => {
    bethElement(widget, '[data-beth-chat-view]')?.classList.add('hidden');
    bethElement(widget, '[data-beth-history-view]')?.classList.remove('hidden');
    bethElement(widget, '[data-beth-composer]')?.classList.add('hidden');
    setSubtitle(widget, 'Saved conversations');
};

const openBeth = (widget, focusQuestion = false, resume = false) => {
    bethWidget = widget;
    const panel = bethElement(widget, '[data-beth-panel]');
    const backdrop = bethElement(widget, '[data-beth-backdrop]');

    panel.classList.remove('hidden');
    panel.classList.add('flex');
    backdrop.classList.remove('hidden');
    document.documentElement.classList.add('overflow-hidden');

    if (resume && bethElement(widget, '[data-beth-history-open]') && !bethConversation && !bethResumeAttempted) {
        resumeLatest(widget);
    }

    if (focusQuestion) {
        bethElement(widget, '[data-beth-question]')?.focus();
    } else {
        panel.focus();
    }
};

const closeBeth = (widget) => {
    bethController?.abort();
    bethController = null;

    const panel = bethElement(widget, '[data-beth-panel]');
    const backdrop = bethElement(widget, '[data-beth-backdrop]');

    panel.classList.add('hidden');
    panel.classList.remove('flex');
    backdrop.classList.add('hidden');
    document.documentElement.classList.remove('overflow-hidden');
};

const formatDate = (value) => {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? ''
        : date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
};

const conversationsUrl = (widget, params = {}) => {
    const url = new URL(widget.dataset.conversationsUrl, window.location.origin);

    Object.entries(params).forEach(([key, value]) => {
        if (value) {
            url.searchParams.set(key, value);
        }
    });

    return url.toString();
};

const conversationUrl = (widget, id) =>
    (widget.dataset.conversationUrl || '').replace('__ID__', String(id));

const loadHistory = async (widget) => {
    bethController?.abort();
    bethController = null;
    showHistoryView(widget);

    const list = bethElement(widget, '[data-beth-history-list]');
    const loading = bethElement(widget, '[data-beth-history-loading]');
    const empty = bethElement(widget, '[data-beth-history-empty]');

    if (!list || !loading || !empty) {
        return;
    }

    list.innerHTML = '';
    empty.classList.add('hidden');
    loading.classList.remove('hidden');

    try {
        const response = await fetch(conversationsUrl(widget), {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            throw new Error('Could not load saved conversations.');
        }

        const payload = await response.json();
        const conversations = Array.isArray(payload.conversations) ? payload.conversations : [];

        conversations.forEach((conversation) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.bethConversation = String(conversation.id);
            button.className = 'w-full rounded-control border border-line bg-canvas px-3 py-2 text-left transition hover:bg-chip';

            if (bethConversation?.id === conversation.id) {
                button.classList.add('border-brand-600', 'bg-brand-50');
            }

            const title = document.createElement('span');
            title.className = 'block truncate text-sm font-semibold text-fg';
            title.textContent = conversation.title || 'Saved conversation';

            const meta = document.createElement('span');
            meta.className = 'mt-0.5 block truncate text-xs text-muted';
            meta.textContent = [conversation.step_title || conversation.build_title, formatDate(conversation.last_message_at)]
                .filter(Boolean)
                .join(' · ');

            button.append(title, meta);
            list.append(button);
        });

        empty.textContent = 'No saved conversations yet. Ask Beth something and it will appear here.';
        empty.classList.toggle('hidden', conversations.length > 0);
    } catch (error) {
        empty.textContent = error.message || 'Could not load saved conversations.';
        empty.classList.remove('hidden');
    } finally {
        loading.classList.add('hidden');
    }
};

const loadConversation = async (widget, id) => {
    bethController?.abort();
    bethController = null;
    hideError(widget);

    try {
        const response = await fetch(conversationUrl(widget, id), {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            throw new Error('That conversation could not be opened.');
        }

        const payload = await response.json();

        renderConversation(widget, payload.conversation, Array.isArray(payload.messages) ? payload.messages : []);
    } catch (error) {
        showChatView(widget);
        showError(widget, error.message || 'That conversation could not be opened.');
    }
};

const resumeLatest = async (widget) => {
    bethResumeAttempted = true;

    if (!widget.dataset.stepId) {
        return;
    }

    try {
        const response = await fetch(conversationsUrl(widget, { step_id: widget.dataset.stepId }), {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            return;
        }

        const payload = await response.json();
        const conversation = Array.isArray(payload.conversations) ? payload.conversations[0] : null;

        if (conversation && !bethBusy && !bethConversation) {
            await loadConversation(widget, conversation.id);
        }
    } catch {
        // A missing history is not an error; the learner can start a new chat.
    }
};

const newChat = (widget) => {
    bethController?.abort();
    bethController = null;
    bethConversation = null;
    bethResumeAttempted = true;

    setSelection(widget, '');
    clearThread(widget);
    hideError(widget);
    showChatView(widget);
    setSubtitle(widget);
    bethElement(widget, '[data-beth-question]')?.focus();
};

const readStream = async (response, widget, target) => {
    if (!response.body) {
        throw new Error('Beth could not answer right now.');
    }

    const reader = response.body.getReader();
    const decoder = new TextDecoder();
    let buffer = '';
    let text = '';

    while (true) {
        const { done, value } = await reader.read();

        if (done) {
            break;
        }

        buffer += decoder.decode(value, { stream: true });

        let boundary = buffer.indexOf('\n\n');

        while (boundary !== -1) {
            const chunk = buffer.slice(0, boundary);
            buffer = buffer.slice(boundary + 2);
            boundary = buffer.indexOf('\n\n');

            for (const line of chunk.split('\n')) {
                if (!line.startsWith('data: ')) {
                    continue;
                }

                const payload = line.slice(6).trim();

                if (payload === '[DONE]') {
                    continue;
                }

                let event = null;

                try {
                    event = JSON.parse(payload);
                } catch {
                    // Ignore malformed or protocol-only events.
                    continue;
                }

                if (!event) {
                    continue;
                }

                if (event.type === 'error') {
                    throw new Error(event.message || 'Beth could not finish that answer.');
                }

                if (event.type === 'conversation') {
                    bethConversation = {
                        id: event.id,
                        title: event.title,
                        build_id: event.build_id,
                        step_id: event.step_id,
                        build_title: event.build_title,
                        step_title: event.step_title,
                    };
                    setSubtitle(widget);
                }

                if (event.type === 'text_delta' && typeof event.delta === 'string') {
                    text += event.delta;
                    target.classList.remove('hidden');
                    target.innerHTML = renderMarkdown(text);
                    scrollThread(widget);
                }
            }
        }
    }

    if (text.trim() === '') {
        target.remove();
        throw new Error('Beth did not return an answer. Try again.');
    }
};

const askBeth = async (widget, action, question = '') => {
    if (action !== 'custom' && bethSelection === '') {
        showError(widget, 'Highlight something in the Step first.');

        return;
    }

    if (action === 'custom' && question.trim() === '') {
        showError(widget, 'Type a question first.');

        return;
    }

    bethController?.abort();
    bethController = new AbortController();
    bethBusy = true;

    hideError(widget);

    const loading = bethElement(widget, '[data-beth-loading]');
    const send = bethElement(widget, '[data-beth-send]');
    loading.classList.remove('hidden');
    loading.classList.add('flex');
    send.disabled = true;

    let accepted = false;
    let target = null;

    try {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        const context = currentContext(widget);
        const response = await fetch(widget.dataset.streamUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'text/event-stream',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({
                action,
                selection: bethSelection,
                question,
                build_id: context.buildId,
                step_id: context.stepId,
                conversation_id: bethConversation?.id ?? null,
            }),
            signal: bethController.signal,
        });

        if (!response.ok || response.redirected) {
            const error = await response.json().catch(() => ({}));
            throw new Error(error.message || 'Beth could not answer right now.');
        }

        if (!(response.headers.get('content-type') || '').includes('text/event-stream')) {
            throw new Error('Log in to ask Beth.');
        }

        accepted = true;

        appendBubble(widget, 'user', action === 'custom' ? question : bethSelection, action);
        target = appendBubble(widget, 'assistant', '', null);

        if (target) {
            target.classList.add('hidden');
        }

        await readStream(response, widget, target);
    } catch (error) {
        if (error.name !== 'AbortError') {
            showError(widget, error.message || 'Beth could not answer right now.');

            if (!accepted && target) {
                target.remove();
            } else if (accepted && target && target.classList.contains('hidden')) {
                target.remove();
            }
        }
    } finally {
        loading.classList.add('hidden');
        loading.classList.remove('flex');
        send.disabled = false;
        bethBusy = false;
    }
};

const bindBeth = (widget) => {
    if (widget.dataset.bethBound === '1') {
        return;
    }

    if (bethWidget !== widget) {
        bethConversation = null;
        bethResumeAttempted = false;
        bethSelection = '';
        bethBusy = false;
    }

    widget.dataset.bethBound = '1';
    bethWidget = widget;

    bethElement(widget, '[data-beth-open]')?.addEventListener('click', () => {
        setSelection(widget, '');
        hideError(widget);
        openBeth(widget, true, true);
    });

    bethElement(widget, '[data-beth-close]')?.addEventListener('click', () => closeBeth(widget));
    bethElement(widget, '[data-beth-backdrop]')?.addEventListener('click', () => closeBeth(widget));
    bethElement(widget, '[data-beth-history-open]')?.addEventListener('click', () => loadHistory(widget));
    bethElement(widget, '[data-beth-history-back]')?.addEventListener('click', () => showChatView(widget));
    bethElement(widget, '[data-beth-new]')?.addEventListener('click', () => newChat(widget));

    bethElement(widget, '[data-beth-history-list]')?.addEventListener('click', (event) => {
        const button = event.target instanceof Element ? event.target.closest('[data-beth-conversation]') : null;

        if (button) {
            loadConversation(widget, button.dataset.bethConversation);
        }
    });

    widget.querySelectorAll('[data-beth-action]').forEach((button) => {
        button.addEventListener('click', () => askBeth(widget, button.dataset.bethAction));
    });

    bethElement(widget, '[data-beth-form]')?.addEventListener('submit', (event) => {
        event.preventDefault();
        const input = bethElement(widget, '[data-beth-question]');
        const question = input.value.trim();

        if (question === '') {
            showError(widget, 'Type a question first.');

            return;
        }

        input.value = '';
        askBeth(widget, 'custom', question);
    });
};

const initBeth = () => {
    const widget = document.querySelector('[data-beth]');

    if (widget) {
        bindBeth(widget);
    }
};

const handleSelection = (event) => {
    const widget = document.querySelector('[data-beth]');
    const target = event.target instanceof Element ? event.target : null;

    if (!widget || widget.dataset.highlightOpen !== '1' || (target && target.closest('[data-beth]'))) {
        return;
    }

    const selection = window.getSelection();
    const text = selection?.toString().trim() ?? '';

    if (text.length < 2) {
        return;
    }

    const anchor = selection.anchorNode?.parentElement;

    if (anchor?.closest('input, textarea, select, [contenteditable="true"]')) {
        return;
    }

    setSelection(widget, text);
    hideError(widget);
    openBeth(widget, false, false);
};

document.addEventListener('mouseup', handleSelection);
document.addEventListener('touchend', handleSelection);
document.addEventListener('keyup', (event) => {
    if (event.key === 'Escape') {
        const widget = document.querySelector('[data-beth]');

        if (widget) {
            closeBeth(widget);
        }

        return;
    }

    if (event.key.startsWith('Arrow') || event.key === 'Shift') {
        handleSelection(event);
    }
});
document.addEventListener('DOMContentLoaded', initBeth);
document.addEventListener('livewire:navigated', initBeth);

if (document.readyState !== 'loading') {
    initBeth();
}
