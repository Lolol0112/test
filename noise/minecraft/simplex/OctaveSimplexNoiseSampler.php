<?php
declare(strict_types=1);

namespace lolfosjo\voverworld\generator\noise\minecraft\simplex;

use lolfosjo\voverworld\generator\noise\minecraft\noise\NoiseSampler;
use lolfosjo\voverworld\generator\noise\minecraft\noise\Noise;
use lolfosjo\voverworld\util\math\RandomSourceProvider;

class OctaveSimplexNoiseSampler implements NoiseSampler {
    public readonly float $lacunarity;
    public readonly float $persistence;
    /** @var SimplexNoiseSampler[] */
    private array $octaveSamplers;

    // Privater Konstruktor – wird nur von den Factory‑Methoden verwendet
    private function __construct(array $octaveSamplers, float $persistence, float $lacunarity) {
        $this->octaveSamplers = $octaveSamplers;
        $this->persistence = $persistence;
        $this->lacunarity = $lacunarity;
    }

    /**
     * Erzeugt einen Generator mit einer festen Anzahl von Oktaven (alle Amplitude = 1.0).
     */
    public static function createWithOctaveCount(RandomSourceProvider $random, int $octaveCount): self {
        $samplers = [];
        for ($i = 0; $i < $octaveCount; $i++) {
            $samplers[] = new SimplexNoiseSampler($random);
        }
        return new self($samplers, 1.0, 1.0);
    }

    /**
     * Erzeugt einen Generator basierend auf einer Liste von Oktav‑Indizes (wie in der Java‑Klasse).
     *
     * @param int[] $octaves Liste der gewünschten Oktaven (Indizes)
     */
    public static function createFromOctaves(RandomSourceProvider $random, array $octaves): self {
        sort($octaves);
        if (empty($octaves)) {
            throw new \InvalidArgumentException("Need some octaves!");
        }
        $start = -$octaves[0];
        $end = $octaves[count($octaves) - 1];
        $length = $start + $end + 1;
        if ($length < 1) {
            throw new \InvalidArgumentException("Total number of octaves needs to be >= 1");
        }

        $samplers = array_fill(0, $length, null);
        $simplex = new SimplexNoiseSampler($random);

        if ($end >= 0 && $end < $length && in_array(0, $octaves, true)) {
            $samplers[$end] = $simplex;
        }

        // Oberhalb der Null‑Oktave
        for ($idx = $end + 1; $idx < $length; ++$idx) {
            if ($idx >= 0 && in_array($end - $idx, $octaves, true)) {
                $samplers[$idx] = new SimplexNoiseSampler($random);
            } else {
                $random->setSeed(Noise::$SKIP_262->nextSeed($random->getSeed()));
            }
        }

        // Unterhalb der Null‑Oktave
        if ($end > 0) {
            $noiseSeed = (int)($simplex->sample3D($simplex->originX, $simplex->originY, $simplex->originZ) * 9.223372036854776E18);
            $random->setSeed($noiseSeed);
            for ($index = $end - 1; $index >= 0; --$index) {
                if ($index < $length && in_array($end - $index, $octaves, true)) {
                    $samplers[$index] = new SimplexNoiseSampler($random);
                } else {
                    $random->setSeed(Noise::$SKIP_262->nextSeed($random->getSeed()));
                }
            }
        }

        $persistence = pow(2.0, $end);
        $lacunarity = 1.0 / (pow(2.0, $length) - 1.0);
        return new self($samplers, $persistence, $lacunarity);
    }

    /**
     * 2D‑Sample mit optionalem zufälligen Offset.
     */
    public function sample2D(float $x, float $y, bool $useRandomOffset = false): float {
        $noise = 0.0;
        $persistence = $this->persistence;
        $lacunarity = $this->lacunarity;
        foreach ($this->octaveSamplers as $sampler) {
            if ($sampler !== null) {
                $noise += $sampler->sample2D(
                    $x * $persistence + ($useRandomOffset ? $sampler->originX : 0.0),
                    $y * $persistence + ($useRandomOffset ? $sampler->originY : 0.0)
                ) * $lacunarity;
            }
            $persistence /= 2.0;
            $lacunarity *= 2.0;
        }
        return $noise;
    }

    /**
     * Implementierung des NoiseSampler‑Interfaces (4 Parameter).
     * Ruft sample2D mit zufälligem Offset auf und skaliert.
     */
    public function sample(float $x, float $y, float $yAmplification, float $minY): float {
        return $this->sample2D($x, $y, true) * 0.55;
    }
}