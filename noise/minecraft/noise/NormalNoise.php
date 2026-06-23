<?php

declare(strict_types=1);

namespace lolfosjo\voverworld\generator\noise\minecraft\noise;

use lolfosjo\voverworld\util\math\RandomSourceProvider;

class NormalNoise {
    private const INPUT_FACTOR = 1.0181268882175227;

    private PerlinNoise $first;
    private PerlinNoise $second;
    private float $valueFactor;
    private float $maxValue;

    public function __construct(RandomSourceProvider $random, int $firstOctave, array $amplitudes) {
        // Amplituden als float[] übergeben – wir konvertieren sie in double
        $octaveAmplitudes = array_map('floatval', $amplitudes);
        $min = PHP_INT_MAX;
        $max = PHP_INT_MIN;

        foreach ($octaveAmplitudes as $i => $amp) {
            if ($amp != 0.0) {
                $min = min($min, $i);
                $max = max($max, $i);
            }
        }

        $this->first = new PerlinNoise($random, $firstOctave, $octaveAmplitudes);
        $this->second = new PerlinNoise($random, $firstOctave, $octaveAmplitudes);
        $this->valueFactor = 1.0 / 6.0 / self::expectedDeviation($max - $min);
        $this->maxValue = ($this->first->maxValue() + $this->second->maxValue()) * $this->valueFactor;
    }

    public function getValue(float $x, float $y, float $z): float {
        $x2 = $x * self::INPUT_FACTOR;
        $y2 = $y * self::INPUT_FACTOR;
        $z2 = $z * self::INPUT_FACTOR;
        return (float)(($this->first->getValue($x, $y, $z) + $this->second->getValue($x2, $y2, $z2)) * $this->valueFactor);
    }

    public function getMax(): float {
        return $this->maxValue;
    }

    private static function expectedDeviation(int $octaveSpan): float {
        return 0.1 * (1.0 + 1.0 / ($octaveSpan + 1.0));
    }
}