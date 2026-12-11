<?php

namespace Tests\Support\Architecture;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * The import graph of frontend/src: which files a build with the given parts
 * of the app (src/router/panels/<name>.ts) needs. tools/split/fork.php keeps
 * only those in each project; FrontendPanelsTest checks the panels stay apart.
 */
final class FrontendGraph
{
    public function __construct(private readonly string $src) {}

    public static function load(?string $root = null): self
    {
        return new self(($root ?? dirname(__DIR__, 3)).'/frontend/src');
    }

    /** @return list<string> names of the parts in src/router/panels */
    public function panels(): array
    {
        return array_map(fn ($file) => basename($file, '.ts'), glob($this->src.'/router/panels/*.ts') ?: []);
    }

    /**
     * Files (relative to src) a build with these panels needs: main.ts, the
     * panel files, the type declarations and everything they import.
     *
     * @param  list<string>  $panels
     * @return array<string, true>
     */
    public function reach(array $panels, bool $withMain = true): array
    {
        $queue = array_map(fn ($panel) => $this->src.'/router/panels/'.$panel.'.ts', $panels);
        if ($withMain) {
            $queue = [$this->src.'/main.ts', ...$queue, ...(glob($this->src.'/*.d.ts') ?: [])];
        }

        $reached = [];
        while ($queue !== []) {
            $file = realpath((string) array_pop($queue));
            if ($file === false || isset($reached[$file])) {
                continue;
            }
            $reached[$file] = true;
            foreach ($this->importsOf($file) as $imported) {
                $queue[] = $imported;
            }
        }

        $out = [];
        $root = realpath($this->src).'/';
        foreach (array_keys($reached) as $file) {
            $out[substr($file, strlen($root))] = true;
        }

        return $out;
    }

    /** @return list<string> every file of src, relative to it */
    public function files(): array
    {
        $files = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->src, FilesystemIterator::SKIP_DOTS)) as $file) {
            $files[] = substr($file->getPathname(), strlen($this->src) + 1);
        }
        sort($files);

        return $files;
    }

    /** @return list<string> absolute paths of the local files $file imports */
    public function importsOf(string $file): array
    {
        $code = (string) file_get_contents($file);
        preg_match_all('~(?:\bimport\s+(?:[^\'"]*?\s+from\s+)?|\bimport\(\s*|\bexport\s+[^\'"]*?\s+from\s+)[\'"]([^\'"]+)[\'"]~', $code, $imports);
        preg_match_all('~<(?:style|script)\b[^>]*\ssrc=[\'"]([^\'"]+)[\'"]~', $code, $blocks); // <style src="./x.css">

        $found = [];
        foreach ([...$imports[1], ...$blocks[1]] as $spec) {
            if (str_starts_with($spec, '@/')) {
                $base = $this->src.'/'.substr($spec, 2);
            } elseif (str_starts_with($spec, '.')) {
                $base = dirname($file).'/'.$spec;
            } else {
                continue; // a package
            }
            foreach ([$base, $base.'.ts', $base.'.vue', $base.'/index.ts'] as $candidate) {
                if (is_file($candidate)) {
                    $found[] = (string) realpath($candidate);

                    break;
                }
            }
        }

        return $found;
    }
}
