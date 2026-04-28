<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Parameter;
use App\Entity\ParameterGroup;
use App\Entity\Subscriber;
use App\Entity\SubscriberConnection;
use App\Entity\SynchronizationPending;
use App\Entity\SynchronizationPolicy;
use App\Entity\SystemTenant;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-sync-demo',
    description: 'Cria uma massa minima idempotente para testar sincronizacao por assinante.',
)]
final class SeedSynchronizationDemoCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('subscriber-code', null, InputOption::VALUE_REQUIRED, 'Codigo do assinante demo', 'CLIENTE_DEMO')
            ->addOption('parameter-code', null, InputOption::VALUE_REQUIRED, 'Codigo do parametro demo', 'PARAM_SYNC_DEMO');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $subscriberCode = trim((string) $input->getOption('subscriber-code'));
        $parameterCode = trim((string) $input->getOption('parameter-code'));
        if ('' === $subscriberCode || '' === $parameterCode) {
            $io->error('Informe codigo do assinante e codigo do parametro.');

            return Command::FAILURE;
        }

        $group = $this->upsertParameterGroup();
        $tenant = $this->upsertSystemTenant($subscriberCode);
        $subscriber = $this->upsertSubscriber($subscriberCode, $tenant);
        $this->upsertSubscriberConnection($subscriber);
        $parameter = $this->upsertParameter($parameterCode, $group);
        $policy = $this->upsertPolicy($subscriber, $group, $parameter);
        $this->entityManager->flush();
        $pending = $this->upsertPending($subscriber, $parameter, $policy);

        $this->entityManager->flush();

        $io->success('Massa minima de sincronizacao criada/atualizada.');
        $io->definitionList(
            ['Assinante' => $subscriber->getCode()],
            ['Parametro' => $parameter->getCode()],
            ['Politica' => sprintf('%s/%s', $policy->getTargetTable(), $policy->getMode())],
            ['Pendencia' => sprintf('#%d %s', $pending->getId(), $pending->getStatus())],
        );

        return Command::SUCCESS;
    }

    private function upsertParameterGroup(): ParameterGroup
    {
        $group = $this->entityManager->getRepository(ParameterGroup::class)->findOneBy(['code' => 'SYNC_DEMO']);
        if (!$group instanceof ParameterGroup) {
            $group = (new ParameterGroup())->setCode('SYNC_DEMO');
            $this->entityManager->persist($group);
        }

        return $group
            ->setName('Sincronizacao demo')
            ->setDescription('Grupo criado para validar sincronizacao por assinante.');
    }

    private function upsertSystemTenant(string $subscriberCode): SystemTenant
    {
        $tenant = $this->entityManager->getRepository(SystemTenant::class)->findOneBy(['customCode' => $subscriberCode]);
        if (!$tenant instanceof SystemTenant) {
            $tenant = (new SystemTenant())->setCustomCode($subscriberCode);
            $this->entityManager->persist($tenant);
        }

        return $tenant
            ->setName('Cliente demo sincronizacao')
            ->setDescription('Tenant criado para validar o fluxo de sincronizacao.')
            ->setSiStatus(SystemTenant::STATUS_ACTIVE);
    }

    private function upsertSubscriber(string $subscriberCode, SystemTenant $tenant): Subscriber
    {
        $subscriber = $this->entityManager->getRepository(Subscriber::class)->findOneBy(['code' => $subscriberCode]);
        if (!$subscriber instanceof Subscriber) {
            $subscriber = (new Subscriber())->setCode($subscriberCode);
            $this->entityManager->persist($subscriber);
        }

        return $subscriber
            ->setName('Cliente demo sincronizacao')
            ->setActive(true)
            ->setDescription('Assinante criado para validar o fluxo de sincronizacao.')
            ->setSystemTenant($tenant);
    }

    private function upsertSubscriberConnection(Subscriber $subscriber): SubscriberConnection
    {
        $connection = $this->entityManager->getRepository(SubscriberConnection::class)->findOneBy([
            'subscriber' => $subscriber,
            'code' => 'API_DEMO',
        ]);
        if (!$connection instanceof SubscriberConnection) {
            $connection = (new SubscriberConnection())
                ->setSubscriber($subscriber)
                ->setCode('API_DEMO');
            $this->entityManager->persist($connection);
        }

        return $connection
            ->setName('API demo do assinante')
            ->setConnectionType(SubscriberConnection::TYPE_API)
            ->setApiBaseUrl('http://127.0.0.1:8090/api')
            ->setSchemaName('param')
            ->setActive(true)
            ->setValidFrom(new \DateTimeImmutable('-1 day'));
    }

    private function upsertParameter(string $parameterCode, ParameterGroup $group): Parameter
    {
        $parameter = $this->entityManager->getRepository(Parameter::class)->findOneBy(['code' => $parameterCode]);
        if (!$parameter instanceof Parameter) {
            $parameter = (new Parameter())->setCode($parameterCode);
            $this->entityManager->persist($parameter);
        }

        return $parameter
            ->setName('Parametro demo sincronizacao')
            ->setParameterType('demo')
            ->setParameterGroup($group)
            ->setRuleLookupCacheEnabled(true)
            ->setDescription('Parametro criado para gerar pendencia de sincronizacao.');
    }

    private function upsertPolicy(Subscriber $subscriber, ParameterGroup $group, Parameter $parameter): SynchronizationPolicy
    {
        $policy = $this->entityManager->getRepository(SynchronizationPolicy::class)->findOneBy([
            'subscriber' => $subscriber,
            'targetTable' => 'parameter',
            'parameter' => $parameter,
        ]);
        if (!$policy instanceof SynchronizationPolicy) {
            $policy = (new SynchronizationPolicy())
                ->setSubscriber($subscriber)
                ->setTargetTable('parameter')
                ->setParameter($parameter);
            $this->entityManager->persist($policy);
        }

        return $policy
            ->setMode(SynchronizationPolicy::MODE_ACCEPTANCE)
            ->setParameterGroup($group)
            ->setParameterType('demo')
            ->setRequiresAcceptance(true)
            ->setMandatory(false)
            ->setActive(true)
            ->setValidFrom(new \DateTimeImmutable('-1 day'))
            ->setDescription('Politica demo com aceite do assinante.');
    }

    private function upsertPending(Subscriber $subscriber, Parameter $parameter, SynchronizationPolicy $policy): SynchronizationPending
    {
        $pending = $this->entityManager->getRepository(SynchronizationPending::class)->findOneBy([
            'subscriber' => $subscriber,
            'parameter' => $parameter,
            'sourceObjectType' => 'parameter',
            'status' => SynchronizationPending::STATUS_AWAITING_ACCEPTANCE,
        ]);
        if (!$pending instanceof SynchronizationPending) {
            $pending = (new SynchronizationPending())
                ->setSubscriber($subscriber)
                ->setParameter($parameter)
                ->setSourceObjectType('parameter')
                ->setStatus(SynchronizationPending::STATUS_AWAITING_ACCEPTANCE);
            $this->entityManager->persist($pending);
        }

        return $pending
            ->setPolicy($policy)
            ->setOperation(SynchronizationPending::OPERATION_CREATE)
            ->setSourceObjectId($parameter->getId())
            ->setPayload([
                'targetTable' => 'parameter',
                'operation' => SynchronizationPending::OPERATION_CREATE,
                'sourceObjectType' => 'parameter',
                'sourceObjectId' => $parameter->getId(),
                'parameterCode' => $parameter->getCode(),
                'code' => $parameter->getCode(),
                'name' => $parameter->getName(),
                'parameterType' => $parameter->getParameterType(),
                'ruleLookupCacheEnabled' => $parameter->isRuleLookupCacheEnabled(),
                'description' => $parameter->getDescription(),
            ]);
    }
}
