<?php

declare(strict_types=1);

namespace lolfosjo\voverworld\generator\noise\minecraft\noise;

use lolfosjo\voverworld\util\math\MathHelper;
use lolfosjo\voverworld\util\math\RandomSourceProvider;

class PerlinNoiseSampler extends Noise {
    public function __construct(RandomSourceProvider $random) {
        parent::__construct($random);
    }

    public function sample(float $x, float $y, float $z, float $d, float $e): float {
        $x += $this->originX;
        $y += $this->originY;
        $z += $this->originZ;

        $xi = MathHelper::floor($x) & 0xFF;
        $yi = MathHelper::floor($y) & 0xFF;
        $zi = MathHelper::floor($z) & 0xFF;

        $xf = $x - (float)MathHelper::floor($x);
        $yf = $y - (float)MathHelper::floor($y);
        $zf = $z - (float)MathHelper::floor($z);

        $u = MathHelper::smoothStep($xf);
        $v = MathHelper::smoothStep($yf);
        $w = MathHelper::smoothStep($zf);

        $a = $this->lookup($xi) + $yi;
        $aa = $this->lookup($a) + $zi;
        $ab = $this->lookup($a + 1) + $zi;
        $b = $this->lookup($xi + 1) + $yi;
        $ba = $this->lookup($b) + $zi;
        $bb = $this->lookup($b + 1) + $zi;

        $g1 = MathHelper::dot(MathHelper::GRADIENTS[$this->lookup($aa) % 16], $xf, $yf, $zf);
        $g2 = MathHelper::dot(MathHelper::GRADIENTS[$this->lookup($ba) % 16], $xf - 1.0, $yf, $zf);
        $g3 = MathHelper::dot(MathHelper::GRADIENTS[$this->lookup($ab) % 16], $xf, $yf - 1.0, $zf);
        $g4 = MathHelper::dot(MathHelper::GRADIENTS[$this->lookup($bb) % 16], $xf - 1.0, $yf - 1.0, $zf);
        $g5 = MathHelper::dot(MathHelper::GRADIENTS[$this->lookup($aa + 1) % 16], $xf, $yf, $zf - 1.0);
        $g6 = MathHelper::dot(MathHelper::GRADIENTS[$this->lookup($ba + 1) % 16], $xf - 1.0, $yf, $zf - 1.0);
        $g7 = MathHelper::dot(MathHelper::GRADIENTS[$this->lookup($ab + 1) % 16], $xf, $yf - 1.0, $zf - 1.0);
        $g8 = MathHelper::dot(MathHelper::GRADIENTS[$this->lookup($bb + 1) % 16], $xf - 1.0, $yf - 1.0, $zf - 1.0);

        $l1 = MathHelper::lerp($u, $g1, $g2);
        $l2 = MathHelper::lerp($u, $g3, $g4);
        $l3 = MathHelper::lerp($u, $g5, $g6);
        $l4 = MathHelper::lerp($u, $g7, $g8);

        $l5 = MathHelper::lerp($v, $l1, $l2);
        $l6 = MathHelper::lerp($v, $l3, $l4);

        return MathHelper::lerp($w, $l5, $l6);
    }
}