<?php

namespace App\Http\Requests\Concerns;

trait ValidatesPhoto
{
    /**
     * O limite de 2 MB é o padrão do PHP para envio de arquivos.
     *
     * @return list<string>
     */
    private function photoRules(): array
    {
        return ['bail', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
    }

    /**
     * @return array<string, string>
     */
    private function photoMessages(): array
    {
        return [
            'photo.required' => 'Escolha uma foto.',
            'photo.image' => 'A foto deve ser uma imagem JPG, PNG ou WebP.',
            'photo.mimes' => 'A foto deve ser uma imagem JPG, PNG ou WebP.',
            'photo.max' => 'A foto deve ter até 2 MB.',
            'photo.uploaded' => 'A foto deve ter até 2 MB.',
        ];
    }
}
