<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Subscriber;
use App\Entity\SystemTenant;
use App\Model\TenantProviderTenant;
use App\Service\TenantProviderInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class SubscriberPersistProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TenantProviderInterface $tenantProvider,
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if ($data instanceof Subscriber) {
            $this->synchronizeTenant($data);
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }

    private function synchronizeTenant(Subscriber $subscriber): void
    {
        $tenant = $subscriber->getSystemTenant();
        if ($tenant instanceof SystemTenant) {
            $this->copyTenantToSubscriber($subscriber, $tenant);

            return;
        }

        try {
            $providerTenant = $this->tenantProvider->findByCustomCode($subscriber->getCode());
        } catch (\RuntimeException $exception) {
            throw new UnprocessableEntityHttpException($exception->getMessage(), $exception);
        }

        $tenantCode = null !== $providerTenant ? $providerTenant->customCode : $subscriber->getCode();
        $tenant = $this->entityManager->getRepository(SystemTenant::class)->findOneBy(['customCode' => $tenantCode]);
        if (!$tenant instanceof SystemTenant) {
            $tenant = (new SystemTenant())->setCustomCode($tenantCode);
            $this->entityManager->persist($tenant);
        }

        $subscriber->setSystemTenant($tenant);

        if (null !== $providerTenant) {
            $this->mirrorProviderTenant($tenant, $providerTenant);
            $this->copyTenantToSubscriber($subscriber, $tenant);

            return;
        }

        $this->copySubscriberToTenant($subscriber, $tenant);
    }

    private function copyTenantToSubscriber(Subscriber $subscriber, SystemTenant $tenant): void
    {
        $subscriber
            ->setCode($tenant->getCustomCode())
            ->setName($tenant->getName())
            ->setDescription($tenant->getDescription())
            ->setActive(SystemTenant::STATUS_ACTIVE === $tenant->getSiStatus());
    }

    private function copySubscriberToTenant(Subscriber $subscriber, SystemTenant $tenant): void
    {
        $tenant
            ->setCustomCode($tenant->getCustomCode() !== '' ? $tenant->getCustomCode() : $subscriber->getCode())
            ->setName($subscriber->getName())
            ->setDescription($subscriber->getDescription())
            ->setSiStatus($subscriber->isActive() ? SystemTenant::STATUS_ACTIVE : SystemTenant::STATUS_INACTIVE);
    }

    private function mirrorProviderTenant(SystemTenant $tenant, TenantProviderTenant $providerTenant): void
    {
        $tenant
            ->setCustomCode($providerTenant->customCode)
            ->setName($providerTenant->name)
            ->setDescription($providerTenant->description)
            ->setSegmentName($providerTenant->segmentName)
            ->setDatabaseName($providerTenant->databaseName)
            ->setDatabasePath($providerTenant->databasePath)
            ->setSiStatus($providerTenant->siStatus)
            ->setStartDate($this->parseDate($providerTenant->startDate))
            ->setEndDate($this->parseDate($providerTenant->endDate))
            ->setSystemTenantTemplateId($providerTenant->systemTenantTemplateId);
    }

    private function parseDate(?string $value): ?\DateTimeImmutable
    {
        if (null === $value || '' === trim($value)) {
            return null;
        }

        return new \DateTimeImmutable($value);
    }
}
