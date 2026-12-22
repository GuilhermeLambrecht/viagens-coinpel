const MAX_SIZE = 2 * 1024 * 1024;

/**
 * Campo de foto: mostra a imagem escolhida e recusa arquivos acima do limite do servidor antes de enviar.
 */
export default () => ({
    preview: null,
    error: '',

    init() {
        // Mantém na tela o erro que veio do servidor.
        this.error = this.$root.querySelector('[role=alert]').textContent.trim();
    },

    choose(input) {
        const [file] = input.files;

        if (this.preview) {
            URL.revokeObjectURL(this.preview);
        }

        this.preview = null;
        this.error = '';

        if (! file) {
            return false;
        }

        if (file.size > MAX_SIZE) {
            this.error = 'A foto deve ter até 2 MB.';
            input.value = '';

            return false;
        }

        this.preview = URL.createObjectURL(file);

        return true;
    },
});
