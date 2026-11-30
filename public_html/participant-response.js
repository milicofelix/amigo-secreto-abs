(() => {
    const summary = document.getElementById('draw-readiness');
    const draw = document.querySelector('#draw-submit button[type="submit"]');
    if (!summary || !draw) return;

    let saves = Promise.resolve();
    let pending = 0;
    let drawBlocked = draw.disabled;

    async function save(form, body) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body,
                signal: controller.signal,
            });
            if ([401, 403, 419].includes(response.status)) {
                throw new Error('Seu acesso pode ter expirado. Atualize a página para entrar novamente.');
            }

            const data = await response.json().catch(() => ({}));
            if (response.status === 422) {
                if (data.errors?.roster?.length) drawBlocked = true;
                throw new Error(data.errors?.response?.[0] ?? data.errors?.roster?.[0] ?? 'Confira a resposta e tente novamente.');
            }
            if ((!response.ok && response.status !== 409) || typeof data.draw_blocked !== 'boolean' || typeof data.draw_summary !== 'string') {
                throw new Error('Não foi possível salvar a participação. Tente novamente.');
            }

            return { ...data, alreadySaved: response.status === 409 };
        } finally {
            clearTimeout(timeout);
        }
    }

    document.querySelectorAll('[data-participation-response]').forEach((form) => {
        const select = form.elements.response;
        const button = form.querySelector('button[type="submit"]');
        const label = form.parentElement.querySelector('[data-participation-label]');
        const feedback = form.parentElement.querySelector('[data-participation-feedback]');
        let saved = select.value;
        let busy = false;

        function showFeedback(message, failed = false) {
            feedback.textContent = message;
            feedback.classList.toggle('as-field-error', failed);
        }

        function updateButton() {
            button.disabled = busy || select.value === saved;
        }

        select.addEventListener('change', () => {
            showFeedback('');
            updateButton();
        });

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (busy || select.value === saved) return;

            const body = new FormData(form);
            busy = true;
            pending++;
            select.disabled = true;
            draw.disabled = true;
            updateButton();
            showFeedback('Salvando…');

            saves = saves.then(async () => {
                try {
                    const data = await save(form, body);
                    select.value = saved = data.status;
                    label.textContent = data.label;
                    label.classList.toggle('text-green-700', saved === 'confirmed');
                    label.classList.toggle('text-gray-600', saved !== 'confirmed');
                    summary.innerHTML = data.draw_summary;
                    drawBlocked = data.draw_blocked;
                    document.querySelectorAll('[data-draw-check-feedback]').forEach((message) => message.remove());
                    form.remove();
                    showFeedback(data.alreadySaved ? 'A resposta já foi registrada pelo organizador.' : 'Salvo. Resposta registrada pelo organizador.');
                } catch (error) {
                    showFeedback(error.name === 'AbortError' || error instanceof TypeError
                        ? 'Não foi possível confirmar o salvamento. Confira a conexão e tente novamente.'
                        : error.message, true);
                } finally {
                    busy = false;
                    pending--;
                    select.disabled = false;
                    draw.disabled = drawBlocked || pending > 0;
                    updateButton();
                }
            });
        });

        updateButton();
    });
})();
