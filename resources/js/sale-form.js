const MAX_INSTALLMENTS = 12;

const currency = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

const format = (cents) => currency.format(cents / 100);

/** "R$ 1.250,5" vira 125050. */
const toCents = (text) => {
    const [reais, cents = ''] = text.replace(/[^\d,]/g, '').split(',');

    return Number(reais) * 100 + Number(cents.padEnd(2, '0'));
};

/** O mesmo dia, alguns meses depois. De 31/01, um mês depois é o último dia de fevereiro. */
const addMonths = (date, months) => {
    const [year, month, day] = date.split('-').map(Number);
    const lastDay = new Date(Date.UTC(year, month + months, 0)).getUTCDate();

    return new Date(Date.UTC(year, month - 1 + months, Math.min(day, lastDay))).toISOString().slice(0, 10);
};

/**
 * Venda: mostra o que foi escolhido e divide o que o cliente vai pagar. O servidor faz a mesma divisão ao salvar.
 */
export default (data) => ({
    ...data,
    purchase: '',
    format,

    init() {
        this.purchase = this.$refs.purchase.value;

        // Depois de um erro, os vencimentos voltam como estavam.
        if (this.summary && ! this.dueDates.length) {
            this.setInstallments(1);
        }

        // Quem ia pagar tudo agora continua pagando tudo, mesmo com outro desconto ou outra compra.
        this.$watch('total', (total, before) => {
            if (total > 0 && before > 0 && toCents(this.downPayment) === before) {
                this.payAll();
            }
        });
    },

    choose(purchase) {
        const lastDay = this.lastDay;
        this.purchase = purchase;

        // Outra viagem tem outro prazo.
        if (this.summary && (this.lastDay !== lastDay || ! this.dueDates.length)) {
            this.setInstallments(1);
        }
    },

    // O espaço depois do "R$" é de um tipo especial, que não quebra a linha, mas o servidor não reconheceria.
    payAll() {
        this.downPayment = format(this.total).replace(/\s/g, ' ');
    },

    get summary() {
        return this.summaries[this.purchase];
    },

    get seen() {
        return this.purchase === this.unchecked?.purchase ? this.unchecked.seen : null;
    },

    get total() {
        return (this.summary?.price ?? 0) - toCents(this.discount);
    },

    get rest() {
        return this.total - toCents(this.downPayment);
    },

    get hasDownPayment() {
        return this.total > 0 && this.rest < this.total;
    },

    get discountProblem() {
        return this.total < 0 ? 'O desconto não pode passar do preço.' : '';
    },

    get downPaymentProblem() {
        return this.total > 0 && this.rest < 0 ? `A entrada não pode passar do total, ${format(this.total)}.` : '';
    },

    get balance() {
        if (this.discountProblem || this.downPaymentProblem) {
            return this.discountProblem || this.downPaymentProblem;
        }

        if (this.total === 0) {
            return 'Nada a pagar.';
        }

        if (this.rest === 0) {
            return `Total de ${format(this.total)}, pago na hora da venda.`;
        }

        return `Total de ${format(this.total)}.` + (this.hasDownPayment ? ` Depois da entrada, faltam ${format(this.rest)}.` : '');
    },

    // O dia da saída.
    get lastDay() {
        return this.summary?.lastDay ?? this.today;
    },

    // Uma por mês, e a última até o dia da saída.
    dueDate(number) {
        const date = addMonths(this.today, number);

        return date < this.lastDay ? date : this.lastDay;
    },

    get maxInstallments() {
        let count = 1;

        while (count < MAX_INSTALLMENTS && this.dueDate(count) < this.lastDay) {
            count++;
        }

        return count;
    },

    setInstallments(count) {
        this.dueDates = Array.from({ length: count }, (_, index) => this.dueDate(index + 1));
    },

    // Os centavos que sobram vão para as primeiras.
    amount(index) {
        const count = this.dueDates.length;

        return Math.floor(this.rest / count) + (index < this.rest % count ? 1 : 0);
    },

    installmentsLabel(count) {
        return `${count}x de ${this.rest % count ? 'até ' : ''}${format(Math.ceil(this.rest / count))}`;
    },
});
