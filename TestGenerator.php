<?php
declare(strict_types=1);

namespace lolfosjo\voverworld\generator;

use pocketmine\world\ChunkManager;
use pocketmine\world\generator\Generator;
use pocketmine\block\VanillaBlocks;
use lolfosjo\voverworld\generator\holder\NormalObjectHolder;
use lolfosjo\voverworld\generator\densityfunction\SinglePointContext;
use lolfosjo\voverworld\util\math\Xoroshiro128;

class TestGenerator extends Generator
{
    private NormalObjectHolder $holder;
    private int $minY = -64;
    private int $maxY = 319;

    public function __construct(int $seed, string $preset = '')
    {
        parent::__construct($seed, $preset);
        $random = new Xoroshiro128($seed);
        $this->holder = new NormalObjectHolder($random);
    }

    public function generateChunk(ChunkManager $world, int $chunkX, int $chunkZ): void
    {
        $chunk = $world->getChunk($chunkX, $chunkZ);
        if ($chunk === null) {
            return;
        }

        $terrain = $this->holder->getTerrainHolder();
        $densityFn = $terrain->getDensityFunction();
        if ($densityFn === null) {
            throw new \RuntimeException("Density function not initialized");
        }

        for ($x = 0; $x < 16; $x++) {
            for ($z = 0; $z < 16; $z++) {
                $blockX = ($chunkX << 4) + $x;
                $blockZ = ($chunkZ << 4) + $z;
                $highest = $this->minY;

                for ($y = $this->maxY; $y >= $this->minY; $y--) {
                    $context = new SinglePointContext($blockX, $y, $blockZ);
                    $density = $densityFn->compute($context);

                    if ($density <= 0.0) {
                        $chunk->setBlockStateId($x, $y, $z, VanillaBlocks::STONE()->getStateId());
                        if ($y > $highest) {
                            $highest = $y;
                        }
                    } else {
                        $chunk->setBlockStateId($x, $y, $z, VanillaBlocks::AIR()->getStateId());
                    }
                }

                $chunk->setHeightMap($x, $z, $highest);
            }
        }

        $chunk->setPopulated(false);
    }

    public function populateChunk(ChunkManager $world, int $chunkX, int $chunkZ): void
    {
        // nichts
    }

    public function getSettings(): array
    {
        return [
            'preset' => $this->preset,
            'minY' => $this->minY,
            'maxY' => $this->maxY,
        ];
    }

    public function getWorldHeight(): int
    {
        return $this->maxY - $this->minY + 1;
    }
}