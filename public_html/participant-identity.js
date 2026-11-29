(() => {
    const confirmation = document.getElementById('identity-confirmation');
    const request = document.getElementById('identity-request');
    const whatsApp = document.getElementById('identity-whatsapp');
    const account = document.getElementById('identity-account');
    const inviteField = request.elements.invite;
    const emailField = request.elements.email;
    const requestSubmit = document.getElementById('identity-request-submit');
    let requestedInvite;
    let submittingInvite = false;

    function invitationDetails() {
        return { code: inviteField.value.trim(), email: emailField.value.trim().toLowerCase() };
    }

    function updateEntry() {
        if (submittingInvite) return;

        const { code, email } = invitationDetails();
        const joining = Boolean(code);
        const alreadyRequested = joining && requestedInvite?.code === code && requestedInvite.email === email;
        requestSubmit.disabled = alreadyRequested;
        requestSubmit.textContent = alreadyRequested ? 'Link de confirmação solicitado' : joining ? 'Aceitar convite' : 'Enviar link de acesso';
        document.getElementById('identity-instructions').textContent = joining
            ? 'Informe o e-mail de quem vai participar. O link de confirmação será solicitado para esse endereço.'
            : 'Use o e-mail da sua conta para receber um link de acesso.';
    }

    function readLink() {
        const fragment = new URLSearchParams(location.hash.slice(1));
        const token = fragment.get('validar');
        const invite = fragment.get('ingresso');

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
            request.hidden = true;
            if (whatsApp) whatsApp.hidden = true;
            if (account) account.hidden = true;
        } else if (invite && /^[A-Za-z0-9]{24}$/.test(invite)) {
            confirmation.hidden = true;
            request.hidden = false;
            if (account) account.hidden = false;
            inviteField.value = invite;
            if (whatsApp) {
                whatsApp.hidden = false;
                document.getElementById('identity-whatsapp-request').elements.invite.value = invite;
            }
            document.getElementById('identity-invite').open = true;
            updateEntry();
        } else {
            return;
        }

        history.replaceState(history.state, '', location.pathname + location.search);
    }

    inviteField.addEventListener('input', updateEntry);
    emailField.addEventListener('input', updateEntry);
    request.addEventListener('submit', (event) => {
        if (requestSubmit.disabled) {
            event.preventDefault();
        } else if (inviteField.value.trim()) {
            submittingInvite = true;
            requestSubmit.disabled = true;
            requestSubmit.textContent = 'Solicitando link…';
        }
    });
    window.addEventListener('hashchange', readLink);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) location.reload();
    });
    readLink();
    if (request.hasAttribute('data-invite-requested')) {
        requestedInvite = { code: inviteField.value, email: emailField.defaultValue.trim().toLowerCase() };
    }
    updateEntry();
})();
