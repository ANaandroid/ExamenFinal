<?php

namespace App\Enums;

enum PetSpecies: string
{
    case Dog = 'perro';
    case Cat = 'gato';
    case Bird = 'ave';
    case Rabbit = 'conejo';
    case Rodent = 'roedor';
    case Reptile = 'reptil';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Dog => 'Perro',
            self::Cat => 'Gato',
            self::Bird => 'Ave',
            self::Rabbit => 'Conejo',
            self::Rodent => 'Roedor',
            self::Reptile => 'Reptil',
            self::Other => 'Otro',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Dog => '🐶',
            self::Cat => '🐱',
            self::Bird => '🐦',
            self::Rabbit => '🐰',
            self::Rodent => '🐹',
            self::Reptile => '🦎',
            self::Other => '🐾',
        };
    }
}
