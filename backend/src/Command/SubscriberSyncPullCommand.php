<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\SubscriberSyncPullService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:subscriber-sync:pull',
    description: 'Busca pendencias no centralizador, aplica no banco local do assinante e devolve o status.',
)]
final class SubscriberSyncPullCommand extends Command
{
    public function __construct(private readonly SubscriberSyncPullService $syncPullService)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('central-api-base-url', InputArgument::REQUIRED, 'URL base da API central, por exemplo http://127.0.0.1:8090/api')
            ->addArgument('subscriber-code', InputArgument::REQUIRED, 'Codigo do assinante no centralizador')
            ->addOption('auto-accept', null, InputOption::VALUE_NONE, 'Aceita automaticamente pendencias que aguardam aceite')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Quantidade maxima de pendencias a processar nesta execucao', '0');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $summary = $this->syncPullService->synchronize(
                (string) $input->getArgument('central-api-base-url'),
                (string) $input->getArgument('subscriber-code'),
                (bool) $input->getOption('auto-accept'),
                max(0, (int) $input->getOption('limit')),
            );
        } catch (\Throwable $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $io->title('Sincronizacao do assinante');
        $io->definitionList(
            ['Assinante' => $summary['subscriberCode']],
            ['Pendencias encontradas' => (string) $summary['total']],
            ['Aplicadas' => (string) $summary['applied']],
            ['Ignoradas' => (string) $summary['skipped']],
            ['Erros' => (string) $summary['errors']],
        );

        if ([] !== $summary['items']) {
            $io->table(
                ['ID', 'Status', 'Mensagem'],
                array_map(
                    static fn (array $item): array => [
                        (string) ($item['id'] ?? ''),
                        (string) ($item['status'] ?? ''),
                        (string) ($item['message'] ?? ''),
                    ],
                    $summary['items'],
                ),
            );
        }

        return $summary['errors'] > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
