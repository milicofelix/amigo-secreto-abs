(() => {
    const reais = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

    function formatPhone(value) {
        const digits = value.replace(/\D/g, '');
        const plus = value.trimStart().startsWith('+');
        const brazil = digits.startsWith('55') && (plus || digits.length > 11);
        if (plus && !brazil) return '+' + digits;
        if (digits.length > (brazil ? 13 : 11)) return value;

        const national = brazil ? digits.slice(2) : digits;
        const prefix = brazil ? '+55 ' : '';
        if (!national) return prefix.trimEnd();
        if (national.length < 3) return prefix + '(' + national;

        const area = national.slice(0, 2);
        const number = national.slice(2);
        const first = number.length > 8 ? 5 : 4;
        return prefix + '(' + area + ') ' + number.slice(0, first)
            + (number.length > first ? '-' + number.slice(first) : '');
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
        if (/^\+?[\d ().-]+$/.test(input.value)) input.value = formatPhone(input.value);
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
})();
