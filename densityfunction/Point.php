<?php

declare(strict_types=1);

namespace lolfosjo\voverworld\generator\densityfunction;

/**
 * Data container for a spline point.
 */
final class Point
{
    public function __construct(
        public readonly float $location,
        public readonly Value $value,
        public readonly float $derivative
    ) {
    }
}