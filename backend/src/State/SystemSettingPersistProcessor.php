<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\SystemSetting;
use App\Service\RuleLookupCacheInvalidator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class SystemSettingPersistProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly RuleLookupCacheInvalidator $ruleLookupCacheInvalidator,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $wasRuleLookupCacheEnabled = true;
        if ($data instanceof SystemSetting && null !== $data->getId()) {
            $originalData = $this->entityManager->getUnitOfWork()->getOriginalEntityData($data);
            $wasRuleLookupCacheEnabled = self::isEnabled((string) ($originalData['value'] ?? 'true'));
        }

        if ($data instanceof SystemSetting) {
            $data->touch();
        }

        $result = $this->persistProcessor->process($data, $operation, $uriVariables, $context);

        if (
            $data instanceof SystemSetting
            && SystemSetting::RULE_LOOKUP_CACHE_ENABLED === $data->getCode()
            && $wasRuleLookupCacheEnabled
            && !self::isEnabled($data->getValue())
        ) {
            $this->ruleLookupCacheInvalidator->invalidateAll('cache global desabilitado');
        }

        return $result;
    }

    private static function isEnabled(string $value): bool
    {
        return !in_array(strtolower(trim($value)), ['0', 'false', 'no', 'off', 'disabled', 'nao', 'não'], true);
    }
}
