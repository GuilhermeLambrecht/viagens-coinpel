const currency = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

/** 125050 vira "R$ 1.250,50". O espaço depois do "R$" é de um tipo especial, que não quebra a linha. */
export const format = (cents) => currency.format(cents / 100);

/** "R$ 1.250,5" vira 125050. */
export const toCents = (text) => {
    const [reais, cents = ''] = text.replace(/[^\d,]/g, '').split(',');

    return Number(reais) * 100 + Number(cents.padEnd(2, '0'));
};
