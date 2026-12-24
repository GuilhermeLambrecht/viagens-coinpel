const UNITS = [
    ['dia', 24 * 60],
    ['hora', 60],
    ['minuto', 1],
];

const list = new Intl.ListFormat('pt-BR');

/**
 * Tempo entre a saída e a chegada, como "1 dia, 2 horas e 30 minutos". Fica vazio enquanto falta um dado ou a chegada é antes da saída.
 */
const durationBetween = (departure, arrival) => {
    // O "Z" evita que uma mudança de fuso conte uma hora a mais ou a menos.
    let minutes = (Date.parse(`${arrival}Z`) - Date.parse(`${departure}Z`)) / 60000;

    if (! (minutes > 0)) {
        return '';
    }

    return list.format(UNITS.flatMap(([name, size]) => {
        const amount = Math.floor(minutes / size);
        minutes %= size;

        return amount ? `${amount} ${name}${amount > 1 ? 's' : ''}` : [];
    }));
};

/**
 * Página da viagem: mostra a duração, os lugares do veículo e a matrícula do motorista escolhidos.
 */
export default (data) => ({
    ...data,
    duration: '',

    init() {
        this.updateDuration();
        this.$root.querySelector('[aria-invalid=true]')?.focus();
    },

    updateDuration() {
        const moment = (name) => `${this.field(`${name}_date`)}T${this.field(`${name}_time`)}`;

        this.duration = durationBetween(moment('departure'), moment('arrival'));
    },

    field(name) {
        return this.$root.elements[name].value;
    },
});
