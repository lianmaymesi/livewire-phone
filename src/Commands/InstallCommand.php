<?php

namespace Lianmaymesi\LivewirePhone\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

class InstallCommand extends Command
{
    protected $signature = 'livewire-phone:install {--no-npm : Skip npm installation}';

    protected $description = 'Install the Livewire Phone package assets and npm dependency.';

    public function handle(Filesystem $files): int
    {
        $this->call('vendor:publish', [
            '--tag' => 'livewire-phone-config',
            '--force' => true,
        ]);

        $this->call('vendor:publish', [
            '--tag' => 'livewire-phone-lang',
            '--force' => true,
        ]);

        $this->call('vendor:publish', [
            '--tag' => 'livewire-phone-vite',
            '--force' => true,
        ]);

        $this->ensureViteInputs($files);

        if (! $this->option('no-npm')) {
            $this->installNpmDependency();
        }

        $this->components->info('Livewire Phone installed.');
        $this->newLine();
        $this->line('Published Vite assets: resources/vendor/livewire-phone/livewire-phone.js');
        $this->line('Published Vite assets: resources/vendor/livewire-phone/livewire-phone.css');
        $this->line('Override files: resources/vendor/livewire-phone/phone.custom.js');
        $this->line('Override files: resources/vendor/livewire-phone/phone.custom.css');

        return self::SUCCESS;
    }

    protected function installNpmDependency(): void
    {
        $this->components->task('Installing npm dependency intl-tel-input', function () {
            $process = Process::fromShellCommandline('npm install intl-tel-input');
            $process->setTimeout(null);
            $process->run();

            if (! $process->isSuccessful()) {
                $this->warn($process->getErrorOutput() ?: $process->getOutput());

                return false;
            }

            return true;
        });
    }

    protected function ensureViteInputs(Filesystem $files): void
    {
        $viteConfigPath = base_path('vite.config.js');

        if (! $files->exists($viteConfigPath)) {
            $this->warn('vite.config.js was not found. Add the package asset entries manually.');

            return;
        }

        $contents = $files->get($viteConfigPath);
        $entries = [
            '"resources/vendor/livewire-phone/livewire-phone.js"',
            '"resources/vendor/livewire-phone/livewire-phone.css"',
        ];

        foreach ($entries as $entry) {
            if (str_contains($contents, $entry)) {
                continue;
            }

            $contents = preg_replace(
                '/input:\s*\[((?:.|\R)*?)\]/m',
                "input: [$1,\n                {$entry}\n            ]",
                $contents,
                1
            );
        }

        $files->put($viteConfigPath, $contents);
    }
}
