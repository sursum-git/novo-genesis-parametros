<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ResolveDecisionEvaluationInput
{
    #[Assert\Count(min: 1)]
    public array $values = [];
}
