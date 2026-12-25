@props(['record'])

{{-- Fica no formulário de edição, para o RefuseOutdatedForm saber se o cadastro mudou depois que a página abriu. Volta igual depois de um erro. --}}
<input type="hidden" name="version" value="{{ request()->oldText('version', App\Http\Middleware\RefuseOutdatedForm::version($record)) }}">
