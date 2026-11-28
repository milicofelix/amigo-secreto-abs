(() => {
    const confirmation = document.getElementById('identity-confirmation');
    const request = document.getElementById('identity-request');
    const whatsApp = document.getElementById('identity-whatsapp');

    function readLink() {
        const fragment = new URLSearchParams(location.hash.slice(1));
        const token = fragment.get('validar');
        const invite = fragment.get('ingresso');

        if (token && /^[A-Za-z0-9]{48}$/.test(token)) {
            const general = fragment.get('modo') === 'grupo';
            document.getElementById('identity-join-name').hidden = !general;
            document.getElementById('identity-name').required = general;
            confirmation.elements.token.value = token;
            confirmation.hidden = false;
            request.hidden = true;
            if (whatsApp) whatsApp.hidden = true;
        } else if (invite && /^[A-Za-z0-9]{24}$/.test(invite)) {
            confirmation.hidden = true;
            request.hidden = false;
            request.elements.invite.value = invite;
            if (whatsApp) {
                whatsApp.hidden = false;
                document.getElementById('identity-whatsapp-request').elements.invite.value = invite;
            }
            document.getElementById('identity-invite').open = true;
            document.getElementById('identity-instructions').textContent = 'Informe seu e-mail para confirmar o ingresso neste grupo.';
        } else {
            return;
        }

        history.replaceState(history.state, '', location.pathname + location.search);
    }

    window.addEventListener('hashchange', readLink);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) location.reload();
    });
    readLink();
})();
