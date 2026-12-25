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
            this.message = '';
            this.close();

            return;
        }

        const { clients, message } = await this.fetchClients(text);

        // Durante a busca, o texto mudou, alguém foi escolhido ou o campo perdeu o foco. Esta resposta não serve mais.
        if (this.client || text !== this.text.trim() || document.activeElement !== this.$refs.search) {
            return;
        }

        // O Enter e a pausa na digitação podem buscar o mesmo texto. A segunda resposta não pode mudar quem está destacado.
        if (this.isOpen && this.searched === text) {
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
                const { clients, hasMore } = await response.json();

                return { clients, message: this.resultMessage(clients, hasMore) };
            }

            if (response.status === 401) {
                return { clients: [], message: 'Sua sessão terminou. Recarregue a página para entrar de novo.' };
            }
        } catch {
            // Sem conexão, vale a mesma mensagem.
        }

        return { clients: [], message: 'Não foi possível buscar os clientes. Tente de novo.' };
    },

    // Continua na tela ao sair do campo, para ninguém achar que o nome digitado já basta.
    resultMessage(clients, hasMore) {
        if (hasMore) {
            return 'Escolha um cliente da lista ou digite mais.';
        }

        return clients.length ? 'Escolha um cliente da lista.' : 'Nenhum cliente encontrado.';
    },

    // Quem muda o texto está procurando outra pessoa. O aviso só muda com a resposta, senão o formulário subiria e desceria a cada letra.
    clear() {
        this.client = null;
    },

    move(step) {
        if (this.isOpen) {
            this.active = (this.active + step + this.options.length) % this.options.length;
        } else {
            this.search();
        }
    },

    chooseOnEnter(event) {
        // Segurado, o Enter escolheria o cliente e logo enviaria o formulário.
        if (event.repeat) {
            event.preventDefault();

            return;
        }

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
        const fields = this.newClientFields();
        const field = /^[\d\s.-]+$/.test(typed) ? fields.cpf : fields.name;
        const filled = Object.values(fields).filter((input) => input.value);

        this.close();
        this.isNew = true;

        this.whenShown(() => {
            // Com mais de um campo preenchido, o cadastro já tinha começado e volta como estava. Com um só, ele também veio da busca.
            if (typed && filled.length <= 1) {
                filled.forEach((input) => { input.value = ''; });
                field.value = typed;
                field.dispatchEvent(new Event('input', { bubbles: true }));
            }

            field.focus();
        });
    },

    // Procura o CPF ou o nome que já foi digitado, para mostrar se a pessoa tem cadastro.
    backToSearch() {
        const { name, cpf } = this.newClientFields();
        const typed = cpf.value || name.value;

        if (typed) {
            this.clear();
            this.text = typed;
        }

        this.isNew = false;
        this.whenShown(() => this.$refs.search.focus());
    },

    newClientFields() {
        const inputs = this.$refs.newClient.querySelectorAll('input:not([type=hidden]), select');

        return Object.fromEntries([...inputs].map((input) => [input.name, input]));
    },

    // O x-show só mostra os campos no próximo quadro da tela, e um campo escondido não recebe o foco.
    whenShown(callback) {
        this.$nextTick(() => requestAnimationFrame(callback));
    },
});
