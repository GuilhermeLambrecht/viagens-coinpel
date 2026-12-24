/**
 * Gaveta: abre no primeiro campo a corrigir e fecha no Esc ou clicando fora. Se algo foi digitado, pergunta antes de descartar.
 */
export default (closeUrl, hasChanges) => ({
    hasChanges,

    init() {
        // Espera os campos que começam escondidos, como os de um cliente novo na venda.
        this.$nextTick(() => this.$root.querySelector('[aria-invalid=true]')?.focus());
    },

    closeOnEscape(event) {
        // Com uma janela de confirmação aberta, o Esc fecha só ela.
        if (document.querySelector('dialog[open]')) {
            return;
        }

        // Sem isso, o mesmo Esc fecharia a pergunta que ele acabou de abrir.
        event.preventDefault();
        this.close();
    },

    close() {
        if (this.hasChanges) {
            this.$refs.discard.showModal();
        } else {
            window.location = closeUrl;
        }
    },
});
