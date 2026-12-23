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
}
