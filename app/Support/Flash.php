<?php

namespace App\Support;

class Flash
{
    public static function add(string $category, string $message): void
    {
        session()->push('_laatansa_flashes', [
            'category' => $category,
            'message' => $message,
        ]);
    }

    public static function pull(): array
    {
        $messages = session()->pull('_laatansa_flashes', []);

        return is_array($messages) ? $messages : [];
    }
}
