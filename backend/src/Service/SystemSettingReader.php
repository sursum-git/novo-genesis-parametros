<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\SystemSetting;
use Doctrine\ORM\EntityManagerInterface;

final class SystemSettingReader
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function getString(string $code, ?string $default = null): ?string
    {
        $setting = $this->entityManager->getRepository(SystemSetting::class)->findOneBy(['code' => strtoupper(trim($code))]);
        if (!$setting instanceof SystemSetting) {
            return $default;
        }

        $value = trim($setting->getValue());

        return '' === $value ? $default : $value;
    }
}
