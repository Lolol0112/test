<?php
declare(strict_types=1);

namespace lolfosjo\voverworld\generator\noise\minecraft\simplex;

use lolfosjo\voverworld\generator\noise\minecraft\noise\Noise;
use lolfosjo\voverworld\util\math\RandomSourceProvider;
use lolfosjo\voverworld\util\math\MathHelper;

class SimplexNoiseSampler extends Noise {
    private const SQRT_3 = 1.7320508075688772;
    private const SKEW_FACTOR_2D = 0.3660254037844386;  // 0.5 * (sqrt(3) - 1)
    private const UNSKEW_FACTOR_2D = 0.21132486540518713; // (3 - sqrt(3)) / 6
    private const F3 = 0.3333333333333333;
    private const G3 = 0.16666666666666666;

    public function __construct(RandomSourceProvider $random) {
        parent::__construct($random);
    }

    public function sample2D(float $x, float $y): float {
        $hairyFactor = ($x + $y) * self::SKEW_FACTOR_2D;
        $hairyX = MathHelper::floor($x + $hairyFactor);
        $hairyZ = MathHelper::floor($y + $hairyFactor);
        $mixedHairyXz = (float)($hairyX + $hairyZ) * self::UNSKEW_FACTOR_2D;
        $diffXToXz = (float)$hairyX - $mixedHairyXz;
        $diffZToXz = (float)$hairyZ - $mixedHairyXz;
        $x0 = $x - $diffXToXz;
        $y0 = $y - $diffZToXz;
        $offsetSecondCornerX = 0;
        $offsetSecondCornerZ = 0;
        if ($x0 > $y0) {
            $offsetSecondCornerX = 1;
            $offsetSecondCornerZ = 0;
        } else {
            $offsetSecondCornerX = 0;
            $offsetSecondCornerZ = 1;
        }
        $x1 = $x0 - (float)$offsetSecondCornerX + self::UNSKEW_FACTOR_2D;
        $y1 = $y0 - (float)$offsetSecondCornerZ + self::UNSKEW_FACTOR_2D;
        $x3 = $x0 - 1.0 + 2.0 * self::UNSKEW_FACTOR_2D;
        $y3 = $y0 - 1.0 + 2.0 * self::UNSKEW_FACTOR_2D;
        $ii = $hairyX & 0xFF;
        $jj = $hairyZ & 0xFF;
        $gi0 = $this->lookup($ii + $this->lookup($jj)) % 12;
        $gi1 = $this->lookup($ii + $offsetSecondCornerX + $this->lookup($jj + $offsetSecondCornerZ)) % 12;
        $gi2 = $this->lookup($ii + 1 + $this->lookup($jj + 1)) % 12;
        $t0 = $this->cornerNoise3d($gi0, $x0, $y0, 0.0, 0.5);
        $t1 = $this->cornerNoise3d($gi1, $x1, $y1, 0.0, 0.5);
        $t2 = $this->cornerNoise3d($gi2, $x3, $y3, 0.0, 0.5);
        return 70.0 * ($t0 + $t1 + $t2);
    }

    public function sample3D(float $x, float $y, float $z): float {
        $skewFactor = ($x + $y + $z) * self::F3;
        $i = MathHelper::floor($x + $skewFactor);
        $j = MathHelper::floor($y + $skewFactor);
        $k = MathHelper::floor($z + $skewFactor);
        $unskewFactor = (float)($i + $j + $k) * self::G3;
        $x0 = $x - ((float)$i - $unskewFactor);
        $y0 = $y - ((float)$j - $unskewFactor);
        $z0 = $z - ((float)$k - $unskewFactor);
        $i1 = $j1 = $k1 = 0;
        $i2 = $j2 = $k2 = 0;
        if ($x0 >= $y0) {
            if ($y0 >= $z0) {
                $i1 = 1; $j1 = 0; $k1 = 0;
                $i2 = 1; $j2 = 1; $k2 = 0;
            } elseif ($x0 >= $z0) {
                $i1 = 1; $j1 = 0; $k1 = 0;
                $i2 = 1; $j2 = 0; $k2 = 1;
            } else {
                $i1 = 0; $j1 = 0; $k1 = 1;
                $i2 = 1; $j2 = 0; $k2 = 1;
            }
        } else {
            if ($y0 < $z0) {
                $i1 = 0; $j1 = 0; $k1 = 1;
                $i2 = 0; $j2 = 1; $k2 = 1;
            } elseif ($x0 < $z0) {
                $i1 = 0; $j1 = 1; $k1 = 0;
                $i2 = 0; $j2 = 1; $k2 = 1;
            } else {
                $i1 = 0; $j1 = 1; $k1 = 0;
                $i2 = 1; $j2 = 1; $k2 = 0;
            }
        }
        $x1 = $x0 - (float)$i1 + self::G3;
        $y1 = $y0 - (float)$j1 + self::G3;
        $z1 = $z0 - (float)$k1 + self::G3;
        $x2 = $x0 - (float)$i2 + self::F3;
        $y2 = $y0 - (float)$j2 + self::F3;
        $z2 = $z0 - (float)$k2 + self::F3;
        $x3 = $x0 - 1.0 + 0.5;
        $y3 = $y0 - 1.0 + 0.5;
        $z3 = $z0 - 1.0 + 0.5;
        $ii = $i & 0xFF;
        $jj = $j & 0xFF;
        $kk = $k & 0xFF;
        $gi0 = $this->lookup($ii + $this->lookup($jj + $this->lookup($kk))) % 12;
        $gi1 = $this->lookup($ii + $i1 + $this->lookup($jj + $j1 + $this->lookup($kk + $k1))) % 12;
        $gi2 = $this->lookup($ii + $i2 + $this->lookup($jj + $j2 + $this->lookup($kk + $k2))) % 12;
        $gi3 = $this->lookup($ii + 1 + $this->lookup($jj + 1 + $this->lookup($kk + 1))) % 12;
        $t0 = $this->cornerNoise3d($gi0, $x0, $y0, $z0, 0.6);
        $t1 = $this->cornerNoise3d($gi1, $x1, $y1, $z1, 0.6);
        $t2 = $this->cornerNoise3d($gi2, $x2, $y2, $z2, 0.6);
        $t3 = $this->cornerNoise3d($gi3, $x3, $y3, $z3, 0.6);
        return 32.0 * ($t0 + $t1 + $t2 + $t3);
    }

    private function cornerNoise3d(int $hash, float $x, float $y, float $z, float $max): float {
        $contribution = $max - $x * $x - $y * $y - $z * $z;
        if ($contribution < 0.0) {
            return 0.0;
        }
        $contribution *= $contribution;
        return $contribution * $contribution * self::grad($hash, $x, $y, $z);
    }

    /**
     * Standard-Simplex‑Gradient‑Funktion (entspricht der Implementierung in Minecrafts MathHelper).
     */
    private static function grad(int $hash, float $x, float $y, float $z): float {
        $h = $hash & 0xF;
        $u = $h < 8 ? $x : $y;
        $v = $h < 4 ? $y : (($h === 12 || $h === 14) ? $x : $z);
        return (($h & 1) === 0 ? $u : -$u) + (($h & 2) === 0 ? $v : -$v);
    }
}