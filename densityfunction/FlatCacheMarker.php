<?php
declare(strict_types=1);

namespace lolfosjo\voverworld\generator\densityfunction;

class FlatCacheMarker extends Marker {
    private const CHUNK_SIZE = 16;
    private array $cells = []; // key => FlatCacheCell

    public function __construct(DensityFunction $wrapped) {
        parent::__construct(MarkerType::FLAT_CACHE, $wrapped);
    }

    public function compute(FunctionContext $context): float {
        $blockX = $context->blockX();
        $blockZ = $context->blockZ();
        $chunkX = $blockX >> 4;
        $chunkZ = $blockZ >> 4;
        $cell = $this->getOrCreateCell($chunkX, $chunkZ);
        $localX = $blockX - $cell->firstBlockX;
        $localZ = $blockZ - $cell->firstBlockZ;
        if ($localX >= 0 && $localX < self::CHUNK_SIZE && $localZ >= 0 && $localZ < self::CHUNK_SIZE) {
            $index = $localX + $localZ * self::CHUNK_SIZE;
            $word = $index >> 6;
            $mask = 1 << ($index & 63);
            if (($cell->filledBits[$word] & $mask) !== 0) {
                return $cell->values[$index];
            }
            // compute and cache
            $ctx = new MutableFunctionContext();
            $val = $this->wrapped->compute($ctx->set($blockX, 0, $blockZ));
            $cell->values[$index] = $val;
            $cell->filledBits[$word] |= $mask;
            return $val;
        }
        return $this->wrapped->compute($context);
    }

    private function getOrCreateCell(int $chunkX, int $chunkZ): FlatCacheCell {
        $key = (($chunkX & 0xFFFFFFFF) << 32) | ($chunkZ & 0xFFFFFFFF);
        if (isset($this->cells[$key])) {
            return $this->cells[$key];
        }
        $firstBlockX = $chunkX << 4;
        $firstBlockZ = $chunkZ << 4;
        $count = self::CHUNK_SIZE * self::CHUNK_SIZE;
        $cell = new FlatCacheCell($firstBlockX, $firstBlockZ, array_fill(0, $count, 0.0), array_fill(0, ($count + 63) >> 6, 0));
        $this->cells[$key] = $cell;
        return $cell;
    }
}

class FlatCacheCell {
    public int $firstBlockX;
    public int $firstBlockZ;
    public array $values;
    public array $filledBits;
    public function __construct(int $firstBlockX, int $firstBlockZ, array $values, array $filledBits) {
        $this->firstBlockX = $firstBlockX;
        $this->firstBlockZ = $firstBlockZ;
        $this->values = $values;
        $this->filledBits = $filledBits;
    }
}