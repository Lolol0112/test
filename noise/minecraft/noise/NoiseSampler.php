<?php

declare(strict_types=1);

namespace lolfosjo\voverworld\generator\noise\minecraft\noise;

interface NoiseSampler {
    /**
     * Generiert Rauschen an der Stelle (x, y) mit vertikaler Verstärkung und Mindesthöhe.
     * (Entspricht der 4‑Parameter‑Methode in Java)
     */
    public function sample(float $x, float $y, float $yAmplification, float $minY): float;
}