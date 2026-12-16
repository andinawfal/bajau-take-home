const formatThousands = (input) => {
    const rawValue = input.value;
    const caretPosition = input.selectionStart ?? rawValue.length;
    const digitsBeforeCaret = rawValue.slice(0, caretPosition).replace(/\D/g, '').length;
    const digits = rawValue.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
    const formatted = digits.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const valueChanged = input.value !== formatted;

    input.value = formatted;

    if (!valueChanged || document.activeElement !== input) {
        return;
    }

    const targetDigits = Math.min(digitsBeforeCaret, digits.length);
    let position = 0;
    let seenDigits = 0;

    while (position < formatted.length && seenDigits < targetDigits) {
        if (/\d/.test(formatted[position])) {
            seenDigits += 1;
        }

        position += 1;
    }

    input.setSelectionRange(position, position);
};

const initThousandsInputs = () => {
    document.querySelectorAll('[data-thousands-input]').forEach((input) => {
        const format = () => formatThousands(input);

        input.addEventListener('keyup', format);
        input.addEventListener('input', format);

        input.form?.addEventListener('submit', () => {
            input.value = input.value.replace(/\D/g, '');
        });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initThousandsInputs);
} else {
    initThousandsInputs();
}
