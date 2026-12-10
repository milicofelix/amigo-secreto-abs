(() => {
    const panel = document.getElementById('pwa-participant');
    const entry = document.getElementById('participant-entry');
    const emailOption = document.getElementById('participant-email');
    const inviteOption = document.getElementById('participant-invite');
    const accessTabs = entry?.querySelector('.portal-access-tabs');
    const codeInput = document.getElementById('participant-code');
    const revealCodePattern = codeInput ? new RegExp(`^${codeInput.dataset.revealPattern}$`) : null;

    function selectAccessTab(index) {
        const options = [emailOption, inviteOption];
        options.forEach((option, position) => {
            option.open = position === index;
            option.hidden = position !== index;
        });
        if (!accessTabs) return;

        const tabs = accessTabs.querySelectorAll('[role="tab"]');
        tabs.forEach((tab, position) => {
            tab.setAttribute('aria-selected', String(position === index));
            tab.tabIndex = position === index ? 0 : -1;
        });
        entry.querySelector('[data-portal-switch-note]').textContent = index === 0
            ? 'Já tem um código de convite?' : 'Prefere receber um link de acesso?';
        entry.querySelector('[data-portal-switch-label]').textContent = tabs[1 - index].textContent.trim();
        entry.querySelector('[data-portal-switch-icon]').setAttribute('href', index === 0 ? '#portal-ticket' : '#portal-envelope');
    }

    if (accessTabs && emailOption && inviteOption) {
        const tabs = [...accessTabs.querySelectorAll('[role="tab"]')];
        tabs.forEach((tab, index) => {
            const content = document.getElementById(tab.getAttribute('aria-controls'));
            content.setAttribute('role', 'tabpanel');
            content.setAttribute('aria-labelledby', tab.id);
            tab.addEventListener('click', () => selectAccessTab(index));
            tab.addEventListener('keydown', (event) => {
                const target = { ArrowLeft: 1 - index, ArrowRight: 1 - index, Home: 0, End: 1 }[event.key];
                if (target === undefined) return;

                event.preventDefault();
                selectAccessTab(target);
                tabs[target].focus();
            });
        });

        const accessSwitch = entry.querySelector('.portal-access-switch');
        accessSwitch.querySelector('button').addEventListener('click', () => {
            const target = emailOption.open ? 1 : 0;
            selectAccessTab(target);
            tabs[target].focus();
        });
        entry.classList.add('portal-entry-enhanced');
        selectAccessTab(inviteOption.open ? 1 : 0);
        accessTabs.hidden = false;
        accessSwitch.hidden = false;
    }

    function showInviteFromLink() {
        const fragment = new URLSearchParams(location.hash.slice(1));
        if (!entry || !fragment.has('convite')) return false;

        history.replaceState(history.state, '', location.pathname + location.search);
        entry.hidden = false;
        const session = document.getElementById('participant-session');
        if (session) session.hidden = true;

        const code = fragment.get('convite');
        if (emailOption && inviteOption) selectAccessTab(1);
        if (codeInput && (/^(?:[A-Za-z0-9]{24}|[A-Za-z0-9]{48})$/.test(code) || revealCodePattern.test(code))) {
            codeInput.value = code;
            codeInput.dispatchEvent(new Event('input'));
        }
        return true;
    }

    const revealNotice = document.getElementById('participant-reveal-notice');
    const codeSubmit = document.getElementById('participant-code-submit');
    codeInput?.addEventListener('input', () => {
        const revealOnly = revealCodePattern.test(codeInput.value.trim());
        revealNotice.hidden = !revealOnly;
        codeSubmit.textContent = revealOnly ? 'Revelar resultado' : 'Continuar com código';
    });

    window.addEventListener('hashchange', showInviteFromLink);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) location.reload();
    });
    if (showInviteFromLink() || !panel) return;

    const { participant, drawId, csrf, inviteScope, statusUrl, pushUrl, pushStatusUrl, pushKey } = panel.dataset;
    const request = (url, method, data) => fetch(url, {
        method,
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
        },
        body: JSON.stringify(data),
    });
    const postStatus = (field) => request(statusUrl, 'POST', { participant_id: participant, draw_id: drawId, field, value: 1 });
    const status = document.getElementById('pwa-sync-status');

    const shared = panel.querySelector('[data-gift-status]');
    shared?.addEventListener('click', async () => {
        shared.disabled = true;
        try {
            const response = await postStatus('shared_gift_idea');
            if (!response.ok) throw new Error();
            shared.textContent = 'Ideia de presente compartilhada';
            status.textContent = 'Ideia marcada como compartilhada.';
        } catch {
            shared.disabled = false;
            status.textContent = 'Não foi possível confirmar a ação. Confira a conexão e seu acesso.';
        }
    });

    const gift = document.getElementById('pwa-gift');
    if (gift) {
        const retry = document.getElementById('pwa-sync-retry');
        const login = document.getElementById('pwa-sync-login');
        const retention = 7 * 24 * 60 * 60 * 1000;
        let syncing = false;
        let recorded = gift.dataset.recorded === 'yes';

        function database() {
            return new Promise((resolve, reject) => {
                const open = indexedDB.open('amigo-secreto-sync', 1);
                open.onupgradeneeded = () => open.result.createObjectStore('gift-pending');
                open.onsuccess = () => resolve(open.result);
                open.onerror = () => reject(open.error);
                open.onblocked = () => reject(new Error('Fila local ocupada'));
            });
        }

        async function queue(mode, operation) {
            const db = await database();
            try {
                return await new Promise((resolve, reject) => {
                    const transaction = db.transaction('gift-pending', mode);
                    const action = operation(transaction.objectStore('gift-pending'));
                    transaction.oncomplete = () => resolve(action.result);
                    transaction.onabort = () => reject(transaction.error);
                });
            } finally {
                db.close();
            }
        }

        const put = (item) => queue('readwrite', (store) => store.put(item, participant));
        const clear = () => queue('readwrite', (store) => store.delete(participant));

        async function sync(manual = false) {
            if (syncing) return;
            syncing = true;
            retry.hidden = true;
            login.hidden = true;
            gift.disabled = true;
            try {
                const pending = await queue('readonly', (store) => store.get(participant));
                if (!pending) {
                    gift.disabled = recorded;
                    return;
                }
                if (recorded) {
                    await clear();
                    status.textContent = 'Sincronizado.';
                    return;
                }
                if (pending.inviteScope !== inviteScope || pending.drawId !== drawId) {
                    await clear();
                    gift.disabled = false;
                    status.textContent = 'O acesso ou sorteio mudou. Marque o presente novamente se ainda for necessário.';
                    return;
                }
                if (Date.now() - pending.createdAt > retention) {
                    await clear();
                    gift.disabled = false;
                    status.textContent = 'A ação pendente expirou. Marque novamente se ainda for necessário.';
                    return;
                }
                if (pending.blocked && !manual) {
                    status.textContent = 'Precisa de atenção. Confira a situação antes de tentar novamente.';
                    retry.hidden = false;
                    return;
                }

                status.textContent = 'Pendente de sincronização.';
                let response;
                try {
                    response = await postStatus('bought_gift');
                } catch {
                    retry.hidden = false;
                    return;
                }

                if (response.ok) {
                    recorded = true;
                    gift.textContent = 'Presente marcado como comprado';
                    await clear();
                    status.textContent = 'Sincronizado.';
                } else if ([401, 419].includes(response.status)) {
                    status.textContent = 'Verifique seu acesso para sincronizar a ação pendente.';
                    login.hidden = false;
                } else if (response.status === 429 || response.status >= 500) {
                    retry.hidden = false;
                } else {
                    await put({ ...pending, blocked: true });
                    retry.hidden = false;
                    status.textContent = 'Precisa de atenção. O servidor recusou a atualização.';
                }
            } catch {
                gift.disabled = recorded;
                status.textContent = 'O armazenamento offline está indisponível neste navegador.';
            } finally {
                syncing = false;
            }
        }

        gift.addEventListener('click', async () => {
            gift.disabled = true;
            try {
                await put({ createdAt: Date.now(), inviteScope, drawId });
                await sync();
            } catch {
                gift.disabled = false;
                status.textContent = 'Não foi possível guardar a ação neste dispositivo.';
            }
        });
        retry.addEventListener('click', () => sync(true));
        window.addEventListener('online', () => sync());
        sync();
    }

    const toggle = document.getElementById('pwa-push-toggle');
    if (!toggle || !pushKey) return;
    const pushStatus = document.getElementById('pwa-push-status');
    if (!window.isSecureContext || !('Notification' in window)
        || !('serviceWorker' in navigator) || !('PushManager' in window)) {
        pushStatus.textContent = 'Notificações indisponíveis neste navegador. No iPhone, abra pelo ícone da Tela de Início.';
        return;
    }

    let registration;
    let subscription;
    let pushActive = false;

    function showPushState() {
        toggle.textContent = pushActive ? 'Desativar notificações' : 'Ativar notificações';
        toggle.disabled = !pushActive && Notification.permission === 'denied';
    }

    navigator.serviceWorker.ready.then(async (ready) => {
        registration = ready;
        subscription = await ready.pushManager.getSubscription();
        if (subscription) {
            const response = await request(pushStatusUrl, 'POST', { endpoint: subscription.endpoint });
            if (!response.ok) throw new Error();
            pushActive = (await response.json()).active;
        }
        showPushState();
        if (Notification.permission === 'denied') {
            pushStatus.textContent = 'Permissão negada. Você pode alterá-la nas configurações do navegador.';
        }
    }).catch(() => {
        pushStatus.textContent = 'Não foi possível preparar as notificações neste dispositivo.';
    });

    toggle.addEventListener('click', async () => {
        toggle.disabled = true;
        try {
            if (pushActive) {
                const response = await request(pushUrl, 'DELETE', { endpoint: subscription.endpoint });
                if (!response.ok) throw new Error();
                pushActive = false;
                await subscription.unsubscribe();
                subscription = null;
                pushStatus.textContent = 'Notificações desativadas neste dispositivo.';
            } else if (await Notification.requestPermission() === 'granted') {
                const createSubscription = () => registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: pushKey,
                });
                subscription ??= await createSubscription();
                let response = await request(pushUrl, 'POST', subscription.toJSON());
                if (response.status === 409) {
                    await subscription.unsubscribe();
                    subscription = await createSubscription();
                    response = await request(pushUrl, 'POST', subscription.toJSON());
                }
                if (!response.ok) throw new Error();
                pushActive = true;
                pushStatus.textContent = 'Notificações ativadas neste dispositivo.';
            } else {
                pushStatus.textContent = 'A permissão de notificações não foi concedida.';
            }
        } catch {
            pushStatus.textContent = 'Não foi possível atualizar as notificações. Confira a conexão e seu acesso.';
        } finally {
            showPushState();
        }
    });
})();
