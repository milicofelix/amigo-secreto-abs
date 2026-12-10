(() => {
    const form = document.getElementById('whatsapp-refresh');
    if (!form) return;

    const button = form.querySelector('button[type="submit"]');
    const status = document.getElementById('whatsapp-refresh-status');
    let requests = document.querySelector('[data-whatsapp-requests]');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.disabled) return;

        button.disabled = true;
        button.textContent = 'Atualizando…';
        status.textContent = 'Consultando códigos no servidor…';
        requests.setAttribute('aria-busy', 'true');
        const url = new URL(form.action);
        url.hash = '';
        url.search = new URLSearchParams(new FormData(form)).toString();

        try {
            const response = await fetch(url, {
                cache: 'no-store',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok || response.redirected) throw new Error();

            const documentFragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const updatedRequests = documentFragment.querySelector('[data-whatsapp-requests]');
            if (!updatedRequests) throw new Error();

            requests.replaceWith(updatedRequests);
            requests = updatedRequests;
            const found = requests.querySelector('[data-whatsapp-request]');
            status.textContent = found ? 'Lista atualizada. Há códigos pendentes.' : 'Lista atualizada. Nenhum código pendente.';
        } catch {
            status.textContent = 'Não foi possível consultar os códigos. Reabra o convite se a sua sessão tiver expirado.';
        } finally {
            requests.removeAttribute('aria-busy');
            button.textContent = 'Atualizar lista';
            button.disabled = false;
        }
    });
})();
