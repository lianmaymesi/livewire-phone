<?php

namespace Lianmaymesi\LivewirePhone\Support;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

class InstallLivewirePhone
{
    public function __construct(protected Filesystem $files) {}

    public function finish(Command $command, bool $skipNpm = false): void
    {
        $this->ensureViteInputs($command);

        if (! $skipNpm) {
            $this->installNpmDependency($command);
        }

        $command->newLine();
        $command->line('Published Vite assets: resources/vendor/livewire-phone/livewire-phone.js');
        $command->line('Published Vite assets: resources/vendor/livewire-phone/livewire-phone.css');
        $command->line('Override files: resources/vendor/livewire-phone/phone.custom.js');
        $command->line('Override files: resources/vendor/livewire-phone/phone.custom.css');
    }

    protected function installNpmDependency(Command $command): void
    {
        $command->line('Installing npm dependency `intl-tel-input`...');

        $process = Process::fromShellCommandline('npm install intl-tel-input');
        $process->setTimeout(null);
        $process->run();

        if (! $process->isSuccessful()) {
            $command->warn($process->getErrorOutput() ?: $process->getOutput());

            return;
        }

        $command->info('Installed npm dependency `intl-tel-input`.');
    }

    protected function ensureViteInputs(Command $command): void
    {
        $viteConfigPath = base_path('vite.config.js');

        if (! $this->files->exists($viteConfigPath)) {
            $command->warn('vite.config.js was not found. Add the package asset entries manually.');

            return;
        }

        $contents = $this->files->get($viteConfigPath);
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

        $this->files->put($viteConfigPath, $contents);
    }
}
