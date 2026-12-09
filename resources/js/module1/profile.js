/**
 * My profile (Module 1): the in-page edit state, the profile photo picker and the password panel.
 *
 * Choosing a photo only previews it. Outside editing, Save photo sends it on its own. While
 * editing, Save changes sends the details and the photo in one request, which the server
 * validates in full before saving anything; errors come back as JSON, so the typed details and
 * the chosen photo stay on the page to be corrected.
 */
const PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const PHOTO_MAX_BYTES = 2 * 1024 * 1024;
const PASSWORD_MAX_BYTES = 72; // bcrypt reads no more (App\Support\PasswordLimit)

export default function profile({ editing = false, passwordOpen = false, photoError = '', errors = {} } = {}) {
    return {
        editing,
        passwordOpen,
        dirty: false,
        saving: false,
        showErrors: true,
        errors: { ...errors },
        photo: { preview: null, name: '', error: photoError },
        confirmRemove: false,
        password: { value: '', confirmation: '' },

        init() {
            window.addEventListener('beforeunload', (event) => {
                if (this.hasUnsavedChanges()) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });

            this.$nextTick(() => {
                if (this.editing) this.focusFirstError(this.$refs.detailsForm);
                if (this.passwordOpen) this.focusFirstError(this.$refs.passwordForm) || this.$refs.passwordForm.querySelector('input:not([type=hidden])')?.focus();
            });
        },

        hasUnsavedChanges() {
            return ! this.saving && ((this.editing && this.dirty) || this.photo.preview !== null);
        },

        errorFor(field) {
            return (this.showErrors && this.errors[field]) || '';
        },

        focusFirstError(form) {
            const field = form?.querySelector('[aria-invalid="true"]');
            field?.focus();

            return Boolean(field);
        },

        // Edit profile

        startEditing(field = null) {
            this.editing = true;
            this.showErrors = true;
            this.confirmRemove = false;
            this.$nextTick(() => {
                const target = (field && document.getElementById(field)) || this.$refs.detailsForm.querySelector('[data-first-field]');
                target?.focus();
            });
        },

        cancelEditing() {
            this.$refs.detailsForm.querySelectorAll('[data-original]').forEach((input) => {
                input.value = input.dataset.original;
            });
            this.dirty = false;
            this.errors = {};
            this.clearPhoto();
            this.editing = false;
            this.$nextTick(() => this.$refs.editButton?.focus());
        },

        async saveChanges() {
            if (this.saving) return;
            this.saving = true;
            this.errors = {};

            const form = this.$refs.detailsForm;
            const body = new FormData(form);
            const file = this.photo.preview ? this.$refs.photoInput.files?.[0] : null;
            if (file) body.append('photo', file);

            let response;
            try {
                response = await fetch(form.action, {
                    method: 'POST',
                    body,
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
            } catch {
                this.saveFailed({ form: 'Your changes could not be sent. Check your connection and try again. Nothing was changed.' });

                return;
            }

            const result = await response.json().catch(() => ({}));

            if (response.ok && result.redirect) {
                // Leaving with saving still set, so the unsaved-changes prompt stays quiet.
                window.location.assign(result.redirect);

                return;
            }

            // Redirected to sign-in (session ended, account no longer approved) or refused outright.
            if (response.status === 401 || (response.redirected && ! result.redirect)) {
                this.saveFailed({ form: 'You are no longer signed in, so nothing was saved. Copy anything you typed, then sign in again.' });

                return;
            }

            if (response.status === 419) {
                this.saveFailed({ form: 'Your session has expired. Copy anything you typed, reload the page and try again. Nothing was changed.' });

                return;
            }

            const messages = Object.fromEntries(Object.entries(result.errors ?? {}).map(([field, list]) => [field, list[0]]));
            if (! Object.keys(messages).length) messages.form = 'Your changes could not be saved. Try again. Nothing was changed.';

            this.saveFailed(messages);
        },

        saveFailed(messages) {
            const { photo: photoMessage, ...rest } = messages;

            // An unusable photo is cleared so it cannot be sent again; a valid one stays selected.
            if (photoMessage) this.rejectPhoto(photoMessage);

            this.errors = rest;
            this.showErrors = true;
            this.saving = false;

            this.$nextTick(() => {
                if (this.focusFirstError(this.$refs.detailsForm)) return;
                if (photoMessage) this.$root.querySelector('.profile-avatar-edit')?.focus();
            });
        },

        // Profile photo

        choosePhoto() {
            this.confirmRemove = false;
            this.$refs.photoInput.click();
        },

        photoChosen(event) {
            const file = event.target.files?.[0];
            this.photo.error = '';

            if (! file) return;

            if (! PHOTO_TYPES.includes(file.type)) {
                this.rejectPhoto('Choose a JPG, PNG or WebP image.');

                return;
            }

            if (file.size > PHOTO_MAX_BYTES) {
                this.rejectPhoto('Choose an image of 2 MB or less.');

                return;
            }

            if (this.photo.preview) URL.revokeObjectURL(this.photo.preview);
            this.photo.preview = URL.createObjectURL(file);
            this.photo.name = file.name;
        },

        rejectPhoto(message) {
            this.clearPhoto();
            this.photo.error = message;
        },

        clearPhoto() {
            if (this.photo.preview) URL.revokeObjectURL(this.photo.preview);
            this.photo.preview = null;
            this.photo.name = '';
            this.photo.error = '';
            if (this.$refs.photoInput) this.$refs.photoInput.value = '';
        },

        savePhotoNow() {
            if (this.saving) return;
            this.saving = true;
            this.$refs.photoForm.submit();
        },

        removePhoto() {
            this.saving = true;
            this.$refs.removePhotoForm.submit();
        },

        // Password and security

        openPassword() {
            this.passwordOpen = true;
            this.$nextTick(() => document.getElementById('current_password')?.focus());
        },

        closePassword() {
            this.$refs.passwordForm.reset();
            this.$refs.passwordForm.querySelectorAll('[aria-invalid]').forEach((input) => input.removeAttribute('aria-invalid'));
            this.password = { value: '', confirmation: '' };
            this.passwordOpen = false;
            this.$nextTick(() => this.$refs.passwordButton?.focus());
        },

        get passwordLongEnough() {
            return [...this.password.value].length >= 8;
        },

        get passwordShortEnough() {
            return this.password.value !== '' && new TextEncoder().encode(this.password.value).length <= PASSWORD_MAX_BYTES;
        },

        get passwordsMatch() {
            return this.password.value !== '' && this.password.value === this.password.confirmation;
        },
    };
}
