<?php
declare(strict_types=1);

namespace lolfosjo\voverworld\generator\holder;

use lolfosjo\voverworld\generator\densityfunction\{
    ChunkCache, DensityCommon, DensityFunction, NoiseHolder,
    NormalNoiseAdapter, DensityContinents, DensityErosion, DensityRidges,
    DensityRidgesFolded, DensityOffset, DensityDepth, DensityFactor,
    DensityJaggedness, DensityBase3dNoise, DensitySlopedCheese,
    OverworldCavesDensity
};
use lolfosjo\voverworld\generator\noise\minecraft\noise\NormalNoise;
use lolfosjo\voverworld\util\math\RandomSourceProvider;
use lolfosjo\voverworld\generator\material\MultiMaterial;
use pocketmine\block\VanillaBlocks;

class TerrainHolder extends RandomizedObjectHolder
{
    // Alle Noise-Properties (wie bisher)
    private NormalNoise $surfaceNoise;
    private NormalNoise $jagged;
    private NormalNoise $barrierNoise;
    private NormalNoise $fluidLevelFloodednessNoise;
    private NormalNoise $fluidLevelSpreadNoise;
    private NormalNoise $lavaNoise;
    private NormalNoise $pillar;
    private NormalNoise $pillarRareness;
    private NormalNoise $pillarThickness;
    private NormalNoise $spaghetti2d;
    private NormalNoise $spaghetti2dElevation;
    private NormalNoise $spaghetti2dModulator;
    private NormalNoise $spaghetti2dThickness;
    private NormalNoise $spaghetti3dFirst;
    private NormalNoise $spaghetti3dSecond;
    private NormalNoise $spaghetti3dRarity;
    private NormalNoise $spaghetti3dThickness;
    private NormalNoise $spaghettiRoughness;
    private NormalNoise $spaghettiRoughnessModulator;
    private NormalNoise $caveEntrance;
    private NormalNoise $caveLayer;
    private NormalNoise $caveCheese;
    private NormalNoise $noodle;
    private NormalNoise $noodleThickness;
    private NormalNoise $noodleRidgeA;
    private NormalNoise $noodleRidgeB;
    private NormalNoise $veinToggleNoise;
    private NormalNoise $veinANoise;
    private NormalNoise $veinBNoise;
    private NormalNoise $oreGapNoise;

    // Density-Properties
    private ?DensityFunction $densityFunction = null;
    private ?DensityFunction $preliminarySurfaceDensity = null;
    private ?DensityFunction $preliminarySurfaceUpperBound = null;
    private ?MultiMaterial $multiMaterial = null;

    public function __construct(RandomSourceProvider $random, BiomeHolder $biomeHolder)
    {
        parent::__construct($random);

        // Noise-Objekte initialisieren (wie zuvor)
        $this->surfaceNoise = new NormalNoise($random->identical(), -6, [1, 1, 1]);
        $this->jagged = new NormalNoise($random->identical(), -16, array_fill(0, 16, 1));
        $this->barrierNoise = new NormalNoise($random->fork(), -3, [1, 1, 1]);
        $this->fluidLevelFloodednessNoise = new NormalNoise($random->fork(), -7, [1, 1, 0, 1]);
        $this->fluidLevelSpreadNoise = new NormalNoise($random->fork(), -5, [1, 1, 1]);
        $this->lavaNoise = new NormalNoise($random->fork(), -1, [1, 1]);
        $this->pillar = new NormalNoise($random->fork(), -7, [1, 1]);
        $this->pillarRareness = new NormalNoise($random->fork(), -8, [1]);
        $this->pillarThickness = new NormalNoise($random->fork(), -8, [1]);
        $this->spaghetti2d = new NormalNoise($random->fork(), -7, [1]);
        $this->spaghetti2dElevation = new NormalNoise($random->fork(), -8, [1]);
        $this->spaghetti2dModulator = new NormalNoise($random->fork(), -11, [1]);
        $this->spaghetti2dThickness = new NormalNoise($random->fork(), -11, [1]);
        $this->spaghetti3dFirst = new NormalNoise($random->fork(), -7, [1]);
        $this->spaghetti3dSecond = new NormalNoise($random->fork(), -7, [1]);
        $this->spaghetti3dRarity = new NormalNoise($random->fork(), -11, [1]);
        $this->spaghetti3dThickness = new NormalNoise($random->fork(), -8, [1]);
        $this->spaghettiRoughness = new NormalNoise($random->fork(), -5, [1]);
        $this->spaghettiRoughnessModulator = new NormalNoise($random->fork(), -8, [1]);
        $this->caveEntrance = new NormalNoise($random->fork(), -7, [0.4, 0.5, 1]);
        $this->caveLayer = new NormalNoise($random->fork(), -8, [1]);
        $this->caveCheese = new NormalNoise($random->fork(), -8, [0.5, 1, 2, 1, 2, 1, 0, 2, 0]);
        $this->noodle = new NormalNoise($random->fork(), -8, [1]);
        $this->noodleThickness = new NormalNoise($random->fork(), -8, [1]);
        $this->noodleRidgeA = new NormalNoise($random->fork(), -7, [1]);
        $this->noodleRidgeB = new NormalNoise($random->fork(), -7, [1]);
        $this->veinToggleNoise = new NormalNoise($random->fork(), -8, [1]);
        $this->veinANoise = new NormalNoise($random->fork(), -7, [1]);
        $this->veinBNoise = new NormalNoise($random->fork(), -7, [1]);
        $this->oreGapNoise = new NormalNoise($random->fork(), -5, [1]);

        // --- Density-Funktionen aufbauen ---
        $shiftNoise = $biomeHolder->getOffsetNoise();
        $continentalNoise = $biomeHolder->getContinentalNoise();
        $erosionNoise = $biomeHolder->getErosionNoise();
        $ridgeNoise = $biomeHolder->getWeirdnessNoise();
        $jaggedNoise = $biomeHolder->getJaggedNoise();

        $continents = DensityContinents::overworldContinentsWithShiftNoise(
            new NormalNoiseAdapter($continentalNoise),
            new NormalNoiseAdapter($shiftNoise)
        );
        $erosion = DensityErosion::overworldErosionWithShiftNoise(
            new NormalNoiseAdapter($erosionNoise),
            new NormalNoiseAdapter($shiftNoise)
        );
        $ridges = DensityRidges::overworldRidgesWithShiftNoise(
            new NormalNoiseAdapter($ridgeNoise),
            new NormalNoiseAdapter($shiftNoise)
        );
        $ridgesFolded = DensityRidgesFolded::overworldRidgesFolded($ridges);
        $offset = DensityOffset::overworldOffset($continents, $erosion, $ridgesFolded);
        $depth = DensityDepth::overworldDepth($offset);
        $factor = DensityFactor::overworldFactor($continents, $erosion, $ridges, $ridgesFolded);
        $jaggedness = DensityJaggedness::overworldJaggedness($continents, $erosion, $ridges, $ridgesFolded);
        $base3d = DensityBase3dNoise::overworld($random->identical());

        $slopedCheese = DensitySlopedCheese::overworldSlopedCheese(
            $depth,
            $jaggedness,
            $factor,
            $base3d,
            new NormalNoiseAdapter($jaggedNoise)
        );

        $this->densityFunction = OverworldCavesDensity::finalDensity(
            $slopedCheese,
            new NormalNoiseAdapter($this->spaghettiRoughness),
            new NormalNoiseAdapter($this->spaghettiRoughnessModulator),
            new NormalNoiseAdapter($this->spaghetti2dThickness),
            new NormalNoiseAdapter($this->spaghetti2dModulator),
            new NormalNoiseAdapter($this->spaghetti2d),
            new NormalNoiseAdapter($this->spaghetti2dElevation),
            new NormalNoiseAdapter($this->spaghetti3dRarity),
            new NormalNoiseAdapter($this->spaghetti3dThickness),
            new NormalNoiseAdapter($this->spaghetti3dFirst),
            new NormalNoiseAdapter($this->spaghetti3dSecond),
            new NormalNoiseAdapter($this->caveEntrance),
            new NormalNoiseAdapter($this->caveLayer),
            new NormalNoiseAdapter($this->caveCheese),
            new NormalNoiseAdapter($this->pillar),
            new NormalNoiseAdapter($this->pillarRareness),
            new NormalNoiseAdapter($this->pillarThickness),
            new NormalNoiseAdapter($this->noodle),
            new NormalNoiseAdapter($this->noodleThickness),
            new NormalNoiseAdapter($this->noodleRidgeA),
            new NormalNoiseAdapter($this->noodleRidgeB)
        );

        $this->preliminarySurfaceDensity = OverworldCavesDensity::preliminarySurfaceLevel($offset, $factor);
        $this->preliminarySurfaceUpperBound = OverworldCavesDensity::preliminarySurfaceLevelUpperBound($offset, $factor);

        // MultiMaterial vereinfacht: Nur Stein/Luft (ohne Aquifer, ohne Erze)
        $stone = VanillaBlocks::STONE();
        $this->multiMaterial = new MultiMaterial([
            function($context) use ($stone) {
                $density = $this->densityFunction->compute($context);
                return $density <= 0.0 ? $stone : null;
            }
        ]);
    }

    public function getDensityFunction(): ?DensityFunction
    {
        return $this->densityFunction;
    }

    public function getMultiMaterial(): ?MultiMaterial
    {
        return $this->multiMaterial;
    }
}