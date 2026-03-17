<?php

namespace Lianmaymesi\LivewirePhone\Commands;

use Illuminate\Console\Command;
use Lianmaymesi\LivewirePhone\Support\InstallLivewirePhone;

class InstallCommand extends Command
{
    protected $signature = 'livewire-phone:install {--no-npm : Skip npm installation}';

    protected $description = 'Install the Livewire Phone package assets and npm dependency.';

    public function handle(InstallLivewirePhone $installer): int
    {
        $this->call('vendor:publish', [
            '--tag' => 'livewire-phone-config',
            '--force' => true,
        ]);

        $this->call('vendor:publish', [
            '--tag' => 'livewire-phone-translations',
            '--force' => true,
        ]);

        $this->call('vendor:publish', [
            '--tag' => 'livewire-phone-vite',
            '--force' => true,
        ]);

        $installer->finish($this, (bool) $this->option('no-npm'));

        $this->components->info('Livewire Phone installed.');

        return self::SUCCESS;
    }
}
