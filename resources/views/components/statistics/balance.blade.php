@props(['balance'])

{{-- Os quatro cartões das contas de uma viagem ou de um ano. O prejuízo aparece em vermelho. --}}
<x-statistics.card label="Recebido" :value="$balance->received()" long />
<x-statistics.card label="Falta receber" :value="$balance->toReceive()" long />
<x-statistics.card label="Custos" :value="$balance->costs()" long />
<x-statistics.card label="Lucro" :value="$balance->profit()" :alert="$balance->isLoss()" long />
