let bethController = null;
let bethWidget = null;
let bethSelection = '';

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

const openBeth = (widget, focusQuestion = false) => {
    bethWidget = widget;
    const panel = bethElement(widget, '[data-beth-panel]');
    const backdrop = bethElement(widget, '[data-beth-backdrop]');

    panel.classList.remove('hidden');
    panel.classList.add('flex');
    backdrop.classList.remove('hidden');
    document.documentElement.classList.add('overflow-hidden');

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

const setSelection = (widget, text) => {
    bethSelection = text.slice(0, 4000);

    const wrap = bethElement(widget, '[data-beth-selection-wrap]');
    const label = bethElement(widget, '[data-beth-selection]');

    if (bethSelection !== '') {
        label.textContent = bethSelection;
        wrap.classList.remove('hidden');
    } else {
        label.textContent = '';
        wrap.classList.add('hidden');
    }
};

const showError = (widget, message) => {
    const error = bethElement(widget, '[data-beth-error]');
    error.textContent = message;
    error.classList.remove('hidden');
};

const clearOutput = (widget) => {
    bethElement(widget, '[data-beth-error]').classList.add('hidden');
    bethElement(widget, '[data-beth-response]').innerHTML = '';
};

const readStream = async (response, widget) => {
    const responseEl = bethElement(widget, '[data-beth-response]');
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

                try {
                    const event = JSON.parse(payload);

                    if (event.type === 'text_delta' && typeof event.delta === 'string') {
                        text += event.delta;
                        responseEl.innerHTML = renderMarkdown(text);
                    }
                } catch {
                    // Ignore malformed or protocol-only events.
                }
            }
        }
    }

    if (text.trim() === '') {
        showError(widget, 'Beth did not return an answer. Try again.');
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

    clearOutput(widget);

    const loading = bethElement(widget, '[data-beth-loading]');
    const send = bethElement(widget, '[data-beth-send]');
    loading.classList.remove('hidden');
    loading.classList.add('flex');
    send.disabled = true;

    try {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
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
                build_id: widget.dataset.buildId,
                step_id: widget.dataset.stepId,
            }),
            signal: bethController.signal,
        });

        if (! response.ok) {
            const error = await response.json().catch(() => ({}));
            throw new Error(error.message || 'Beth could not answer right now.');
        }

        await readStream(response, widget);
    } catch (error) {
        if (error.name !== 'AbortError') {
            showError(widget, error.message || 'Beth could not answer right now.');
        }
    } finally {
        loading.classList.add('hidden');
        loading.classList.remove('flex');
        send.disabled = false;
    }
};

const bindBeth = (widget) => {
    if (widget.dataset.bethBound === '1') {
        return;
    }

    widget.dataset.bethBound = '1';

    bethElement(widget, '[data-beth-open]')?.addEventListener('click', () => {
        setSelection(widget, '');
        clearOutput(widget);
        openBeth(widget, true);
    });

    bethElement(widget, '[data-beth-close]')?.addEventListener('click', () => closeBeth(widget));
    bethElement(widget, '[data-beth-backdrop]')?.addEventListener('click', () => closeBeth(widget));

    widget.querySelectorAll('[data-beth-action]').forEach((button) => {
        button.addEventListener('click', () => askBeth(widget, button.dataset.bethAction));
    });

    bethElement(widget, '[data-beth-form]')?.addEventListener('submit', (event) => {
        event.preventDefault();
        const input = bethElement(widget, '[data-beth-question]');
        const question = input.value.trim();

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

    if (! widget || (target && target.closest('[data-beth]'))) {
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
    clearOutput(widget);
    openBeth(widget);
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
