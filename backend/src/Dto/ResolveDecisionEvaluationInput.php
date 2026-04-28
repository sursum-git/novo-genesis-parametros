<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ResolveDecisionEvaluationInput
{
    #[Assert\NotNull]
    #[Assert\Positive]
    public ?int $parameterId = null;

    public array $values = [];
}
