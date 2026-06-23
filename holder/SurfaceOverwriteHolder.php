<?php
declare(strict_types=1);

namespace lolfosjo\voverworld\generator\holder;

use lolfosjo\voverworld\generator\noise\minecraft\noise\NormalNoise;
use lolfosjo\voverworld\util\math\RandomSourceProvider;
use pocketmine\block\Block;

class SurfaceOverwriteHolder extends RandomizedObjectHolder {
    private NormalNoise $surfaceNoise;
    private NormalNoise $swampNoise;
    private NormalNoise $clayBandsOffsetNoise;
    private NormalNoise $badlandsPillarNoise;
    private NormalNoise $badlandsPillarRoofNoise;
    private NormalNoise $badlandsSurfaceNoise;
    private NormalNoise $icebergPillarNoise;
    private NormalNoise $icebergPillarRoofNoise;
    private NormalNoise $icebergSurfaceNoise;
    /** @var Block[] */
    private array $clayBandsCache;

    public function __construct(RandomSourceProvider $randomSourceProvider) {
        parent::__construct($randomSourceProvider);
        $this->surfaceNoise = new NormalNoise($randomSourceProvider->identical(), -6, [1, 1, 1]);
        $this->swampNoise = new NormalNoise($randomSourceProvider->identical(), -2, [1]);
        $this->clayBandsOffsetNoise = new NormalNoise($randomSourceProvider->identical(), -8, [1]);
        $this->badlandsPillarNoise = new NormalNoise($randomSourceProvider->identical(), -2, [1, 1, 1]);
        $this->badlandsPillarRoofNoise = new NormalNoise($randomSourceProvider->identical(), -8, [1]);
        $this->badlandsSurfaceNoise = new NormalNoise($randomSourceProvider->identical(), -6, [1, 1, 1]);
        $this->icebergPillarNoise = new NormalNoise($randomSourceProvider->identical(), -6, [1, 1, 1, 1]);
        $this->icebergPillarRoofNoise = new NormalNoise($randomSourceProvider->identical(), -3, [1]);
        $this->icebergSurfaceNoise = new NormalNoise($randomSourceProvider->identical(), -6, [1, 1, 1]);
        $this->clayBandsCache = array_fill(0, 192, null);
    }

    public function getSurfaceNoise(): NormalNoise { return $this->surfaceNoise; }
    public function getSwampNoise(): NormalNoise { return $this->swampNoise; }
    public function getClayBandsOffsetNoise(): NormalNoise { return $this->clayBandsOffsetNoise; }
    public function getBadlandsPillarNoise(): NormalNoise { return $this->badlandsPillarNoise; }
    public function getBadlandsPillarRoofNoise(): NormalNoise { return $this->badlandsPillarRoofNoise; }
    public function getBadlandsSurfaceNoise(): NormalNoise { return $this->badlandsSurfaceNoise; }
    public function getIcebergPillarNoise(): NormalNoise { return $this->icebergPillarNoise; }
    public function getIcebergPillarRoofNoise(): NormalNoise { return $this->icebergPillarRoofNoise; }
    public function getIcebergSurfaceNoise(): NormalNoise { return $this->icebergSurfaceNoise; }
    /** @return Block[] */
    public function getClayBandsCache(): array { return $this->clayBandsCache; }
}