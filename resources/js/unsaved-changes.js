/**
 * Janela que pergunta antes de perder o que foi digitado em um formulário. Nos links da página, a pergunta é a nossa.
 * Ao voltar, recarregar ou fechar a aba, só o navegador pode perguntar, com o texto dele. O iPhone não permite essa segunda.
 */
export default (hasChanges) => ({
    hasChanges,
    isSaving: false,
    destination: null,

    init() {
        const form = this.$root.closest('form');

        form.addEventListener('input', () => { this.hasChanges = true; });

        document.addEventListener('click', (event) => this.askOnLink(event));

        // Salvar não perde nada, e quem confirma em uma janela, como a de deletar, já respondeu.
        document.addEventListener('submit', ({ target, submitter }) => {
            this.isSaving = target === form || Boolean(submitter?.closest('dialog'));
        });

        window.addEventListener('beforeunload', (event) => {
            if (this.hasChanges && ! this.isSaving) {
                event.preventDefault();
            }

            // Se o envio não sair do lugar, por falta de conexão, a próxima saída pergunta de novo.
            this.isSaving = false;
        });
    },

    askOnLink(event) {
        const link = event.target.closest('a[href]');
        const opensElsewhere = event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link?.target === '_blank';

        if (! link || event.defaultPrevented || opensElsewhere) {
            return;
        }

        if ('discard' in link.dataset) {
            this.hasChanges = false;
        } else if (this.hasChanges) {
            event.preventDefault();
            this.destination = link.href;
            this.$root.showModal();
        }
    },

    discard() {
        this.hasChanges = false;
        window.location = this.destination;
    },
});
