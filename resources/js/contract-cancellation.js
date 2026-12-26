import { format, toCents } from './money';

/**
 * Cancelamento de um contrato: mostra quanto o cliente recebe de volta. O servidor faz a mesma conta ao salvar.
 */
export default (data) => ({
    ...data,

    // Em uma gaveta comprida, o que aparece ao cancelar ficaria escondido embaixo do botão "Salvar".
    choose(status) {
        this.status = status;

        // O x-show só mostra no próximo quadro.
        this.$nextTick(() => requestAnimationFrame(() => this.$root.scrollIntoView({ block: 'nearest' })));
    },

    get isCanceling() {
        return this.status === 'canceled';
    },

    get refund() {
        return this.received - toCents(this.fee);
    },

    get feeProblem() {
        return this.refund < 0 ? `A multa não pode passar do que o cliente já pagou, ${format(this.received)}.` : '';
    },

    get balance() {
        if (this.feeProblem) {
            return this.feeProblem;
        }

        return `O cliente já pagou ${format(this.received)}. ` + (this.refund > 0 ? `A devolver: ${format(this.refund)}.` : 'Nada a devolver.');
    },
});
