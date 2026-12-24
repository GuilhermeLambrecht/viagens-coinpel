/**
 * Campo de valor em que o ponto também separa os centavos: "40.50" é R$ 40,50.
 * A máscara apaga os pontos que recebe, porque ela mesma separa os milhares. Sem isso, o valor viraria R$ 4.050.
 */
export default () => ({
    typedDot: false,

    init() {
        const input = this.$el;

        // O x-data carrega antes do x-mask, então este evento chega aqui primeiro.
        input.addEventListener('input', (event) => {
            const value = this.read(input.value, event);

            if (value !== input.value) {
                input.value = value;
            }
        }, { capture: true });
    },

    read(value, { data, inputType = '' }) {
        if (inputType.startsWith('delete')) {
            return value;
        }

        if (/^[^,]*\.$/.test(value)) {
            this.typedDot = true;

            return value.replace(/\.$/, /\d/.test(value) ? ',' : '0,');
        }

        // Com três números depois do ponto digitado, ele separava os milhares: "1.250".
        if (this.typedDot && /,\d{3}$/.test(value)) {
            this.typedDot = false;

            return value.replace(',', '');
        }

        // Valor colado de uma vez, com ou sem o separador de milhares: "40.50" ou "1,250.50".
        if (data?.length !== 1 && /\.\d{1,2}$/.test(value)) {
            return value.replace(/[.,](?=.*\.)/g, '').replace('.', ',');
        }

        return value;
    },
});
