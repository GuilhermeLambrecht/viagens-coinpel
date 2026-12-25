<?php

namespace App\Http\Requests\Concerns;

trait RemovesPunctuation
{
    /**
     * Para campos aceitos com ou sem pontuação, e salvos só com os números.
     */
    private function removePunctuation(string ...$fields): void
    {
        foreach ($fields as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => preg_replace('/[\s().-]/', '', $this->input($field))]);
            }
        }
    }

    /**
     * Um telefone copiado do WhatsApp vem com o +55. Sem o sinal, só é o código do Brasil se ainda sobrar um número inteiro, com DDD.
     * Se sobrarem 10 números começando com 9, também pode ser um celular do DDD 55 com um número a mais, e o telefone é recusado.
     */
    private function removeCountryCode(string $field): void
    {
        if (is_string($this->input($field))) {
            $this->merge([$field => preg_replace('/^(\+55|55(?=\d{11}$|[1-8]\d{9}$))/', '', $this->input($field))]);
        }
    }
}
