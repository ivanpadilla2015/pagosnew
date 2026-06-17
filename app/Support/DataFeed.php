<?php

namespace App\Support;

class DataFeed
{
    public function sumDataSet(int $setId, int $index): int
    {
        $datasets = [
            1 => [24567, 18900, 32000],
            2 => [18234, 21500, 28900],
            3 => [15789, 23400, 19800],
        ];

        return $datasets[$setId][$index - 1] ?? 0;
    }
}
