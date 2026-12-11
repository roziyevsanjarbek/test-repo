<?php

namespace Tests\Support\Architecture;

/**
 * Reads tests/Architecture/ownership.php and answers who owns a file, which
 * App\ classes a file uses, and where one project reaches into the other.
 */
final class Ownership
{
    /** Who may use whom directly. `shared` code must stay free of both sides. */
    private const ALLOWED = [
        'driver' => ['driver', 'shared', 'mixed'],
        'carrier' => ['carrier', 'shared', 'mixed'],
        'shared' => ['shared'],
        'mixed' => ['driver', 'carrier', 'shared', 'mixed'],
    ];

    /** @var array<string, string> */
    private array $rules;

    /** @var array<string, list<string>> */
    private array $tables;

    public function __construct(private readonly string $root)
    {
        $manifest = require $root.'/tests/Architecture/ownership.php';
        $this->rules = $manifest['files'];
        $this->tables = $manifest['tables'];
    }

    public static function load(): self
    {
        return new self(dirname(__DIR__, 3));
    }

    public function ownerOf(string $path): ?string
    {
        foreach ($this->rules as $pattern => $owner) {
            if (fnmatch($pattern, $path)) {
                return $owner;
            }
        }

        return null;
    }

    public function ownerOfClass(string $class): ?string
    {
        if (! str_starts_with($class, 'App\\')) {
            return null;
        }
        $path = 'app/'.str_replace('\\', '/', substr($class, 4)).'.php';

        return is_file($this->root.'/'.$path) ? $this->ownerOf($path) : null;
    }

    /** @return list<string> project-relative paths of every PHP file under app/ */
    public function files(): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->root.'/app', \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = substr($file->getPathname(), strlen($this->root) + 1);
            }
        }
        sort($files);

        return $files;
    }

    /**
     * App\ classes a file names: `use` imports (grouped ones too), fully
     * qualified names in the code, and same-namespace classes it mentions.
     *
     * @return list<string>
     */
    public function references(string $path): array
    {
        $code = file_get_contents($this->root.'/'.$path);
        // Comments and docblocks do not create a dependency.
        $code = preg_replace(['~/\*.*?\*/~s', '~^\s*//.*$~m'], '', $code);

        $classes = [];
        if (preg_match_all('~^use\s+(App\\\\[\w\\\\]+)\\\\\{([^}]+)\}\s*;~m', $code, $groups, PREG_SET_ORDER)) {
            foreach ($groups as [, $prefix, $names]) {
                foreach (explode(',', $names) as $name) {
                    $classes[] = $prefix.'\\'.trim(preg_split('~\s+as\s+~i', trim($name))[0]);
                }
            }
        }
        if (preg_match_all('~^use\s+(App\\\\[\w\\\\]+)(?:\s+as\s+\w+)?\s*;~m', $code, $uses)) {
            array_push($classes, ...$uses[1]);
        }
        if (preg_match_all('~\\\\(App\\\\[\w\\\\]+)~', $code, $inline)) {
            array_push($classes, ...$inline[1]);
        }

        // Classes of the same namespace need no import.
        if (preg_match('~^namespace\s+(App\\\\[\w\\\\]+)\s*;~m', $code, $ns)
            && preg_match_all('~\b([A-Z]\w+)(?:::|\s+\$|\))~', $code, $bare)) {
            foreach (array_unique($bare[1]) as $name) {
                $candidate = $ns[1].'\\'.$name;
                if ($this->ownerOfClass($candidate) !== null) {
                    $classes[] = $candidate;
                }
            }
        }

        $self = 'App\\'.str_replace('/', '\\', substr($path, 4, -4));
        $classes = array_values(array_unique(array_filter(
            $classes,
            fn (string $class) => $class !== $self && $this->ownerOfClass($class) !== null,
        )));
        sort($classes);

        return $classes;
    }

    /**
     * Direct uses across the line: "carrier app/X.php -> driver App\Models\Driver".
     *
     * @return list<string>
     */
    public function violations(): array
    {
        $lines = [];
        foreach ($this->files() as $path) {
            $owner = $this->ownerOf($path);
            if ($owner === null || $owner === 'mixed') {
                continue;
            }
            foreach ($this->references($path) as $class) {
                $target = $this->ownerOfClass($class);
                if (! in_array($target, self::ALLOWED[$owner], true)) {
                    $lines[] = "{$owner} {$path} -> {$target} {$class}";
                }
            }
        }

        return $lines;
    }

    /** @return list<string> files no pattern claims */
    public function unowned(): array
    {
        return array_values(array_filter($this->files(), fn (string $path) => $this->ownerOf($path) === null));
    }

    public function ownerOfTable(string $table): ?string
    {
        foreach ($this->tables as $owner => $tables) {
            if (in_array($table, $tables, true)) {
                return $owner;
            }
        }

        return null;
    }

    /** @return array<string, list<string>> */
    public function tables(): array
    {
        return $this->tables;
    }
}
