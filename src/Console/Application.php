<?php

declare(strict_types=1);

namespace FakeRerp\Console;

use FakeRerp\Console\Commands\HoldedContactsCommand;
use FakeRerp\Console\Commands\HoldedEstimatesCommand;
use FakeRerp\Console\Commands\HoldedInvoicesCommand;
use FakeRerp\Console\Commands\HoldedSeedCommand;
use Symfony\Component\Console\Application as SymfonyApplication;

final class Application extends SymfonyApplication
{
    public function __construct()
    {
        parent::__construct('fakererp', '0.1.0');

        $this->addCommands([
            new HoldedContactsCommand(),
            new HoldedEstimatesCommand(),
            new HoldedInvoicesCommand(),
            new HoldedSeedCommand(),
        ]);
    }
}
