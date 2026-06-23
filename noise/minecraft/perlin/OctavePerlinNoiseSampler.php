<?php

declare(strict_types=1);

namespace lolfosjo\voverworld\generator\noise\minecraft\perlin;

use lolfosjo\voverworld\util\math\RandomSourceProvider;
use lolfosjo\voverworld\util\math\Quad;
use lolfosjo\voverworld\generator\noise\minecraft\noise\NoiseSampler;
use lolfosjo\voverworld\generator\noise\minecraft\noise\Noise;

class OctavePerlinNoiseSampler implements NoiseSampler {
    public readonly float $lacunarity;
    public readonly float $persistence;
    private array $octaveSamplers;          // PerlinNoiseSampler[]
    private ?array $amplitudesArray = null; // float[]
    private int $octaveSamplersCount;

    private function __construct(array $octaveSamplers, float $persistence, float $lacunarity, ?array $amplitudesArray = null) {
        $this->octaveSamplers = $octaveSamplers;
        $this->persistence = $persistence;
        $this->lacunarity = $lacunarity;
        $this->amplitudesArray = $amplitudesArray;
        $this->octaveSamplersCount = count($octaveSamplers);
    }

    // === Factory‑Methoden ===

    /**
     * Erzeugt einen Generator mit einer festen Anzahl von Oktaven (alle Amplitude = 1.0).
     */
    public static function createFromOctaveCount(RandomSourceProvider $random, int $octaveCount): self {
        $samplers = [];
        for ($i = 0; $i < $octaveCount; $i++) {
            $samplers[] = new PerlinNoiseSampler($random);
        }
        return new self($samplers, 1.0, 1.0, null);
    }

    /**
     * Erzeugt einen Generator mit expliziten Amplituden pro Oktave (1.16.2+ Nether‑Stil).
     * @param int   $firstOctave  Start‑Oktave (kann negativ sein)
     * @param float[] $amplitudes Amplituden für jede Oktave
     */
    public static function createFromAmplitudes(RandomSourceProvider $random, int $firstOctave, array $amplitudes): self {
        $start = $firstOctave;
        $length = count($amplitudes);
        $samplers = array_fill(0, $length, null);

        // Null‑Oktave
        $zeroOctave = new PerlinNoiseSampler($random);
        if ($start >= 0 && $start < $length && $amplitudes[$start] != 0.0) {
            $samplers[$start] = $zeroOctave;
        }

        // Oktaven unterhalb von $start
        for ($idx = $start - 1; $idx >= 0; --$idx) {
            if ($idx < $length) {
                if ($amplitudes[$idx] != 0.0) {
                    $samplers[$idx] = new PerlinNoiseSampler($random);
                } else {
                    $random->setSeed(Noise::$SKIP_262->nextSeed($random->getSeed()));
                }
            } else {
                $random->setSeed(Noise::$SKIP_262->nextSeed($random->getSeed()));
            }
        }

        // Oktaven oberhalb von $start
        if ($start < $length - 1) {
            $noiseSeed = (int)($zeroOctave->sample(0.0, 0.0, 0.0, 0.0, 0.0) * 9.223372E18);
            $random->setSeed($noiseSeed);
            for ($l = $start + 1; $l < $length; ++$l) {
                if ($l >= 0) {
                    if ($amplitudes[$l] != 0.0) {
                        $samplers[$l] = new PerlinNoiseSampler($random);
                    } else {
                        $random->setSeed(Noise::$SKIP_262->nextSeed($random->getSeed()));
                    }
                } else {
                    $random->setSeed(Noise::$SKIP_262->nextSeed($random->getSeed()));
                }
            }
        }

        $persistence = pow(2.0, -$start);
        $lacunarity = pow(2.0, $length - 1) / (pow(2.0, $length) - 1.0);
        return new self($samplers, $persistence, $lacunarity, $amplitudes);
    }

    /**
     * Erzeugt einen Generator basierend auf einer Liste von Oktav‑Indizes (ältere Methode).
     * @param int[] $octaves Liste der gewünschten Oktaven (Indizes)
     */
    public static function createFromOctaves(RandomSourceProvider $random, array $octaves): self {
        $processed = self::processOctaves($octaves);
        $start = $processed->getFirst();   // = -octaves[0]
        $end   = $processed->getSecond();  // = octaves[last]
        $length = $processed->getThird();
        $octaveList = $processed->getFourth(); // die sortierte Liste

        $samplers = array_fill(0, $length, null);
        $zeroOctave = new PerlinNoiseSampler($random);

        // Setze den Null‑Oktav, falls 0 enthalten ist
        if ($end >= 0 && $end < $length && in_array(0, $octaveList, true)) {
            $samplers[$end] = $zeroOctave;
        }

        // Oberhalb von $end
        for ($idx = $end + 1; $idx < $length; ++$idx) {
            if ($idx >= 0 && in_array($end - $idx, $octaveList, true)) {
                $samplers[$idx] = new PerlinNoiseSampler($random);
            } else {
                $random->setSeed(Noise::$SKIP_262->nextSeed($random->getSeed()));
            }
        }

        // Unterhalb von $end
        if ($end > 0) {
            $noiseSeed = (int)($zeroOctave->sample(0.0, 0.0, 0.0, 0.0, 0.0) * 9.223372036854776E18);
            $random->setSeed($noiseSeed);
            for ($index = $end - 1; $index >= 0; --$index) {
                if ($index < $length && in_array($end - $index, $octaveList, true)) {
                    $samplers[$index] = new PerlinNoiseSampler($random);
                } else {
                    $random->setSeed(Noise::$SKIP_262->nextSeed($random->getSeed()));
                }
            }
        }

        $persistence = pow(2.0, $end);
        $lacunarity = 1.0 / (pow(2.0, $length) - 1.0);
        return new self($samplers, $persistence, $lacunarity, null);
    }

    // === Hilfsmethoden ===

    private static function processOctaves(array $octaves): Quad {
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
        return new Quad($start, $end, $length, $octaves);
    }

    private static function maintainPrecision(float $value): float {
        return $value - floor($value / 3.3554432E7 + 0.5) * 3.3554432E7;
    }

    // === Öffentliche Sample‑Methoden ===

    /**
     * 3‑Parameter‑Variante (x, y, z) – verwendet yAmplification=0, minY=0, useDefaultY=false.
     */
    public function sampleXYZ(float $x, float $y, float $z): float {
        return $this->sampleInternal($x, $y, $z, 0.0, 0.0, false);
    }

    /**
     * Implementiert das Interface NoiseSampler (4 Parameter).
     */
    public function sample(float $x, float $y, float $yAmplification, float $minY): float {
        return $this->sampleInternal($x, $y, 0.0, $yAmplification, $minY, false);
    }

    /**
     * Vollständige Sample‑Methode mit allen Parametern (wird von den anderen genutzt).
     */
    private function sampleInternal(float $x, float $y, float $z, float $yAmplification, float $minY, bool $useDefaultY): float {
        $noise = 0.0;
        $persistence = $this->persistence;
        $lacunarity = $this->lacunarity;
        $amplitudes = $this->amplitudesArray;

        for ($idx = 0; $idx < $this->octaveSamplersCount; $idx++) {
            $sampler = $this->octaveSamplers[$idx];
            if ($sampler !== null) {
                $sample = $sampler->sample(
                    self::maintainPrecision($x * $persistence),
                    $useDefaultY ? -$sampler->originY : self::maintainPrecision($y * $persistence),
                    self::maintainPrecision($z * $persistence),
                    $yAmplification * $persistence,
                    $minY * $persistence
                ) * $lacunarity;
                $noise += ($amplitudes !== null ? $amplitudes[$idx] : 1.0) * $sample;
            }
            $persistence /= 2.0;
            $lacunarity *= 2.0;
        }
        return $noise;
    }

    // === Getter ===

    public function getOctave(int $octave): ?PerlinNoiseSampler {
        return $this->octaveSamplers[$octave] ?? null;
    }

    public function getCount(): int {
        return $this->octaveSamplersCount;
    }
}