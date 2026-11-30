(() => {
    const form = document.getElementById('draw-submit');
    const dialog = document.getElementById('draw-progress');

    if (typeof dialog.showModal !== 'function') {
        form.addEventListener('submit', (event) => {
            if (!window.confirm('Deseja realmente sortear?')) event.preventDefault();
        });
        return;
    }

    const title = document.getElementById('draw-progress-title');
    const intro = document.getElementById('draw-progress-intro');
    const steps = document.getElementById('draw-progress-steps');
    const status = document.getElementById('draw-progress-status');
    const error = document.getElementById('draw-progress-error');
    const actions = document.getElementById('draw-progress-actions');
    const back = document.getElementById('draw-progress-back');
    const confirm = document.getElementById('draw-progress-start');
    const reload = document.getElementById('draw-progress-reload');
    const trigger = form.querySelector('button[type="submit"]');
    let busy = false;
    let requiresStatusCheck = false;

    function showStep(index) {
        [...steps.children].forEach((step, position) => {
            step.dataset.state = position === index ? 'current' : position < index ? 'complete' : 'waiting';
            if (position === index) step.setAttribute('aria-current', 'step');
            else step.removeAttribute('aria-current');
        });
        status.textContent = `Etapa ${index + 1} de ${steps.children.length}. ${steps.children[index].textContent}`;
    }

    function showError(message, requiresRefresh = false) {
        requiresStatusCheck = requiresRefresh;
        trigger.disabled = false;
        title.textContent = requiresRefresh ? 'Confirme o status do sorteio' : 'Sorteio não realizado';
        error.textContent = message;
        error.hidden = false;
        status.textContent = '';
        steps.hidden = true;
        actions.hidden = false;
        reload.hidden = !requiresRefresh;
        if (requiresRefresh) reload.focus();
        else back.focus();
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (busy || dialog.open) return;
        if (requiresStatusCheck) {
            dialog.showModal();
            reload.focus();
            return;
        }

        title.textContent = 'Confirmar sorteio';
        intro.hidden = false;
        steps.hidden = true;
        error.hidden = true;
        status.textContent = '';
        actions.hidden = false;
        confirm.hidden = false;
        reload.hidden = true;
        dialog.showModal();
    });

    dialog.addEventListener('cancel', (event) => {
        if (busy) event.preventDefault();
    });
    back.addEventListener('click', () => dialog.close());
    reload.addEventListener('click', () => window.location.reload());

    confirm.addEventListener('click', async () => {
        if (busy) return;
        busy = true;
        dialog.dataset.running = '';
        trigger.disabled = true;
        title.textContent = 'Sorteio em andamento';
        title.focus();
        intro.hidden = true;
        actions.hidden = true;
        confirm.hidden = true;
        steps.hidden = false;
        showStep(0);

        const controller = new AbortController();
        const timers = [
            setTimeout(() => showStep(1), 1650),
            setTimeout(() => showStep(2), 3300),
            setTimeout(() => controller.abort(), 30000),
        ];
        const minimumDuration = new Promise((resolve) => timers.push(setTimeout(resolve, 5000)));
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(form),
                signal: controller.signal,
            });
            const data = await response.json();
            if (response.status === 422) {
                showError(data.errors?.draw?.[0] ?? 'Confira os dados do grupo e tente novamente.');
                return;
            }
            if (!response.ok || typeof data.result_url !== 'string') throw new Error('Resposta de sorteio inválida');

            await minimumDuration;
            status.textContent = 'Sorteio confirmado. Abrindo o resultado.';
            window.location.assign(data.result_url);
        } catch {
            showError('A confirmação do servidor não chegou. Atualize a página para verificar se o sorteio foi registrado.', true);
        } finally {
            timers.forEach(clearTimeout);
            delete dialog.dataset.running;
            busy = false;
        }
    });
})();
