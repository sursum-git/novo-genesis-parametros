<?php

declare(strict_types=1);

namespace App\Model;

use App\Entity\DecisionRule;
use App\Entity\Outcome;

final class DecisionMatch
{
    public function __construct(
        public readonly bool $matched,
        public readonly ?DecisionRule $rule,
        public readonly ?Outcome $outcome,
        public readonly array $inputValues,
        public readonly array $outputValues,
        public readonly string $message,
    ) {
    }
}