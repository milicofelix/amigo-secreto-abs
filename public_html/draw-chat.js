(() => {
    const panel = document.getElementById('draw-chat');
    const history = document.getElementById('chat-history');
    const messages = document.getElementById('chat-messages');
    const empty = document.getElementById('chat-empty');
    const older = document.getElementById('chat-older');
    const status = document.getElementById('chat-status');
    const form = document.getElementById('chat-send');
    const mute = document.getElementById('chat-mute');
    const submit = form.querySelector('button');
    const csrf = form.elements._token.value;
    const offline = 'Conexão indisponível. As mensagens serão atualizadas quando a conexão voltar.';
    let loading = false;
    let closed = false;
    let readThrough = 0;
    let previousAttempt;

    async function request(url, data) {
        const options = { cache: 'no-store', headers: { Accept: 'application/json' } };
        if (data) {
            options.method = 'POST';
            options.headers['Content-Type'] = 'application/json';
            options.headers['X-CSRF-TOKEN'] = csrf;
            options.body = JSON.stringify(data);
        }
        const response = await fetch(url, options);
        if ([401, 403, 404, 410, 419].includes(response.status)) {
            closed = true;
            clearInterval(refreshTimer);
            messages.replaceChildren();
            empty.hidden = true;
            older.hidden = true;
            form.elements.body.value = '';
            previousAttempt = undefined;
            form.hidden = true;
            mute.hidden = true;
            status.textContent = response.status === 410 ? 'Esta conversa foi encerrada.' : 'Seu acesso à conversa terminou. Volte ao portal para entrar novamente.';
            throw new Error(status.textContent);
        }
        if (!response.ok) {
            const error = await response.json().catch(() => ({}));
            throw new Error(error.errors?.body?.[0] ?? error.message ?? 'Não foi possível concluir a ação. Tente novamente.');
        }
        const result = response.status === 204 ? null : await response.json();
        if (closed) throw new Error(status.textContent);

        return result;
    }

    function messageElement(message) {
        const item = document.createElement('li');
        item.classList.add('chat-message');
        if (message.mine) item.classList.add('chat-message-mine');
        item.dataset.sequence = message.sequence;
        const heading = document.createElement('small');
        heading.textContent = (message.mine ? 'Você' : form.dataset.otherLabel) + ' · ' + message.time;
        const body = document.createElement('p');
        body.textContent = message.body;
        item.append(heading, body);
        return item;
    }

    function latest() {
        return Number(messages.lastElementChild?.dataset.sequence ?? 0);
    }

    async function refresh() {
        if (loading || closed || document.hidden) return;
        loading = true;
        try {
            const nearBottom = history.scrollHeight - history.scrollTop - history.clientHeight < 80;
            const page = await request(panel.dataset.messages + '?after=' + latest());
            messages.append(...page.messages.map(messageElement));
            empty.hidden = Boolean(messages.firstElementChild);
            if (nearBottom && page.messages.length) history.scrollTop = history.scrollHeight;
            if (!page.more && latest() > readThrough && !document.hidden) {
                const through = latest();
                await request(panel.dataset.read, { through });
                readThrough = through;
            }
            if (status.textContent === offline) status.textContent = '';
        } catch {
            if (!closed) status.textContent = offline;
        } finally {
            loading = false;
        }
    }

    older.addEventListener('click', async () => {
        if (closed || older.disabled) return;
        older.disabled = true;
        try {
            const height = history.scrollHeight;
            const page = await request(panel.dataset.messages + '?before=' + messages.firstElementChild.dataset.sequence);
            messages.prepend(...page.messages.map(messageElement));
            older.hidden = !page.more;
            history.scrollTop += history.scrollHeight - height;
        } catch {
            if (!closed) status.textContent = offline;
        } finally {
            older.disabled = false;
        }
    });

    function newRequestId() {
        const bytes = crypto.getRandomValues(new Uint8Array(16));
        bytes[6] = (bytes[6] & 15) | 64;
        bytes[8] = (bytes[8] & 63) | 128;
        const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
        return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submit.disabled || closed) return;
        const body = form.elements.body.value.trim();
        if (!body) {
            status.textContent = 'Escreva uma mensagem.';
            return;
        }

        if (previousAttempt !== undefined && previousAttempt !== body) form.elements.request_id.value = newRequestId();
        previousAttempt = body;
        submit.disabled = true;
        form.elements.body.readOnly = true;
        status.textContent = 'Enviando mensagem…';
        try {
            await request(form.action, { body, request_id: form.elements.request_id.value });
            form.elements.body.value = '';
            form.elements.request_id.value = newRequestId();
            previousAttempt = undefined;
            status.textContent = 'Mensagem enviada.';
            await refresh();
        } catch (error) {
            if (!closed) status.textContent = error instanceof TypeError ? 'Falha de conexão. Sua mensagem continua no campo para tentar novamente.' : error.message;
        } finally {
            form.elements.body.readOnly = false;
            submit.disabled = false;
        }
    });

    mute.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = mute.querySelector('button');
        if (button.disabled || closed) return;
        button.disabled = true;
        try {
            const muted = mute.elements.muted.value === '1';
            await request(mute.action, { muted });
            mute.elements.muted.value = muted ? '0' : '1';
            button.textContent = muted ? 'Reativar avisos' : 'Silenciar avisos';
            status.textContent = muted ? 'Avisos silenciados.' : 'Avisos reativados.';
        } catch (error) {
            if (!closed) status.textContent = 'Não foi possível alterar os avisos. Tente novamente.';
        } finally {
            button.disabled = false;
        }
    });

    history.scrollTop = history.scrollHeight;
    document.addEventListener('visibilitychange', refresh);
    window.addEventListener('online', refresh);
    window.addEventListener('pageshow', (event) => { if (event.persisted) location.reload(); });
    const refreshTimer = setInterval(refresh, 6000);
    refresh();
})();
