<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\RuleLookupDatabaseInstaller;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:install-rule-lookup-performance',
    description: 'Instala tabela, indice parcial e funcao PL/pgSQL usados pela busca rapida de regras.'
)]
final class InstallRuleLookupPerformanceCommand extends Command
{
    public function __construct(private readonly RuleLookupDatabaseInstaller $installer)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->installer->install();

        (new SymfonyStyle($input, $output))->success('Objetos de performance da busca de regras instalados.');

        return Command::SUCCESS;
    }
}
