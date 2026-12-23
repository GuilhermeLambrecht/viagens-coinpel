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
    /**
     * Devolve null quando o CEP não existe.
     * O endereço encontrado fica guardado por um dia, então salvar logo depois da busca não consulta de novo.
     *
     * @return array{street: string, city: string, state: string}|null
     *
     * @throws HttpClientException Quando o ViaCEP não responde.
     */
    public function find(string $zipCode): ?array
    {
        return Cache::remember("zip-code:{$zipCode}", now()->addDay(), fn () => $this->fetch($zipCode));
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
