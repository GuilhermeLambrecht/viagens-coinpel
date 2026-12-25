/**
 * Gaveta: abre no primeiro campo a corrigir e fecha no Esc, como em um clique fora dela.
 */
export default () => ({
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
        this.$refs.outside.click();
    },
});
