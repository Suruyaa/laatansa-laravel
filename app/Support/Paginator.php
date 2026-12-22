<?php

namespace App\Support;

class Paginator
{
    public static function pages($paginator, int $leftEdge = 1, int $rightEdge = 1, int $leftCurrent = 2, int $rightCurrent = 2): array
    {
        $last = max(1, $paginator->lastPage());
        $current = $paginator->currentPage();

        $included = [];
        for ($p = 1; $p <= min($leftEdge, $last); $p++) {
            $included[$p] = true;
        }
        for ($p = max(1, $current - $leftCurrent); $p <= min($last, $current + $rightCurrent); $p++) {
            $included[$p] = true;
        }
        for ($p = max(1, $last - $rightEdge + 1); $p <= $last; $p++) {
            $included[$p] = true;
        }

        ksort($included);
        $result = [];
        $prev = 0;
        foreach (array_keys($included) as $p) {
            if ($prev > 0 && $p > $prev + 1) {
                $result[] = null;
            }
            $result[] = $p;
            $prev = $p;
        }

        return $result;
    }
}
