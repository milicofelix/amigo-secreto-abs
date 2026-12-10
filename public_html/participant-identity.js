(() => {
    const confirmation = document.getElementById('identity-confirmation');
    const request = document.getElementById('identity-request');
    const entry = document.getElementById('identity-entry');
    const tabList = document.getElementById('identity-tabs');
    const tabs = [...tabList.querySelectorAll('[role="tab"]')];
    const inviteFields = document.getElementById('identity-invite');
    const whatsApp = document.getElementById('identity-whatsapp');
    const account = document.getElementById('identity-account');
    const inviteField = request.elements.invite;
    const emailField = request.elements.email;
    const requestSubmit = document.getElementById('identity-request-submit');
    const requestLabel = document.getElementById('identity-request-label');
    let requestedInvite;
    let submittingInvite = false;

    function invitationDetails() {
        return { code: inviteField.value.trim(), email: emailField.value.trim().toLowerCase() };
    }

    function updateEntry() {
        if (submittingInvite) return;

        const { code, email } = invitationDetails();
        const joining = !inviteField.disabled;
        const alreadyRequested = joining && Boolean(code) && requestedInvite?.code === code && requestedInvite.email === email;
        requestSubmit.disabled = alreadyRequested;
        requestLabel.textContent = alreadyRequested ? 'Link de confirmação solicitado' : joining ? 'Enviar link de confirmação' : 'Enviar link de acesso';
    }

    function selectTab(index) {
        const joining = index === 1;
        tabs.forEach((tab, position) => {
            tab.setAttribute('aria-selected', String(position === index));
            tab.tabIndex = position === index ? 0 : -1;
        });
        request.setAttribute('aria-labelledby', tabs[index].id);
        inviteFields.hidden = !joining;
        inviteField.disabled = !joining;
        inviteField.required = joining;
        document.getElementById('identity-entry-title').textContent = joining ? 'Use seu código de convite' : 'Receba um link de acesso';
        document.getElementById('identity-instructions').textContent = joining
            ? 'Informe o código e o e-mail de quem vai participar para receber o link de confirmação.'
            : 'Já entrou no grupo? Informe o e-mail da sua conta para receber um novo link e acompanhar seus grupos.';
        document.getElementById('identity-guidance-icon').setAttribute('href', joining ? '#identity-ticket-icon' : '#identity-mail-icon');
        updateEntry();
    }

    function readLink() {
        const fragment = new URLSearchParams(location.hash.slice(1));
        const token = fragment.get('validar');
        const invite = fragment.get('ingresso');
        const phoneAccess = fragment.get('canal') === 'whatsapp' || fragment.has('whatsapp');

        if (token && /^[A-Za-z0-9]{48}$/.test(token)) {
            const mode = fragment.get('modo');
            const general = mode === 'grupo';
            document.getElementById('identity-join-fields').hidden = !general;
            confirmation.elements.name.disabled = !general;
            confirmation.elements.name.required = general;
            confirmation.elements.whatsapp.disabled = !general;
            confirmation.elements.confirmation_email.disabled = !general;
            confirmation.elements.confirmation_email.required = general;
            const submit = document.getElementById('identity-confirmation-submit');
            const instructions = document.getElementById('identity-confirmation-instructions');
            submit.textContent = general ? 'Confirmar e solicitar ingresso' : mode === 'convite' ? 'Confirmar e entrar no grupo' : 'Confirmar acesso';
            instructions.textContent = general ? 'Confira se abriu o link enviado para o participante que deseja cadastrar e preencha os dados dele.'
                : mode === 'convite' ? 'Confirme seu e-mail para entrar no grupo.' : 'Confirme para acessar sua conta.';
            confirmation.elements.token.value = token;
            confirmation.hidden = false;
            entry.hidden = true;
            if (whatsApp) whatsApp.hidden = true;
            if (account) account.hidden = true;
        } else if (phoneAccess && whatsApp) {
            confirmation.hidden = true;
            entry.hidden = true;
            whatsApp.hidden = false;
            document.getElementById('identity-other-access').hidden = false;
            if (invite && /^[A-Za-z0-9]{24}$/.test(invite)) {
                document.getElementById('identity-whatsapp-request').elements.invite.value = invite;
            }
            if (!whatsApp.querySelector('input[name="otp"]')) {
                document.getElementById('identity-whatsapp-entry').open = true;
            }
            whatsApp.focus();
        } else if (invite && /^[A-Za-z0-9]{24}$/.test(invite)) {
            confirmation.hidden = true;
            entry.hidden = false;
            if (account) account.hidden = false;
            inviteField.value = invite;
            if (whatsApp) {
                whatsApp.hidden = false;
                document.getElementById('identity-other-access').hidden = true;
                document.getElementById('identity-whatsapp-request').elements.invite.value = invite;
            }
            selectTab(1);
        } else {
            return;
        }

        history.replaceState(history.state, '', location.pathname + location.search);
    }

    inviteField.addEventListener('input', updateEntry);
    emailField.addEventListener('input', updateEntry);
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => selectTab(index));
        tab.addEventListener('keydown', (event) => {
            const next = { ArrowLeft: 1 - index, ArrowRight: 1 - index, Home: 0, End: 1 }[event.key];
            if (next === undefined) return;
            event.preventDefault();
            selectTab(next);
            tabs[next].focus();
        });
    });
    request.addEventListener('submit', (event) => {
        if (requestSubmit.disabled) {
            event.preventDefault();
        } else if (!inviteField.disabled) {
            submittingInvite = true;
            requestSubmit.disabled = true;
            requestLabel.textContent = 'Solicitando link…';
        }
    });
    window.addEventListener('hashchange', readLink);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) location.reload();
    });
    tabList.hidden = false;
    request.setAttribute('role', 'tabpanel');
    selectTab(request.hasAttribute('data-invite-error') ? 1 : 0);
    readLink();
    if (request.hasAttribute('data-invite-requested')) {
        requestedInvite = { code: inviteField.value, email: emailField.defaultValue.trim().toLowerCase() };
    }
    updateEntry();
})();
