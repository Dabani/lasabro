<?php

namespace Lasabro\Framework\Console;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Lasabro\Framework\Support\EditionScaffolder;
use RuntimeException;
use Symfony\Component\Process\Process;

class EditionNewCommand extends Command
{
    protected $signature = 'lasabro:edition:new
        {name : Display name, for example "LASABRO Sports" or "Sports"}
        {--id= : Identifier (default: from the name)}
        {--plugins= : Comma-separated plugins besides the defaults; their requirements are added}
        {--primary= : Primary colour, #RRGGBB}
        {--secondary= : Secondary colour, #RRGGBB}
        {--path= : Folder to create (default: editions/<id> in this checkout)}
        {--standalone : Depend on the published packages instead of this checkout}
        {--no-skeleton : Do not run composer create-project for the API}
        {--starter= : Starter folder (default: kit/starter of this checkout)}
        {--list : List the available plugins and stop}
        {--force : Write into a folder that already has files}';

    protected $description = 'Create a new edition (API + web) from the starter template';

    public function handle(): int
    {
        try {
            $root = $this->checkoutRoot();
            $starter = $this->option('starter') ?: ($root ? $root . '/kit/starter' : null);
            if (! $starter) {
                $this->error('Run this inside a LASABRO checkout, or pass --starter=<folder>. Outside a checkout use `npm create lasabro`.');

                return self::FAILURE;
            }
            $scaffolder = new EditionScaffolder($starter);
            $plugins = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('plugins')))));

            $tokens = $scaffolder->tokens((string) $this->argument('name'), $this->option('id') ?: null, $this->option('primary') ?: null, $this->option('secondary') ?: null);
            $standalone = (bool) $this->option('standalone') || ! $root;
            $target = $this->option('path') ?: (($root ?: getcwd()) . '/' . ($standalone ? $tokens['edition_id'] : 'editions/' . $tokens['edition_id']));

            $this->info("Creating {$tokens['edition_name']} in {$target}");
            if (! $this->option('no-skeleton') && ! is_file($target . '/api/artisan')) {
                @mkdir($target, 0775, true);
                $this->runProcess(['composer', 'create-project', 'laravel/laravel', 'api', '^13.0', '--no-interaction', '--prefer-dist', '--no-scripts'], $target);
            }
            $r = $scaffolder->scaffold([
                'name' => (string) $this->argument('name'), 'id' => $this->option('id') ?: null, 'target' => $target, 'plugins' => $plugins,
                'mode' => $standalone ? 'standalone' : 'monorepo', 'repoRoot' => $root ?: $target,
                'primary' => $this->option('primary') ?: null, 'secondary' => $this->option('secondary') ?: null, 'force' => (bool) $this->option('force') || is_file($target . '/api/artisan'),
            ]);
        } catch (InvalidArgumentException|RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->line('Plugins: ' . implode(', ', $r['plugins']));
        $this->newLine();
        $this->line("Next steps\n  cd {$target}/api\n  composer update && php artisan key:generate\n  php artisan migrate\n  php artisan lasabro:plugin:activate --all\n  php artisan db:seed --class=EditionSeeder\n  cd ../web && npm install && npm run plugins:sync && npm run dev");

        return self::SUCCESS;
    }

    /** The checkout this command runs in: the nearest parent that holds kit/starter/starter.json, or null. */
    private function checkoutRoot(): ?string
    {
        $dir = base_path();
        for ($i = 0; $i < 6; $i++) {
            if (is_file($dir . '/kit/starter/starter.json')) {
                return $dir;
            }
            $up = dirname($dir);
            if ($up === $dir) {
                break;
            }
            $dir = $up;
        }

        return null;
    }

    /** @param list<string> $cmd */
    private function runProcess(array $cmd, string $cwd): void
    {
        $p = new Process($cmd, $cwd, null, null, 900);
        $p->run(fn ($t, $buf) => $this->output->write($buf));
        if (! $p->isSuccessful()) {
            throw new RuntimeException(implode(' ', $cmd) . ' failed');
        }
    }
}
