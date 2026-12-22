{{-- Campos no tamanho usado em páginas inteiras, como o detalhe da viagem. --}}
<x-layouts.app title="Componentes: formulário">
    <x-slot:toolbar>
        <x-button variant="light" :href="route('preview.list')" class="w-28">Voltar</x-button>
    </x-slot:toolbar>

    <div class="flex flex-col gap-5 p-4 lg:px-[30px]">
        <x-status-select
            name="status"
            label="Status da viagem"
            value="in_progress"
            :options="[
                'in_progress' => ['label' => 'Em andamento', 'color' => 'bg-warning'],
                'completed' => ['label' => 'Concluída', 'color' => 'bg-success'],
                'canceled' => ['label' => 'Cancelada', 'color' => 'bg-danger'],
            ]"
        />

        <div class="grid gap-x-[70px] gap-y-5 lg:grid-cols-[542fr_576fr]">
            <x-input size="lg" name="trip_name" label="Nome da viagem" value="ChocoFest" />
            <x-select size="lg" name="rule" label="Regra" value="tourism" :options="['tourism' => 'Turismo', 'college' => 'Faculdade']" />
            <x-input size="lg" name="origin" label="Origem" value="Pelotas" />
            <x-input size="lg" name="passengers" label="Número de passageiros" value="35" disabled />
        </div>

        <div class="flex flex-col gap-5 sm:flex-row">
            <x-button class="sm:w-[330px]">Salvar alterações</x-button>
            <x-button variant="outline" class="sm:w-[330px]">Cancelar</x-button>
        </div>
    </div>
</x-layouts.app>
