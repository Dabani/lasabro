<?php

namespace Lasabro\Framework\Support;

use InvalidArgumentException;
use RuntimeException;

/**
 * Creates the files of a new edition from the starter template (kit/starter). Filesystem only: no Laravel, no network, so it is
 * unit-testable. The Node twin is kit/create-lasabro/src/scaffold.mjs; both follow docs/STARTER-KIT.md and must stay in step.
 *
 *  - `*.stub` files get their {{tokens}} replaced and lose the suffix; a leading `_` of a file name becomes a dot (_gitignore);
 *  - `web/package.base.json` and the API's composer.json are built from the chosen plugins; `api/_env.edition` is appended to the env files;
 *  - starter.json, starter.base.json, README.md and package.base.json are not copied.
 */
class EditionScaffolder
{
    private const SKIP = ['starter.json', 'starter.base.json', 'README.md', 'web/package.base.json', 'api/_env.edition'];

    /** @var array<string, mixed> */
    private array $starter;

    public function __construct(private readonly string $starterDir)
    {
        $file = $this->starterDir . '/starter.json';
        if (! is_file($file)) {
            throw new RuntimeException("Starter template not found at {$this->starterDir}");
        }
        $this->starter = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function slugify(string $name): string
    {
        $d = class_exists(\Normalizer::class) ? (\Normalizer::normalize($name, \Normalizer::FORM_KD) ?: $name) : $name;
        $s = strtolower((string) preg_replace('/[\x{0300}-\x{036f}]/u', '', $d));
        $s = (string) preg_replace('/^lasabro[\s-]+/', '', $s);

        return trim((string) preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    }

    /** @return array<string, string> */
    /** What a person types as the name, without the spaces and the one pair of quotes people add at a prompt ("LASABRO Church"). */
    public static function cleanName(string $raw): string
    {
        $s = trim($raw);
        if (preg_match('/^["\'\x{201C}\x{201D}\x{2018}\x{2019}](.*)["\'\x{201C}\x{201D}\x{2018}\x{2019}]$/su', $s, $m)) {
            $s = trim($m[1]);
        }

        return $s;
    }

    public function tokens(string $name, ?string $id = null, ?string $primary = null, ?string $secondary = null): array
    {
        $name = self::cleanName($name);
        // The name ends up in .env, PHP, TypeScript and HTML files, where quotes and symbols mean different things: only plain characters are accepted.
        if (! preg_match('/^[\p{L}\p{N}][\p{L}\p{N} .\-]*$/u', $name)) {
            throw new InvalidArgumentException("\"{$name}\" is not a valid edition name: use letters, digits, spaces, dots and dashes (no quotes, apostrophes or other symbols).");
        }
        $id ??= self::slugify($name);
        if (! preg_match('/^[a-z][a-z0-9-]{1,40}$/', $id)) {
            throw new InvalidArgumentException("\"{$name}\" gives the identifier \"{$id}\": use 2 to 41 letters, digits or dashes, starting with a letter.");
        }
        foreach (['primary' => $primary, 'secondary' => $secondary] as $k => $v) {
            if ($v !== null && ! preg_match('/^#[0-9a-fA-F]{6}$/', $v)) {
                throw new InvalidArgumentException("{$k} must look like #177306");
            }
        }

        return [
            'edition_name' => preg_match('/^lasabro\b/i', $name) ? $name : "LASABRO {$name}",
            'edition_id' => $id,
            'edition_domain' => "{$id}.lasabro.test",
            'package_name' => "lasabro-{$id}",
            'year' => date('Y'),
            'primary' => $primary ?? $this->starter['defaults']['primary'],
            'secondary' => $secondary ?? $this->starter['defaults']['secondary'],
        ];
    }

    /**
     * Requested plugins plus everything they require, in catalogue order.
     *
     * @param  list<string>  $requested
     * @return list<string>
     */
    public function resolvePlugins(array $requested): array
    {
        $cat = $this->starter['plugins']['catalogue'];
        $seen = [];
        $visit = function (string $n) use (&$visit, &$seen, $cat): void {
            if (! isset($cat[$n])) {
                throw new InvalidArgumentException("Unknown plugin \"{$n}\". Available: " . implode(', ', array_keys($cat)));
            }
            if (isset($seen[$n])) {
                return;
            }
            $seen[$n] = true;
            foreach ($cat[$n]['requires'] as $r) {
                $visit($r);
            }
        };
        foreach ([...$this->starter['plugins']['default'], ...$requested] as $n) {
            $visit($n);
        }

        return array_values(array_filter(array_keys($cat), fn ($n) => isset($seen[$n])));
    }

    /**
     * @param  array{name: string, target: string, plugins?: list<string>, mode?: string, repoRoot?: string, primary?: string, secondary?: string, id?: string, version?: string, force?: bool}  $o
     * @return array{plugins: list<string>, tokens: array<string, string>, written: list<string>}
     */
    public function scaffold(array $o): array
    {
        $tokens = $this->tokens($o['name'], $o['id'] ?? null, $o['primary'] ?? null, $o['secondary'] ?? null);
        $mode = $o['mode'] ?? 'standalone';
        $plugins = $this->resolvePlugins($o['plugins'] ?? []);
        $version = $mode === 'monorepo' ? '*' : ($o['version'] ?? '^1.0.0');
        $target = rtrim($o['target'], '/\\');
        $written = [];

        // Files of the Laravel skeleton that LASABRO replaces (its users table is created by Lasabro.Core)
        foreach ($this->starter['skeleton']['remove'] ?? [] as $rel) {
            $f = $target . '/api/' . $rel;
            if (is_file($f)) {
                unlink($f);
            }
        }

        foreach ($this->files($this->starterDir) as $src) {
            $rel = str_replace('\\', '/', substr($src, strlen($this->starterDir) + 1));
            if (in_array($rel, self::SKIP, true)) {
                continue;
            }
            $outRel = implode('/', array_map(fn ($p) => str_starts_with($p, '_') ? '.' . substr($p, 1) : $p, explode('/', $rel)));
            $stub = str_ends_with($outRel, '.stub');
            if ($stub) {
                $outRel = substr($outRel, 0, -5);
            }
            $out = $target . '/' . $outRel;
            if (is_file($out) && empty($o['force'])) {
                throw new RuntimeException("{$out} already exists (choose another folder or use --force)");
            }
            $this->mkdir(dirname($out));
            if ($stub || basename($out) === '.env.example') {
                file_put_contents($out, $this->fill((string) file_get_contents($src), $tokens));
            } else {
                copy($src, $out);
            }
            $written[] = $outRel;
        }

        // web/package.json
        $base = json_decode($this->fill((string) file_get_contents($this->starterDir . '/web/package.base.json'), $tokens), true, 512, JSON_THROW_ON_ERROR);
        foreach ($base['dependencies'] as $k => $_) {
            if (str_starts_with($k, '@lasabro/')) {
                $base['dependencies'][$k] = $version;
            }
        }
        foreach ($plugins as $n) {
            if ($npm = $this->starter['plugins']['catalogue'][$n]['npm']) {
                $base['dependencies'][$npm] = $version;
            }
        }
        ksort($base['dependencies']);
        $this->mkdir($target . '/web');
        file_put_contents($target . '/web/package.json', json_encode($base, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
        $written[] = 'web/package.json';

        // api: env lines, composer.json
        $this->mkdir($target . '/api');
        $env = $this->fill((string) file_get_contents($this->starterDir . '/api/_env.edition'), $tokens);
        // `composer create-project --no-scripts` does not create .env: make it from .env.example (with our lines) when it is missing
        $example = $target . '/api/.env.example';
        file_put_contents($example, (is_file($example) ? (string) file_get_contents($example) : '') . $env);
        $envFile = $target . '/api/.env';
        if (is_file($envFile)) {
            file_put_contents($envFile, (string) file_get_contents($envFile) . $env);
        } else {
            copy($example, $envFile);
        }
        $composerFile = $target . '/api/composer.json';
        $composer = is_file($composerFile)
            ? json_decode((string) file_get_contents($composerFile), true, 512, JSON_THROW_ON_ERROR)
            : ['name' => "lasabro/{$tokens['edition_id']}", 'type' => 'project', 'require' => ['php' => '^8.3'],
                'autoload' => ['psr-4' => ['App\\' => 'app/', 'Database\\Seeders\\' => 'database/seeders/']],
                'minimum-stability' => 'stable', 'prefer-stable' => true];
        $want = $mode === 'monorepo' ? '@dev' : '^1.0';
        $composer['require']['lasabro/framework'] = $want;
        foreach ($plugins as $n) {
            $composer['require'][$this->starter['plugins']['catalogue'][$n]['composer']] = $want;
        }
        foreach ($this->starter['api']['require'] ?? [] as $pkg => $constraint) {
            $composer['require'][$pkg] ??= $constraint;
        }
        uksort($composer['require'], fn ($a, $b) => $a === 'php' ? -1 : ($b === 'php' ? 1 : strcmp($a, $b)));
        if ($mode === 'monorepo') {
            $up = $this->relative($target . '/api', $o['repoRoot'] ?? $target);
            $composer['repositories'] = [
                ['type' => 'path', 'url' => "{$up}/kit/framework", 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => "{$up}/plugins/*", 'options' => ['symlink' => true]],
            ];
        }
        file_put_contents($composerFile, json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
        $written[] = 'api/composer.json';

        return ['plugins' => $plugins, 'tokens' => $tokens, 'written' => $written];
    }

    /** @param array<string, string> $tokens */
    private function fill(string $text, array $tokens): string
    {
        return (string) preg_replace_callback('/\{\{(\w+)\}\}/', fn ($m) => $tokens[$m[1]] ?? $m[0], $text);
    }

    private function mkdir(string $dir): void
    {
        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException("Cannot create {$dir}");
        }
    }

    /** @return \Generator<string> */
    private function files(string $dir): \Generator
    {
        $names = scandir($dir) ?: [];
        sort($names);
        foreach ($names as $n) {
            if ($n === '.' || $n === '..') {
                continue;
            }
            $p = $dir . '/' . $n;
            if (is_dir($p)) {
                yield from $this->files($p);
            } else {
                yield $p;
            }
        }
    }

    private function relative(string $from, string $to): string
    {
        $f = explode('/', trim(str_replace('\\', '/', $from), '/'));
        $t = explode('/', trim(str_replace('\\', '/', $to), '/'));
        while ($f && $t && $f[0] === $t[0]) {
            array_shift($f);
            array_shift($t);
        }

        return implode('/', [...array_fill(0, count($f), '..'), ...$t]) ?: '.';
    }
}
