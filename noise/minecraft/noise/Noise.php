<?php

declare(strict_types=1);

namespace lolfosjo\voverworld\generator\noise\minecraft\noise;

use lolfosjo\voverworld\util\math\LCG;
use lolfosjo\voverworld\util\math\RandomSourceProvider;

abstract class Noise {
    public static LCG $SKIP_262;

    public readonly float $originX;
    public readonly float $originY;
    public readonly float $originZ;
    protected array $permutations = [];

    public function __construct(RandomSourceProvider $random) {
        $this->originX = $random->nextDouble() * 256.0;
        $this->originY = $random->nextDouble() * 256.0;
        $this->originZ = $random->nextDouble() * 256.0;

        for ($i = 0; $i < 256; ++$i) {
            $this->permutations[$i] = $i;
        }

        for ($index = 0; $index < 256; ++$index) {
            $randomIndex = $random->nextBoundedInt(255 - $index) + $index;
            $temp = $this->permutations[$index];
            $this->permutations[$index] = $this->permutations[$randomIndex];
            $this->permutations[$randomIndex] = $temp;
        }
    }

    protected function lookup(int $hash): int {
        return $this->permutations[$hash & 0xFF] & 0xFF;
    }
}

// Initialisierung der statischen SKIP_262 (262 Schritte von Java's LCG)
Noise::$SKIP_262 = LCG::$JAVA->combineSteps(262);