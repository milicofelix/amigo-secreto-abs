(() => {
    const reais = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

    function formatPhone(value) {
        const digits = value.replace(/\D/g, '');
        const plus = value.trimStart().startsWith('+');
        const brazil = plus && digits.startsWith('55');
        if (plus && !brazil) return '+' + digits.slice(0, 15);

        const national = (brazil ? digits.slice(2) : digits).slice(0, 11);
        const prefix = brazil ? '+55 ' : '';
        if (!national) return prefix.trimEnd();
        if (national.length < 3) return prefix + '(' + national;

        const area = national.slice(0, 2);
        const number = national.slice(2);
        const first = number.length > 8 ? 5 : 4;
        return prefix + '(' + area + ') ' + number.slice(0, first)
            + (number.length > first ? '-' + number.slice(first) : '');
    }

    function formatStoredPhone(value) {
        if (!/^\+?[\d ().-]+$/.test(value)) return value;
        const digits = value.replace(/\D/g, '');
        const international = value.startsWith('55') && /^55\d{10,11}$/.test(digits);
        return formatPhone(international ? '+' + digits : value);
    }

    function parseAmount(value) {
        const amount = value.trim().replace(/^R\$\s*/, '');
        if (/^(?:\d+|\d{1,3}(?:\.\d{3})+)(?:,\d{1,2})?$/.test(amount)) {
            return Number(amount.replaceAll('.', '').replace(',', '.'));
        }
        return /^\d+\.\d{1,2}$/.test(amount) ? Number(amount) : null;
    }

    function formatAmount(value) {
        return reais.format(value).replaceAll('\u00a0', ' ');
    }

    function applyMask(input, format) {
        const raw = input.value;
        const cursor = input.selectionStart ?? raw.length;
        const trailingDigits = raw.slice(cursor).replace(/\D/g, '').length;
        const updated = format(raw);
        if (updated === raw) return;
        input.value = updated;

        let position = updated.length;
        let digits = trailingDigits;
        while (position > 0 && digits > 0) {
            position -= 1;
            if (/\d/.test(updated[position])) digits -= 1;
        }
        input.setSelectionRange(position, position);
    }

    document.querySelectorAll('[data-phone-br]').forEach((input) => {
        const formatted = formatStoredPhone(input.value);
        if (formatted !== input.value) input.value = formatted;
        input.addEventListener('beforeinput', (event) => {
            if (event.inputType !== 'insertText' || !/^\d$/.test(event.data ?? '')
                || input.selectionStart !== input.selectionEnd) return;

            const digits = input.value.replace(/\D/g, '');
            const limit = input.value.startsWith('+') ? (digits.startsWith('55') ? 13 : 15) : 11;
            if (digits.length >= limit) event.preventDefault();
        });
        input.addEventListener('input', () => {
            if (/^\+?[\d ().-]*$/.test(input.value)) applyMask(input, formatPhone);
        });
    });

    document.querySelectorAll('[data-brl]').forEach((input) => {
        const initial = parseAmount(input.value);
        if (initial !== null) input.value = formatAmount(initial);

        input.addEventListener('input', (event) => {
            applyMask(input, (value) => {
                if (!/^(?:R\$\s*)?[\d.,\s]*$/.test(value)) return value;
                const digits = value.replace(/\D/g, '');
                if (!digits || (event.inputType?.startsWith('delete') && /^0+$/.test(digits))) return '';
                const cents = Number(digits);
                return Number.isSafeInteger(cents) ? formatAmount(cents / 100) : value;
            });
        });

        input.addEventListener('paste', (event) => {
            const text = event.clipboardData?.getData('text');
            if (!text || (input.value && input.selectionStart !== 0) || input.selectionEnd !== input.value.length) return;
            const amount = parseAmount(text);
            if (amount !== null) {
                event.preventDefault();
                input.value = formatAmount(amount);
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    });

    document.querySelectorAll('[data-email]').forEach((input) => {
        input.addEventListener('input', () => input.setCustomValidity(''));
        input.addEventListener('blur', () => { input.value = input.value.trim(); });
        input.addEventListener('invalid', () => {
            if (input.validity.typeMismatch) input.setCustomValidity('Informe um e-mail válido, como nome@exemplo.com.');
        });
    });

    document.querySelectorAll('[data-copy-link]').forEach((container) => {
        const input = container.querySelector('input');
        const button = container.querySelector('button');
        const status = container.querySelector('[role="status"]');
        const label = container.dataset.copyLink || 'Link';

        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(input.value);
                status.textContent = `${label} copiado!`;
            } catch {
                input.focus();
                input.select();
                let copied = false;
                try {
                    copied = document.execCommand('copy');
                } catch {
                    // O texto selecionado continua disponível para cópia manual.
                }
                if (copied) button.focus();
                status.textContent = copied ? `${label} copiado!` : `${label} selecionado. Use o comando Copiar do navegador.`;
            }
        });
    });

    function originalValue(field) {
        if ('originalValue' in field.dataset) return field.dataset.originalValue;
        if (field instanceof HTMLSelectElement) {
            return Array.from(field.options).find((option) => option.defaultSelected)?.value ?? field.value;
        }
        return field.defaultValue;
    }

    function fieldValue(field, original = false) {
        if (field.type === 'file') return original ? 0 : field.files.length;
        if (field.type === 'checkbox' || field.type === 'radio') return original ? field.defaultChecked : field.checked;

        const value = (original ? originalValue(field) : field.value).trim();
        if (field.hasAttribute('data-brl')) return parseAmount(value) ?? value;
        if (field.hasAttribute('data-phone-br')) return formatStoredPhone(value);
        return value;
    }

    document.querySelectorAll('form[data-track-changes]').forEach((form) => {
        const fields = Array.from(form.elements)
            .filter((field) => field.name && field.matches('input:not([type="hidden"]), select, textarea') && !field.matches(':disabled'));
        const baseline = fields.map((field) => fieldValue(field, true));
        const submit = form.querySelector('button[type="submit"]');

        function refresh() {
            submit.disabled = !fields.some((field, index) => fieldValue(field) !== baseline[index]);
        }

        form.addEventListener('input', refresh);
        form.addEventListener('change', refresh);
        form.addEventListener('reset', () => requestAnimationFrame(refresh));
        form.addEventListener('submit', (event) => {
            refresh();
            if (submit.disabled) event.preventDefault();
        });
        window.addEventListener('pageshow', refresh);
        refresh();
    });
})();
