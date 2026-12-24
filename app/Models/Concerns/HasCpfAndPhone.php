<?php

namespace App\Models\Concerns;

trait HasCpfAndPhone
{
    /**
     * O CPF é salvo só com números e exibido como 048.247.100-06.
     */
    public function formattedCpf(): string
    {
        return preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', (string) $this->cpf);
    }

    /**
     * O telefone é salvo só com números e exibido como (53) 984492078.
     */
    public function formattedPhone(): string
    {
        return preg_replace('/^(\d{2})(\d+)$/', '($1) $2', (string) $this->phone);
    }

    /**
     * Para a busca: o CPF aparece duas vezes para ser encontrado com ou sem a pontuação.
     *
     * @return list<string>
     */
    public static function searchableCpf(): array
    {
        return ['cpf', "regexp_replace(cpf, '(...)(...)(...)(..)', '\\1.\\2.\\3-\\4')"];
    }

    /**
     * Para a busca: 53984492078, (53) 984492078 ou (53) 98449-2078.
     *
     * @return list<string>
     */
    protected function searchablePhone(): array
    {
        return [
            'phone',
            "regexp_replace(phone, '(..)(.+)', '(\\1) \\2')",
            "regexp_replace(phone, '(..)(.+)(....)', '(\\1) \\2-\\3')",
        ];
    }
}
