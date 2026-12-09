/**
 * Inline validation and submit state for the sign-in forms. The server validates every
 * request; this only gives earlier feedback and stops a form being sent twice.
 */
const messageFor = (field) => {
    const { validity, dataset } = field;

    if (validity.valueMissing) return dataset.requiredMessage ?? 'This field is required.';
    if (validity.typeMismatch) return 'Enter a valid email address.';
    if (validity.tooShort) return `Use at least ${field.minLength} characters.`;
    if (validity.tooLong) return `Use ${field.maxLength} characters or fewer.`;
    if (validity.patternMismatch) return dataset.patternMessage ?? 'Check the format of this field.';

    if (dataset.matches) {
        const other = field.form.elements.namedItem(dataset.matches);
        if (other && other.value !== field.value) return dataset.matchMessage ?? 'The values do not match.';
    }

    return '';
};

export default function authForm() {
    return {
        submitting: false,

        init() {
            this.$el.noValidate = true;

            this.$el.addEventListener('focusout', (event) => {
                if (this.isValidatable(event.target) && event.target.value !== '') this.check(event.target);
            });

            this.$el.addEventListener('input', (event) => {
                if (event.target.getAttribute('aria-invalid') === 'true') this.check(event.target);
            });

            this.$el.querySelector('[aria-invalid="true"]')?.focus();
        },

        isValidatable(field) {
            return field instanceof HTMLInputElement && field.type !== 'hidden' && field.name !== '';
        },

        check(field) {
            const message = messageFor(field);
            const error = document.getElementById(`${field.id}-error`);

            if (message) field.setAttribute('aria-invalid', 'true');
            else field.removeAttribute('aria-invalid');

            if (error) {
                error.textContent = message;
                error.hidden = message === '';
            }

            return message === '';
        },

        submit(event) {
            if (this.submitting) {
                event.preventDefault();
                return;
            }

            const fields = [...this.$el.elements].filter((field) => this.isValidatable(field));
            const invalid = fields.filter((field) => !this.check(field));

            if (invalid.length > 0) {
                event.preventDefault();
                invalid[0].focus();
                return;
            }

            this.submitting = true;
            this.$dispatch('auth-submitting');
        },
    };
}
