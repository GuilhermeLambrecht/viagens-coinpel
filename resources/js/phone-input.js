/**
 * Campo de telefone que aceita o número copiado do WhatsApp, com o +55. A máscara cortaria os últimos números, e não o código do país.
 */
export default () => ({
    inserted: '',
    typedPlus: false,

    init() {
        const input = this.$el;

        // Só este evento diz o que foi colado ou arrastado. As quebras de linha não entram no campo.
        input.addEventListener('beforeinput', ({ data }) => { this.inserted = (data ?? '').replace(/[\r\n]/g, ''); });

        // O x-data carrega antes do x-mask, então este evento chega aqui primeiro.
        input.addEventListener('input', ({ inputType = '' }) => {
            const value = this.read(input.value, inputType);

            this.inserted = '';

            if (value !== input.value) {
                input.value = value;
            }
        }, { capture: true });

        input.addEventListener('blur', () => { this.typedPlus = false; });
    },

    read(value, inputType) {
        // O preenchimento do navegador troca o campo inteiro, sem dizer o texto.
        const text = this.inserted || value;
        const digits = value.replace(/\D/g, '');

        if (inputType.startsWith('delete')) {
            this.typedPlus = false;

            return value;
        }

        if (text.length > 1 && this.hasCountryCode(text)) {
            this.typedPlus = false;

            return value.replace(text, text.replace(/\D/g, '').slice(2));
        }

        // Digitado, o sinal chega antes do 55, e a máscara o apaga.
        const hasPlus = this.typedPlus || value.trimStart().startsWith('+');

        this.typedPlus = hasPlus && '5'.startsWith(digits);

        return hasPlus && digits === '55' ? '' : value;
    },

    // Sem o sinal, só quando sobra um número inteiro, com DDD. O 55 também é o DDD de Santa Maria.
    hasCountryCode(text) {
        const digits = text.replace(/\D/g, '');

        return digits.startsWith('55') && (text.includes('+') || /^55\d{10,11}$/.test(digits));
    },
});
