<?php

namespace App\Services;

use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Busca o endereço de um CEP no ViaCEP (https://viacep.com.br), que é gratuito e não pede cadastro.
 */
class ZipCodeLookup
{
    /** Dá tempo de preencher o resto do cadastro. */
    private const FAILURE_MINUTES = 30;

    /**
     * Devolve null quando o CEP não existe. A resposta fica guardada por um dia.
     *
     * @return array{street: string, city: string, state: string}|null
     *
     * @throws HttpClientException Quando o ViaCEP não responde.
     */
    public function find(string $zipCode): ?array
    {
        try {
            // O cache não guarda null, então um CEP que não existe fica como false.
            $address = Cache::remember("zip-code:{$zipCode}", now()->addDay(), fn () => $this->fetch($zipCode) ?? false);
        } catch (HttpClientException $exception) {
            Cache::put($this->failureKey($zipCode), true, now()->addMinutes(self::FAILURE_MINUTES));

            throw $exception;
        }

        Cache::forget($this->failureKey($zipCode));

        return $address ?: null;
    }

    /**
     * Para conferir ao salvar. Se o ViaCEP não responde, vale o endereço digitado.
     *
     * Só uma pessoa salva por vez, então as outras esperariam junto. Por isso, depois de a busca da tela falhar, ele não é consultado de novo.
     */
    public function doesNotExist(string $zipCode): bool
    {
        if (Cache::has($this->failureKey($zipCode))) {
            return false;
        }

        try {
            return $this->find($zipCode) === null;
        } catch (HttpClientException) {
            return false;
        }
    }

    private function failureKey(string $zipCode): string
    {
        return "zip-code-failure:{$zipCode}";
    }

    /**
     * @return array{street: string, city: string, state: string}|null
     */
    private function fetch(string $zipCode): ?array
    {
        $response = Http::timeout(3)
            // No Windows, o PHP vem sem a lista de certificados confiáveis. Esta opção usa a do próprio Windows.
            ->withOptions(['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]])
            ->get("https://viacep.com.br/ws/{$zipCode}/json/")
            ->throw();

        $address = $response->json();

        if (isset($address['erro'])) {
            return null;
        }

        if (! isset($address['localidade'], $address['uf'])) {
            throw new RequestException($response);
        }

        return [
            'street' => $address['logradouro'] ?? '',
            'city' => $address['localidade'],
            'state' => $address['uf'],
        ];
    }
}
