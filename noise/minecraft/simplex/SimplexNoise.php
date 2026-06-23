<?php
declare(strict_types=1);

namespace lolfosjo\voverworld\generator\noise\minecraft\simplex;

use lolfosjo\voverworld\util\math\RandomSourceProvider;
use lolfosjo\voverworld\util\math\NukkitRandom;   // <-- neu
use lolfosjo\voverworld\util\math\MathHelper;

class SimplexNoise {
    private array $amplitudes;
    /** @var SimplexNoiseSampler[] */
    private array $noiseLevels;
    private int $levels;
    private float $lowestFreqValueFactor;
    private float $lowestFreqInputFactor;
    private float $maxValue;

    public function __construct(RandomSourceProvider $random, int $firstOctave, array $amplitudes) {
        $this->amplitudes = array_map('floatval', $amplitudes);
        $this->levels = count($this->amplitudes);
        $this->noiseLevels = array_fill(0, $this->levels, null);
        $this->lowestFreqInputFactor = (float)pow(2.0, $firstOctave);
        $this->lowestFreqValueFactor = (float)(pow(2.0, $this->levels - 1) / (pow(2.0, $this->levels) - 1.0));

        for ($i = 0; $i < $this->levels; ++$i) {
            if ($this->amplitudes[$i] != 0.0) {
                $seed = $random->nextLong() + crc32("octave_" . ($firstOctave + $i));
                // Statt LCG verwenden wir einen einfachen Zufallsgenerator
                $newRandom = new NukkitRandom($seed);   // <-- korrigiert
                $this->noiseLevels[$i] = new SimplexNoiseSampler($newRandom);
            }
        }
        $this->maxValue = $this->edgeValue(2.0);
    }

    public function getValue(float $x, float $y, float $z): float {
        $value = 0.0;
        $factor = $this->lowestFreqInputFactor;
        $valueFactor = $this->lowestFreqValueFactor;

        for ($i = 0; $i < $this->levels; ++$i) {
            $noise = $this->noiseLevels[$i];
            if ($noise !== null) {
                $sample = $noise->sample3D(
                    MathHelper::maintainPrecision($x * $factor),
                    MathHelper::maintainPrecision($y * $factor),
                    MathHelper::maintainPrecision($z * $factor)
                );
                $value += $this->amplitudes[$i] * $sample * $valueFactor;
            }
            $factor *= 2.0;
            $valueFactor /= 2.0;
        }
        return $value;
    }

    private function edgeValue(float $input): float {
        $sum = 0.0;
        $valueFactor = $this->lowestFreqValueFactor;
        for ($i = 0; $i < $this->levels; ++$i) {
            $noise = $this->noiseLevels[$i];
            if ($noise !== null) {
                $sum += $this->amplitudes[$i] * $input * $valueFactor;
            }
            $valueFactor /= 2.0;
        }
        return $sum;
    }

    public function getMax(): float {
        return $this->maxValue;
    }
}