<?php

namespace App\Enums;

enum CardDesign: string
{
    case Confetti = 'confetti';
    case Botanical = 'botanical';
    case Sunrise = 'sunrise';
    case Minimal = 'minimal';

    /**
     * Colours used to theme the card email to match the design in the app.
     *
     * @return array{background: string, gradient: string, ink: string}
     */
    public function palette(): array
    {
        return match ($this) {
            self::Confetti => ['background' => '#7c3aed', 'gradient' => 'linear-gradient(135deg, #7c3aed 0%, #db2777 50%, #f59e0b 100%)', 'ink' => '#ffffff'],
            self::Botanical => ['background' => '#2f6f4f', 'gradient' => 'linear-gradient(160deg, #1f4d3a 0%, #2f6f4f 55%, #8fbf9f 100%)', 'ink' => '#ffffff'],
            self::Sunrise => ['background' => '#f97316', 'gradient' => 'linear-gradient(180deg, #fde68a 0%, #fb923c 55%, #e11d48 100%)', 'ink' => '#1f1300'],
            self::Minimal => ['background' => '#f4f4f5', 'gradient' => 'linear-gradient(180deg, #ffffff 0%, #f4f4f5 100%)', 'ink' => '#18181b'],
        };
    }
}
