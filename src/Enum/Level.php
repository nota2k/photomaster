<?php

namespace App\Enum;

enum Level: string
{
    case Beginner = 'debutant';
    case Amateur = 'amateur';
    case Advanced = 'avance';
    case Expert = 'expert';

    public function label(): string
    {
        return match ($this) {
            self::Beginner => 'Debutant',
            self::Amateur => 'Amateur',
            self::Advanced => 'Avance',
            self::Expert => 'Expert',
        };
    }
}
