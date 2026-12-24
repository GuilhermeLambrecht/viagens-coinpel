/**
 * Escolha do cliente na venda: procura pelo nome ou CPF enquanto se digita, ou abre os campos de um cliente novo.
 */
export default ({ url, client, text, isNew }) => ({
    client,
    text: client?.name ?? text ?? '',
    isNew,
    options: [],
    active: 0,
    searched: '',
    message: '',

    init() {
        // Depois de um erro, o texto volta sem ninguém escolhido. O campo já começa com o foco, e a lista reabre.
        this.$nextTick(() => this.search());
    },

    get isOpen() {
        return this.options.length > 0;
    },

    async search() {
        const text = this.text.trim();

        if (this.client || ! text) {
            this.close();

            return;
        }

        const { clients, message } = await this.fetchClients(text);

        // Durante a busca, o texto mudou, alguém foi escolhido ou o campo perdeu o foco. Esta resposta não serve mais.
        if (this.client || text !== this.text.trim() || document.activeElement !== this.$refs.search) {
            return;
        }

        this.options = clients;
        this.active = 0;
        this.searched = text;
        this.message = message;
    },

    async fetchClients(text) {
        try {
            const response = await fetch(`${url}?${new URLSearchParams({ search: text })}`, { headers: { Accept: 'application/json' } });

            if (response.ok) {
                const { clients, isFull } = await response.json();

                return { clients, message: isFull ? 'Digite mais para achar outros clientes.' : clients.length ? '' : 'Nenhum cliente encontrado.' };
            }
        } catch {
            // Sem conexão, vale a mesma mensagem.
        }

        return { clients: [], message: 'Não foi possível buscar os clientes. Tente de novo.' };
    },

    // Quem muda o texto está procurando outra pessoa.
    clear() {
        this.client = null;
        this.message = '';
    },

    move(step) {
        if (this.isOpen) {
            this.active = (this.active + step + this.options.length) % this.options.length;
        } else {
            this.search();
        }
    },

    chooseOnEnter(event) {
        // Com o cliente já escolhido, o Enter envia o formulário, como nos outros campos.
        if (this.client) {
            return;
        }

        event.preventDefault();

        // Quem digita rápido aperta Enter antes de a lista mudar, e ela ainda mostra a busca anterior.
        if (this.isOpen && this.searched === this.text.trim()) {
            this.choose(this.options[this.active]);
        } else {
            this.search();
        }
    },

    choose(client) {
        this.client = client;
        this.text = client.name;
        this.message = '';
        this.close();
    },

    closeOnEscape(event) {
        // Com a lista aberta, o Esc fecha só ela, e não a gaveta.
        if (this.isOpen) {
            event.preventDefault();
            event.stopPropagation();
            this.close();
        }
    },

    // O aviso continua na tela. Se ele sumisse ao sair do campo, o que está embaixo subiria no meio de um clique.
    close() {
        this.options = [];
    },

    // Aproveita o que já foi digitado na busca.
    startNew() {
        const typed = this.client ? '' : this.text.trim();
        const field = this.$root.querySelector(/^[\d.-]+$/.test(typed) ? '[name=cpf]' : '[name=name]');

        this.close();
        this.isNew = true;

        this.whenShown(() => {
            if (typed && ! field.value) {
                field.value = typed;
                field.dispatchEvent(new Event('input', { bubbles: true }));
            }

            field.focus();
        });
    },

    backToSearch() {
        this.isNew = false;
        this.whenShown(() => this.$refs.search.focus());
    },

    // O x-show só mostra os campos no próximo quadro da tela, e um campo escondido não recebe o foco.
    whenShown(callback) {
        this.$nextTick(() => requestAnimationFrame(callback));
    },
});
