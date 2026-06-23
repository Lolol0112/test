<?php
declare(strict_types=1);

namespace lolfosjo\voverworld\generator\material;

use lolfosjo\voverworld\generator\densityfunction\FunctionContext;
use pocketmine\block\Block;

/**
 * Funktionaler Interface für Materialfüller.
 * Gibt den Block für einen bestimmten Kontext zurück oder null, wenn kein Block gesetzt werden soll.
 */
interface MaterialFiller
{
    public function calculate(FunctionContext $context): ?Block;
}