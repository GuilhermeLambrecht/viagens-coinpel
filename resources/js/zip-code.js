import fetchJson from './fetch-json';

const NOT_FOUND = 'Este CEP não existe.';
const UNAVAILABLE = 'Não foi possível buscar o CEP. Digite o endereço.';

/**
 * Seção de endereço: com os 8 números do CEP, preenche rua, cidade e estado, que continuam editáveis.
 */
export default (url) => ({
    zipCode: '',
    addressOf: '',
    message: '',
    isInvalid: false,

    init() {
        this.zipCode = this.field('zip_code').value;

        // Mantém o campo marcado quando o erro veio do servidor.
        this.isInvalid = this.serverError() !== null;

        // De qual CEP é o endereço que está na tela.
        this.addressOf = this.isInvalid ? '' : this.zipCode;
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
        input.setCustomValidity('');

        // Digitar de novo o mesmo CEP não troca a rua que a pessoa corrigiu.
        if (zipCode.length < 8 || zipCode === this.addressOf) {
            return;
        }

        this.message = 'Buscando o endereço…';

        // O navegador mostra este aviso no lugar de enviar. Um Enter agora salvaria o CEP novo com o endereço antigo.
        input.setCustomValidity('Espere a busca do CEP terminar.');

        const names = ['street', 'city', 'state'];
        const typed = names.map((name) => this.field(name).value);
        const { address, error } = await this.fetchAddress(zipCode);

        // O CEP mudou durante a busca, então esta resposta não serve mais.
        if (zipCode !== this.zipCode) {
            return;
        }

        input.setCustomValidity('');
        this.message = error ?? '';
        this.isInvalid = error === NOT_FOUND;

        if (! address) {
            // Sem resposta, a pessoa digita o endereço, e ele passa a ser deste CEP.
            this.addressOf = error === UNAVAILABLE ? zipCode : this.addressOf;

            return;
        }

        this.addressOf = zipCode;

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
        const { status, data } = await fetchJson(`${url}/${zipCode}`);

        return data ? { address: data } : { error: status === 404 ? NOT_FOUND : UNAVAILABLE };
    },

    field(name) {
        return this.$root.querySelector(`[name=${name}]`);
    },

    serverError() {
        return this.$root.querySelector('#zip_code-error');
    },
});
