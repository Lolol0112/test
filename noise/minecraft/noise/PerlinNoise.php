<?php

declare(strict_types=1);

namespace lolfosjo\voverworld\generator\noise\minecraft\noise;

use lolfosjo\voverworld\util\math\MathHelper;
use lolfosjo\voverworld\util\math\RandomSourceProvider;

class PerlinNoise {
    /** @var PerlinNoiseSampler[] */
    private array $noiseLevels;
    private array $amplitudes;
    private float $lowestFreqInputFactor;
    private float $lowestFreqValueFactor;
    private float $maxValue;

    public function __construct(RandomSourceProvider $random, int $firstOctave, array $amplitudes) {
        $this->amplitudes = $amplitudes;
        $octaves = count($amplitudes);
        $zeroOctaveIndex = -$firstOctave;
        $this->noiseLevels = array_fill(0, $octaves, null);

        $zeroOctave = new PerlinNoiseSampler($random);
        if ($zeroOctaveIndex >= 0 && $zeroOctaveIndex < $octaves) {
            $amplitude = $amplitudes[$zeroOctaveIndex];
            if ($amplitude != 0.0) {
                $this->noiseLevels[$zeroOctaveIndex] = $zeroOctave;
            }
        }

        for ($ix = $zeroOctaveIndex - 1; $ix >= 0; --$ix) {
            if ($ix < $octaves) {
                if ($amplitudes[$ix] != 0.0) {
                    $this->noiseLevels[$ix] = new PerlinNoiseSampler($random);
                } else {
                    $this->skipOctave($random);
                }
            } else {
                $this->skipOctave($random);
            }
        }

        $this->lowestFreqInputFactor = pow(2.0, -$zeroOctaveIndex);
        $this->lowestFreqValueFactor = pow(2.0, $octaves - 1) / (pow(2.0, $octaves) - 1.0);
        $this->maxValue = $this->edgeValue(2.0);
    }

    private function skipOctave(RandomSourceProvider $random): void {
        $random->setSeed(Noise::$SKIP_262->nextSeed($random->getSeed()));
    }

    public function getValue(float $x, float $y, float $z): float {
        $value = 0.0;
        $factor = $this->lowestFreqInputFactor;
        $valueFactor = $this->lowestFreqValueFactor;

        for ($i = 0; $i < count($this->noiseLevels); $i++) {
            $noise = $this->noiseLevels[$i];
            if ($noise !== null) {
                $noiseValue = $noise->sample(
                    MathHelper::maintainPrecision($x * $factor),
                    MathHelper::maintainPrecision($y * $factor),
                    MathHelper::maintainPrecision($z * $factor),
                    0.0,
                    0.0
                );
                $value += $this->amplitudes[$i] * $noiseValue * $valueFactor;
            }
            $factor *= 2.0;
            $valueFactor /= 2.0;
        }
        return $value;
    }

    private function edgeValue(float $noiseValue): float {
        $value = 0.0;
        $valueFactor = $this->lowestFreqValueFactor;

        for ($i = 0; $i < count($this->noiseLevels); $i++) {
            $noise = $this->noiseLevels[$i];
            if ($noise !== null) {
                $value += $this->amplitudes[$i] * $noiseValue * $valueFactor;
            }
            $valueFactor /= 2.0;
        }
        return $value;
    }

    public function maxValue(): float {
        return $this->maxValue;
    }
}