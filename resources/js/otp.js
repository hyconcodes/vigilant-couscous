/**
 * Six-box one-time-code input.
 *
 * The boxes are cosmetic: every keystroke, paste and autofill is folded back
 * into a single hidden input that carries `wire:model`, so the Livewire
 * component still holds one `code` string.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('otpInput', ({ length = 6, initial = '' } = {}) => ({
        length,
        digits: Array.from({ length }, (_, index) => initial[index] ?? ''),

        init() {
            this.$nextTick(() => this.sync());
        },

        onInput(index, event) {
            const typed = String(event.target.value ?? '').replace(/\D/g, '');

            if (typed === '') {
                this.digits[index] = '';
                this.sync();

                return;
            }

            let cursor = index;

            for (const digit of typed.split('')) {
                if (cursor >= this.length) {
                    break;
                }

                this.digits[cursor] = digit;
                cursor += 1;
            }

            this.sync();
            this.focus(Math.min(cursor, this.length - 1));
        },

        onKeydown(index, event) {
            if (event.key === 'Backspace') {
                event.preventDefault();

                if (this.digits[index]) {
                    this.digits[index] = '';
                } else if (index > 0) {
                    this.digits[index - 1] = '';
                    this.focus(index - 1);
                }

                this.sync();

                return;
            }

            if (event.key === 'Delete') {
                event.preventDefault();
                this.digits[index] = '';
                this.sync();

                return;
            }

            if (event.key === 'ArrowLeft' && index > 0) {
                event.preventDefault();
                this.focus(index - 1);

                return;
            }

            if (event.key === 'ArrowRight' && index < this.length - 1) {
                event.preventDefault();
                this.focus(index + 1);
            }
        },

        onPaste(event) {
            const pasted = String(event.clipboardData?.getData('text') ?? '').replace(/\D/g, '');

            if (pasted === '') {
                return;
            }

            event.preventDefault();

            this.digits = Array.from({ length: this.length }, (_, index) => pasted[index] ?? '');
            this.sync();
            this.focus(Math.min(pasted.length, this.length - 1));
        },

        focus(index) {
            const input = this.$refs[`digit${index}`];

            if (input instanceof HTMLInputElement) {
                input.focus();
                input.select();
            }
        },

        sync() {
            const input = this.$refs.value;

            if (!(input instanceof HTMLInputElement)) {
                return;
            }

            input.value = this.digits.join('');
            input.dispatchEvent(new Event('input', { bubbles: true }));
        },
    }));
});
