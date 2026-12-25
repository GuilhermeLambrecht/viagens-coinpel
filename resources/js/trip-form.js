const UNITS = [
    ['dia', 24 * 60],
    ['hora', 60],
    ['minuto', 1],
];

const DAY = 24 * 60 * 60 * 1000;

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
 * Página da viagem: sugere a data de chegada e mostra a duração, os lugares do veículo, a matrícula e a CNH do motorista escolhidos.
 */
export default (data) => ({
    ...data,
    duration: '',
    suggested: '',

    init() {
        const { departure_date: departure, arrival_date: arrival } = this.$root.elements;

        // Com a duração de sempre, a chegada continua acompanhando a saída. Uma diferente foi a pessoa que escolheu.
        if (arrival.valueAsNumber === departure.valueAsNumber + this.days * DAY) {
            this.suggested = arrival.value;
        }

        this.updateDuration();
        this.$root.querySelector('[aria-invalid=true]')?.focus();
    },

    updateDuration() {
        const moment = (name) => `${this.field(`${name}_date`)}T${this.field(`${name}_time`)}`;

        this.duration = durationBetween(moment('departure'), moment('arrival'));
    },

    // A maioria das viagens chega no mesmo dia. Uma cópia repete quantos dias a original durou.
    suggestArrival(departure) {
        const arrival = this.$root.elements.arrival_date;

        // A data que a pessoa escolheu fica como está.
        if (arrival.value !== this.suggested) {
            return;
        }

        arrival.valueAsNumber = departure.valueAsNumber + this.days * DAY;
        this.suggested = arrival.value;
    },

    field(name) {
        return this.$root.elements[name].value;
    },
});
