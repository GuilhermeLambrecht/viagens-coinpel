<x-drawer.form title="Cliente" module="clients" :record="$client" :name="$client->name">
    @include('clients.fields', ['autofocus' => true])
</x-drawer.form>
