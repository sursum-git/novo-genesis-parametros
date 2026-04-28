<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

final class ExpireDecisionRuleInput
{
    #[Assert\NotBlank]
    #[Groups(['rule:expire'])]
    public ?string $validUntil = null;
}
