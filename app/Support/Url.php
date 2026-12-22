<?php

namespace App\Support;

class Url
{
    public static function route(string $name, array $params = []): string
    {
        $filtered = [];
        foreach ($params as $key => $value) {
            if ($value !== null && $value !== '') {
                $filtered[$key] = $value;
            }
        }

        return route($name, $filtered);
    }
}
