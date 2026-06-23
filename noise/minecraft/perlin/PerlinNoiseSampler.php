<?php

declare(strict_types=1);

namespace lolfosjo\voverworld\generator\noise\minecraft\perlin;

use lolfosjo\voverworld\util\math\RandomSourceProvider;
use lolfosjo\voverworld\generator\noise\minecraft\noise\Noise;

class PerlinNoiseSampler extends Noise {
    private const FLAT_SIMPLEX_GRAD = [
        1, 1, 0, 0,
        -1, 1, 0, 0,
        1, -1, 0, 0,
        -1, -1, 0, 0,
        1, 0, 1, 0,
        -1, 0, 1, 0,
        1, 0, -1, 0,
        -1, 0, -1, 0,
        0, 1, 1, 0,
        0, -1, 1, 0,
        0, 1, -1, 0,
        0, -1, -1, 0,
        1, 1, 0, 0,
        0, -1, 1, 0,
        -1, 1, 0, 0,
        0, -1, -1, 0,
    ];

    public function __construct(RandomSourceProvider $random) {
        parent::__construct($random);
    }

    /**
     * Haupt‑Sample‑Methode mit 5 Parametern (x, y, z, yAmplification, minY).
     */
    public function sample(float $x, float $y, float $z, float $yAmplification, float $minY): float {
        $offsetX = $x + $this->originX;
        $offsetY = $y + $this->originY;
        $offsetZ = $z + $this->originZ;
        $floorX = floor($offsetX);
        $floorY = floor($offsetY);
        $floorZ = floor($offsetZ);
        $localX = $offsetX - $floorX;
        $localY = $offsetY - $floorY;
        $localZ = $offsetZ - $floorZ;
        $yOffset = 0.0;
        if ($yAmplification != 0.0) {
            $yClamp = ($minY >= 0.0 && $minY < $localY) ? $minY : $localY;
            $yOffset = floor($yClamp / $yAmplification + 1.0E-7) * $yAmplification;
        }
        return $this->sampleInternal(
            (int)$floorX,
            (int)$floorY,
            (int)$floorZ,
            $localX,
            $localY - $yOffset,
            $localZ,
            $localY
        );
    }

    private function sampleInternal(
        int $sectionX,
        int $sectionY,
        int $sectionZ,
        float $localX,
        float $localY,
        float $localZ,
        float $fadeLocalY
    ): float {
        $perm = $this->permutations;
        $var0 = $sectionX & 0xFF;
        $var1 = ($sectionX + 1) & 0xFF;
        $var2 = $perm[$var0] & 0xFF;
        $var3 = $perm[$var1] & 0xFF;
        $var4 = ($var2 + $sectionY) & 0xFF;
        $var5 = ($var3 + $sectionY) & 0xFF;
        $var6 = ($var2 + $sectionY + 1) & 0xFF;
        $var7 = ($var3 + $sectionY + 1) & 0xFF;
        $var8 = $perm[$var4] & 0xFF;
        $var9 = $perm[$var5] & 0xFF;
        $var10 = $perm[$var6] & 0xFF;
        $var11 = $perm[$var7] & 0xFF;

        $var12 = ($var8 + $sectionZ) & 0xFF;
        $var13 = ($var9 + $sectionZ) & 0xFF;
        $var14 = ($var10 + $sectionZ) & 0xFF;
        $var15 = ($var11 + $sectionZ) & 0xFF;
        $var16 = ($var8 + $sectionZ + 1) & 0xFF;
        $var17 = ($var9 + $sectionZ + 1) & 0xFF;
        $var18 = ($var10 + $sectionZ + 1) & 0xFF;
        $var19 = ($var11 + $sectionZ + 1) & 0xFF;

        $var20 = ($perm[$var12] & 15) << 2;
        $var21 = ($perm[$var13] & 15) << 2;
        $var22 = ($perm[$var14] & 15) << 2;
        $var23 = ($perm[$var15] & 15) << 2;
        $var24 = ($perm[$var16] & 15) << 2;
        $var25 = ($perm[$var17] & 15) << 2;
        $var26 = ($perm[$var18] & 15) << 2;
        $var27 = ($perm[$var19] & 15) << 2;

        $xMinusOne = $localX - 1.0;
        $yMinusOne = $localY - 1.0;
        $zMinusOne = $localZ - 1.0;

        $grad000 = self::FLAT_SIMPLEX_GRAD[$var20] * $localX
                 + self::FLAT_SIMPLEX_GRAD[$var20 | 1] * $localY
                 + self::FLAT_SIMPLEX_GRAD[$var20 | 2] * $localZ;
        $grad100 = self::FLAT_SIMPLEX_GRAD[$var21] * $xMinusOne
                 + self::FLAT_SIMPLEX_GRAD[$var21 | 1] * $localY
                 + self::FLAT_SIMPLEX_GRAD[$var21 | 2] * $localZ;
        $grad010 = self::FLAT_SIMPLEX_GRAD[$var22] * $localX
                 + self::FLAT_SIMPLEX_GRAD[$var22 | 1] * $yMinusOne
                 + self::FLAT_SIMPLEX_GRAD[$var22 | 2] * $localZ;
        $grad110 = self::FLAT_SIMPLEX_GRAD[$var23] * $xMinusOne
                 + self::FLAT_SIMPLEX_GRAD[$var23 | 1] * $yMinusOne
                 + self::FLAT_SIMPLEX_GRAD[$var23 | 2] * $localZ;
        $grad001 = self::FLAT_SIMPLEX_GRAD[$var24] * $localX
                 + self::FLAT_SIMPLEX_GRAD[$var24 | 1] * $localY
                 + self::FLAT_SIMPLEX_GRAD[$var24 | 2] * $zMinusOne;
        $grad101 = self::FLAT_SIMPLEX_GRAD[$var25] * $xMinusOne
                 + self::FLAT_SIMPLEX_GRAD[$var25 | 1] * $localY
                 + self::FLAT_SIMPLEX_GRAD[$var25 | 2] * $zMinusOne;
        $grad011 = self::FLAT_SIMPLEX_GRAD[$var26] * $localX
                 + self::FLAT_SIMPLEX_GRAD[$var26 | 1] * $yMinusOne
                 + self::FLAT_SIMPLEX_GRAD[$var26 | 2] * $zMinusOne;
        $grad111 = self::FLAT_SIMPLEX_GRAD[$var27] * $xMinusOne
                 + self::FLAT_SIMPLEX_GRAD[$var27 | 1] * $yMinusOne
                 + self::FLAT_SIMPLEX_GRAD[$var27 | 2] * $zMinusOne;

        $fadeX = $localX * $localX * $localX * ($localX * ($localX * 6.0 - 15.0) + 10.0);
        $fadeY = $fadeLocalY * $fadeLocalY * $fadeLocalY * ($fadeLocalY * ($fadeLocalY * 6.0 - 15.0) + 10.0);
        $fadeZ = $localZ * $localZ * $localZ * ($localZ * ($localZ * 6.0 - 15.0) + 10.0);

        $x00 = $grad000 + $fadeX * ($grad100 - $grad000);
        $x10 = $grad010 + $fadeX * ($grad110 - $grad010);
        $x01 = $grad001 + $fadeX * ($grad101 - $grad001);
        $x11 = $grad011 + $fadeX * ($grad111 - $grad011);
        $y0  = $x00 + $fadeY * ($x10 - $x00);
        $y1  = $x01 + $fadeY * ($x11 - $x01);
        return $y0 + $fadeZ * ($y1 - $y0);
    }
}