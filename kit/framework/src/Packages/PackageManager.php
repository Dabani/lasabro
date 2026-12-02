<?php

declare(strict_types=1);

namespace Lasabro\Framework\Packages;

/**
 * Adds, removes, lists and audits Composer (PHP) and npm (web) packages for a LASABRO installation.
 *
 * It is deliberately narrow, because a screen or command that can run `composer` is an attack surface:
 *  - arguments are built as arrays and validated against the package-name grammars, so nothing is ever interpreted by a shell;
 *  - only vendors on the allow-list (`lasabro`, `@lasabro`) are accepted unless third-party packages are explicitly enabled;
 *  - `mode` is `disabled` (nothing runs), `cli` (operators on the command line only) or `web` (the Plugin Manager screen may call it too).
 */
final class PackageManager
{
    public const COMPOSER = 'composer';
    public const NPM = 'npm';

    /**
     * @param list<string> $allowedVendors
     */
    public function __construct(
        private readonly ProcessRunner $runner,
        private readonly string $apiPath,
        private readonly ?string $webPath,
        private readonly string $mode = 'cli',
        private readonly string $composerBinary = 'composer',
        private readonly string $npmBinary = 'npm',
        private readonly array $allowedVendors = ['lasabro', '@lasabro'],
        private readonly bool $allowThirdParty = false,
        private readonly int $timeout = 900,
    ) {
    }

    public function mode(): string
    {
        return $this->mode;
    }

    public function webEnabled(): bool
    {
        return $this->mode === 'web';
    }

    /** @return array{mode:string,managers:list<string>,vendors:list<string>,third_party:bool} */
    public function describe(): array
    {
        return [
            'mode' => $this->mode,
            'managers' => $this->webPath !== null ? [self::COMPOSER, self::NPM] : [self::COMPOSER],
            'vendors' => $this->allowedVendors,
            'third_party' => $this->allowThirdParty,
        ];
    }

    public function add(string $manager, string $package, bool $dev = false): ProcessResult
    {
        [$name] = $this->guard($manager, $package);

        return $this->exec($manager, match ($manager) {
            self::COMPOSER => [$this->composerBinary, 'require', $package, '--no-interaction', '--no-progress', ...($dev ? ['--dev'] : [])],
            self::NPM => [$this->npmBinary, 'install', $package, '--no-audit', '--no-fund', ...($dev ? ['--save-dev'] : [])],
        });
    }

    public function remove(string $manager, string $package): ProcessResult
    {
        [$name] = $this->guard($manager, $package, allowConstraint: false);

        return $this->exec($manager, match ($manager) {
            self::COMPOSER => [$this->composerBinary, 'remove', $name, '--no-interaction', '--no-progress'],
            self::NPM => [$this->npmBinary, 'uninstall', $name, '--no-audit', '--no-fund'],
        });
    }

    public function list(string $manager): ProcessResult
    {
        $this->assertRunnable($manager);

        return $this->exec($manager, match ($manager) {
            self::COMPOSER => [$this->composerBinary, 'show', '--direct', '--format=json', '--no-interaction'],
            self::NPM => [$this->npmBinary, 'ls', '--depth=0', '--json'],
        });
    }

    public function audit(string $manager): ProcessResult
    {
        $this->assertRunnable($manager);

        return $this->exec($manager, match ($manager) {
            self::COMPOSER => [$this->composerBinary, 'audit', '--format=plain', '--no-interaction'],
            self::NPM => [$this->npmBinary, 'audit', '--audit-level=high'],
        });
    }

    /** Regenerates the web app's registry of installed web plugins (`npm run plugins:sync`). */
    public function webSync(): ProcessResult
    {
        return $this->exec(self::NPM, [$this->npmBinary, 'run', 'plugins:sync']);
    }

    /** Runs a command of this installation (for example `artisan lasabro:plugin:activate ...`) in a fresh PHP process. @param list<string> $arguments */
    public function artisan(array $arguments): ProcessResult
    {
        if ($this->mode === 'disabled') {
            throw new PackageException('Package management is disabled (LASABRO_PACKAGE_MANAGER=disabled).');
        }

        return $this->runner->run([PHP_BINARY, 'artisan', ...$arguments], $this->apiPath, $this->timeout);
    }

    /** Splits and validates a package argument, returning [name, constraint|null]. @return array{0:string,1:?string} */
    public function parse(string $manager, string $package, bool $allowConstraint = true): array
    {
        $manager = $this->assertRunnable($manager);
        if ($manager === self::COMPOSER) {
            $ok = preg_match('#^([a-z0-9](?:[_.-]?[a-z0-9]+)*/[a-z0-9](?:(?:[_.]|-{1,2})?[a-z0-9]+)*)(?::([\^~<>=!|*@\w.\- ,]+))?$#', $package, $m);
            $name = $m[1] ?? '';
            $constraint = $m[2] ?? null;
        } else {
            $ok = preg_match('#^((?:@[a-z0-9-~][a-z0-9-._~]*/)?[a-z0-9-~][a-z0-9-._~]*)(?:@([\^~<>=!|*\w.\- ,]+))?$#', $package, $m);
            $name = $m[1] ?? '';
            $constraint = $m[2] ?? null;
        }
        if (! $ok || $name === '') {
            throw new PackageException("\"{$package}\" is not a valid {$manager} package name" . ($manager === self::COMPOSER ? ' (expected vendor/name, optionally :constraint).' : '.'));
        }
        if ($constraint !== null && ! $allowConstraint) {
            throw new PackageException('A version constraint is not accepted here.');
        }

        return [$name, $constraint];
    }

    /** @return array{0:string,1:?string} */
    private function guard(string $manager, string $package, bool $allowConstraint = true): array
    {
        [$name, $constraint] = $this->parse($manager, $package, $allowConstraint);
        if (! $this->allowThirdParty) {
            $vendor = $manager === self::COMPOSER ? explode('/', $name, 2)[0] : (str_starts_with($name, '@') ? explode('/', $name, 2)[0] : '');
            if (! in_array($vendor, $this->allowedVendors, true)) {
                throw new PackageException("\"{$name}\" is not from an allowed vendor (" . implode(', ', $this->allowedVendors) . '). Third-party packages must be enabled explicitly (LASABRO_PACKAGE_THIRD_PARTY=true).');
            }
        }

        return [$name, $constraint];
    }

    private function assertRunnable(string $manager): string
    {
        if ($this->mode === 'disabled') {
            throw new PackageException('Package management is disabled (LASABRO_PACKAGE_MANAGER=disabled).');
        }
        if (! in_array($manager, [self::COMPOSER, self::NPM], true)) {
            throw new PackageException("Unknown package manager \"{$manager}\" (composer or npm).");
        }
        if ($manager === self::NPM && $this->webPath === null) {
            throw new PackageException('npm needs the web application folder: set LASABRO_WEB_PATH.');
        }

        return $manager;
    }

    /** @param list<string> $argv */
    private function exec(string $manager, array $argv): ProcessResult
    {
        $this->assertRunnable($manager);
        $cwd = $manager === self::COMPOSER ? $this->apiPath : (string) $this->webPath;

        return $this->runner->run($argv, $cwd, $this->timeout);
    }
}
