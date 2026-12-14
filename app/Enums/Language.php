<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Language: string implements HasLabel
{
    case EN = 'en';
    case SL = 'sl';

    public function getLabel(): string
    {
        return match ($this) {
            self::EN => 'English',
            self::SL => 'Slovenščina',
        };
    }
}
