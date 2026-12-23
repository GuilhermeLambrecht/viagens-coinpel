const NOT_FOUND = 'Este CEP não existe.';
const UNAVAILABLE = 'Não foi possível buscar o CEP. Digite o endereço.';

/**
 * Seção de endereço: com os 8 números do CEP, preenche rua, cidade e estado, que continuam editáveis.
 */
export default (url) => ({
    zipCode: '',
    message: '',
    isInvalid: false,

    init() {
        this.zipCode = this.field('zip_code').value;

        // Mantém o campo marcado quando o erro veio do servidor.
        this.isInvalid = this.serverError() !== null;
    },

    async search(input) {
        const zipCode = input.value;

        if (zipCode === this.zipCode) {
            return;
        }

        this.zipCode = zipCode;
        this.message = '';
        this.isInvalid = false;
        this.serverError()?.remove();

        if (zipCode.length < 8) {
            return;
        }

        this.message = 'Buscando o endereço…';

        const names = ['street', 'city', 'state'];
        const typed = names.map((name) => this.field(name).value);
        const { address, error } = await this.fetchAddress(zipCode);

        // O CEP mudou durante a busca, então esta resposta não serve mais.
        if (zipCode !== this.zipCode) {
            return;
        }

        this.message = error ?? '';
        this.isInvalid = error === NOT_FOUND;

        if (! address) {
            return;
        }

        names.forEach((name, index) => {
            // O que a pessoa digitou durante a busca fica como está.
            if (this.field(name).value === typed[index]) {
                this.field(name).value = address[name];
            }
        });

        if (document.activeElement === input) {
            const next = this.field(address.street ? 'street_number' : 'street');

            // Com o texto selecionado, digitar troca o número do endereço antigo.
            next.focus();
            next.select();
        }
    },

    async fetchAddress(zipCode) {
        try {
            const response = await fetch(`${url}/${zipCode}`, { headers: { Accept: 'application/json' } });

            if (response.status === 404) {
                return { error: NOT_FOUND };
            }

            return response.ok ? { address: await response.json() } : { error: UNAVAILABLE };
        } catch {
            return { error: UNAVAILABLE };
        }
    },

    field(name) {
        return this.$root.querySelector(`[name=${name}]`);
    },

    serverError() {
        return this.$root.querySelector('#zip_code-error');
    },
});
