(() => {
    const form = document.getElementById('draw-check');
    const dialog = document.getElementById('draw-check-dialog');
    if (!form || typeof dialog?.showModal !== 'function') return;

    const trigger = form.querySelector('button[type="submit"]');
    const result = document.getElementById('draw-check-result');
    let pending;

    function showResult(title, message, hasError = false) {
        result.classList.toggle('as-field-error', hasError);
        const heading = document.createElement('strong');
        heading.textContent = title;
        result.replaceChildren(heading, document.createElement('br'), message);
    }

    dialog.addEventListener('close', () => {
        pending?.abort();
        trigger.disabled = false;
        trigger.focus({ preventScroll: true });
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (dialog.open) return;

        const request = new AbortController();
        pending = request;
        trigger.disabled = true;
        dialog.showModal();
        showResult('Verificando…', 'Conferindo os participantes confirmados e as restrições do grupo.');

        const timeout = setTimeout(() => request.abort(), 15000);
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(form),
                signal: request.signal,
            });
            if (pending !== request || !dialog.open) return;
            if ([401, 403, 419].includes(response.status)) {
                showResult('Acesso indisponível', 'Recarregue a página e confira se sua sessão continua ativa.', true);
                return;
            }

            const data = await response.json();
            if (pending !== request || !dialog.open) return;
            if (response.status === 422 && typeof data.errors?.draw?.[0] === 'string') {
                showResult('Sorteio indisponível no momento', data.errors.draw[0], true);
                return;
            }
            if (!response.ok || typeof data.message !== 'string') throw new Error();

            showResult('Sorteio viável', data.message);
        } catch {
            if (pending === request && dialog.open) {
                showResult('Verificação indisponível', 'Confira a conexão e tente novamente.', true);
            }
        } finally {
            clearTimeout(timeout);
            if (pending === request) pending = undefined;
        }
    });
})();
