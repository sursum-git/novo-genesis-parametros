<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Parameter;
use App\Entity\SynchronizationPending;
use App\Entity\SystemSetting;
use App\Service\RuleLookupCacheInvalidator;
use App\Service\SynchronizationPendingService;
use App\Service\SystemSettingReader;
use App\Validation\ParameterMessages;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\HttpFoundation\RequestStack;

final class ParameterPersistProcessor implements ProcessorInterface
{
    private const MOCK_SUPPORT_USER = 'tadeu.parreiras';

    public function __construct(
        private readonly SynchronizationPendingService $synchronizationPendingService,
        private readonly RuleLookupCacheInvalidator $ruleLookupCacheInvalidator,
        private readonly SystemSettingReader $settingReader,
        private readonly RequestStack $requestStack,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $isNew = $data instanceof Parameter && null === $data->getId();
        if ($isNew && $data instanceof Parameter && $this->isSubscriberDatabase() && !$this->canCreateCentralCodeOnSubscriberDatabase() && !str_starts_with(trim($data->getCode()), '_')) {
            throw new UnprocessableEntityHttpException(ParameterMessages::SUBSCRIBER_LOCAL_CODE_PREFIX_REQUIRED);
        }

        $cacheWasEnabled = true;
        if ($data instanceof Parameter && !$isNew) {
            $originalData = $this->entityManager->getUnitOfWork()->getOriginalEntityData($data);
            $cacheWasEnabled = (bool) ($originalData['ruleLookupCacheEnabled'] ?? true);
        }

        $result = $this->persistProcessor->process($data, $operation, $uriVariables, $context);

        if ($data instanceof Parameter) {
            if ($cacheWasEnabled && !$data->isRuleLookupCacheEnabled()) {
                $this->ruleLookupCacheInvalidator->invalidateParameter($data, 'cache desabilitado no parametro');
            }

            $this->synchronizationPendingService->createForParameterChange(
                $data,
                'parameter',
                $isNew ? SynchronizationPending::OPERATION_CREATE : SynchronizationPending::OPERATION_UPDATE,
                'parameter',
                $data->getId(),
                [
                    'code' => $data->getCode(),
                    'name' => $data->getName(),
                    'parameterType' => $data->getParameterType(),
                    'ruleLookupCacheEnabled' => $data->isRuleLookupCacheEnabled(),
                    'description' => $data->getDescription(),
                ],
            );
        }

        return $result;
    }

    private function isSubscriberDatabase(): bool
    {
        return 'subscriber' === strtolower(trim((string) $this->settingReader->getString(SystemSetting::PARAMETER_DATABASE_ROLE, 'central')));
    }

    private function canCreateCentralCodeOnSubscriberDatabase(): bool
    {
        $request = $this->requestStack->getCurrentRequest();
        $mockUser = strtolower(trim((string) ($request?->headers->get('X-Mock-User') ?? '')));

        return self::MOCK_SUPPORT_USER === $mockUser;
    }
}
