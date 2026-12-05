<?php declare(strict_types=1);

namespace Tests\Support;

use InvalidArgumentException;


final class PerformanceHelper
{
    /**
     * @return array{time: float, iterations: int, per_op_us: float, ops_per_sec: float}
     */
    public static function benchmark(callable $fn, int $iterations, int $warmup = 10): array
    {
        if ($iterations < 1) {
            throw new InvalidArgumentException('Iterations must be greater than zero');
        }

        for ($i = 0; $i < $warmup; $i++) {
            $fn();
        }

        $start = hrtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            $fn();
        }

        $elapsed = (hrtime(true) - $start) / 1e9;

        return [
            'time' => $elapsed,
            'iterations' => $iterations,
            'per_op_us' => round(($elapsed / $iterations) * 1e6, 4),
            'ops_per_sec' => round($iterations / $elapsed, 0),
        ];
    }
}
