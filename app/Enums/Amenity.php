<?php

namespace App\Enums;

/**
 * Comodidades do veículo, na ordem em que aparecem no Figma.
 */
enum Amenity: string
{
    case Internet = 'internet';
    case Toilet = 'toilet';
    case PowerOutlet = 'power_outlet';
    case AirConditioning = 'air_conditioning';
    case Fridge = 'fridge';
    case Heating = 'heating';
    case Video = 'video';

    public function label(): string
    {
        return match ($this) {
            self::Internet => 'Internet',
            self::Toilet => 'WC',
            self::PowerOutlet => 'Tomada',
            self::AirConditioning => 'Ar Condicionado',
            self::Fridge => 'Geladeira',
            self::Heating => 'Calefação',
            self::Video => 'Vídeo',
        };
    }

    /**
     * Componente em resources/views/components/icon.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Internet => 'icon.wifi',
            self::Toilet => 'icon.toilet',
            self::PowerOutlet => 'icon.plug',
            self::AirConditioning => 'icon.air',
            self::Fridge => 'icon.drink',
            self::Heating => 'icon.fire',
            self::Video => 'icon.tv',
        };
    }
}
