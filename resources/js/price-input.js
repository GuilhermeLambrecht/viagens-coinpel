/**
 * Campo de valor em que o ponto também separa os centavos: "40.50" é R$ 40,50.
 * A máscara apaga os pontos que recebe, porque ela mesma separa os milhares. Sem isso, o valor viraria R$ 4.050.
 */
export default () => ({
    typedDot: false,
    inserted: '',

    init() {
        const input = this.$el;

        // O x-data carrega antes do x-mask, então este evento chega aqui primeiro.
        input.addEventListener('input', (event) => {
            const isAtEnd = input.selectionStart === input.value.length;
            const value = this.read(input.value, isAtEnd, event);

            this.inserted = '';

            if (value !== input.value) {
                input.value = value;
            }
        }, { capture: true });

        input.addEventListener('blur', () => { this.typedDot = false; });

        input.addEventListener('beforeinput', ({ data, isComposing }) => {
            // Só este evento diz o que foi colado.
            this.inserted = data ?? '';

            // Quem seleciona um pedaço e digita por cima está escrevendo outro número. O teclado do celular também seleciona, mas só o que está escrevendo.
            if (! isComposing && input.selectionStart !== input.selectionEnd) {
                this.typedDot = false;
            }
        });
    },

    read(value, isAtEnd, { data, inputType = '' }) {
        const isPasted = data?.length !== 1;

        // O ponto digitado só conta enquanto se escreve logo depois dele. Uma vírgula que veio de outro jeito separa os centavos.
        if (! isAtEnd || ! value.includes(',')) {
            this.typedDot = false;
        }

        if (inputType.startsWith('delete')) {
            return value;
        }

        // No fim, ou antes de um ou dois números que já estavam ali: de "4050" para "40.50".
        if (/^[^,]*\.$/.test(value) || (data === '.' && /^[^,]*\.\d{1,2}$/.test(value))) {
            this.typedDot = isAtEnd;

            return value.replace(/\.(\d*)$/, /\d.*\.\d*$/.test(value) ? ',$1' : '0,$1');
        }

        // Com três números depois do ponto digitado, ele separava os milhares: "1.250". Em "0.500", não.
        if (this.typedDot && /[1-9][\d.]*,\d{3}$/.test(value)) {
            this.typedDot = false;

            return value.replace(',', '');
        }

        // Valor colado de uma vez, com ou sem o separador de milhares: "40.50" ou "1,250.50". Pode vir um espaço ou um texto depois.
        const trimmed = value.replace(/[^\d.,]+$/, '');

        if (isPasted && (this.inserted || value).includes('.') && /\.\d{1,2}$/.test(trimmed)) {
            return trimmed.replace(/[.,](?=.*\.)/g, '').replace('.', ',');
        }

        return value;
    },
});
