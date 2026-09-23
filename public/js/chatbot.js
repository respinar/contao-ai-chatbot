(() => {
    // A layout and an article can both include the same floating module.
    const chat = document.querySelector('.rai-chat[data-chat-endpoint]');
    if (!chat || !chat.hidden) return;

    const launch = chat.querySelector('.rai-launch');
    const panel = chat.querySelector('.rai-panel');
    const log = chat.querySelector('.rai-log');
    const form = chat.querySelector('form');
    const input = chat.querySelector('textarea');
    const send = chat.querySelector('.rai-send');
    const wait = chat.querySelector('.rai-wait');
    const error = chat.querySelector('.rai-error');

    function updateInput() {
        send.disabled = input.readOnly || !input.value.trim();
        input.style.height = 'auto';
        input.style.height = input.scrollHeight + 'px';
    }

    function toggle(open) {
        launch.hidden = open;
        launch.setAttribute('aria-expanded', String(open));
        panel.hidden = !open;
        if (open && !form) {
            chat.querySelector('.rai-unavailable').focus({preventScroll: true});
        } else if (open) {
            updateInput();
            log.scrollTop = log.scrollHeight;
            input.focus({preventScroll: true});
        } else {
            launch.focus({preventScroll: true});
        }
    }

    function appendMessage(text, visitor = false) {
        const bubble = document.createElement('div');
        bubble.className = visitor ? 'rai-bubble rai-outgoing' : 'rai-bubble';
        bubble.dir = 'auto';
        bubble.setAttribute('role', 'group');
        bubble.setAttribute('aria-label', visitor ? chat.dataset.you : panel.getAttribute('aria-label'));
        bubble.textContent = text;
        log.append(bubble);
        log.scrollTop = log.scrollHeight;
        return bubble;
    }

    launch.addEventListener('click', () => toggle(true));
    chat.querySelector('.rai-close').addEventListener('click', () => toggle(false));
    panel.addEventListener('keydown', event => {
        if (event.isComposing) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            toggle(false);
        } else if (event.target === input && event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            if (!send.disabled) form.requestSubmit();
        }
    });

    chat.hidden = false;
    if (!form) return;

    input.addEventListener('input', () => {
        error.textContent = '';
        updateInput();
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const draft = input.value;
        const message = draft.trim();
        if (!message || input.readOnly) return;

        input.focus({preventScroll: true});
        input.readOnly = true;
        input.value = '';
        updateInput();
        error.textContent = '';
        wait.hidden = false;
        const outgoing = appendMessage(message, true);
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 30000);

        try {
            const response = await fetch(chat.dataset.chatEndpoint, {
                method: 'POST',
                mode: 'same-origin',
                redirect: 'error',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                body: JSON.stringify({message}),
                signal: controller.signal,
            });
            if (!response.ok) {
                if (response.status === 404 || response.status >= 500) error.textContent = chat.dataset.unavailable;
                if (response.status === 429) error.textContent = chat.dataset.rateLimit;
                throw new Error('Chat request failed');
            }

            const {reply} = await response.json();
            if (typeof reply !== 'string' || !reply.trim()) throw new Error('Invalid chat reply');
            appendMessage(reply);
        } catch (failure) {
            outgoing.remove();
            input.value = draft;
            const unreachable = failure instanceof TypeError || failure.name === 'AbortError';
            error.textContent ||= unreachable ? chat.dataset.unavailable : chat.dataset.error;
        } finally {
            clearTimeout(timeout);
            wait.hidden = true;
            input.readOnly = false;
            updateInput();
        }
    });
})();
