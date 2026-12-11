<?php

namespace Tests\Support\Golden;

/**
 * The shape of a JSON value — keys and types, never values — so a response
 * can be compared before and after code moves without caring about ids,
 * dates or text.
 *
 * Representation:
 *  - scalar: a type string, several joined with "|": "string", "number|null"
 *  - "[]": an empty array (could have been a list or an object)
 *  - ["object" => [key => shape], "optional" => [keys], "nullable" => true]
 *  - ["list" => shape-of-all-items-merged, "nullable" => true]
 *  - ["map" => shape-of-all-values-merged]: an object whose keys are all ids
 *    (e.g. unread counts by conversation id), so the keys themselves vary
 */
final class JsonShape
{
    public static function of(mixed $value): array|string
    {
        if (is_array($value)) {
            if ($value === []) {
                return '[]';
            }

            if (array_is_list($value)) {
                $item = null;
                foreach ($value as $element) {
                    $item = $item === null ? self::of($element) : self::merge($item, self::of($element));
                }

                return ['list' => $item];
            }

            if (array_filter(array_keys($value), fn ($key) => ! ctype_digit((string) $key)) === []) {
                $item = null;
                foreach ($value as $element) {
                    $item = $item === null ? self::of($element) : self::merge($item, self::of($element));
                }

                return ['map' => $item];
            }

            $object = [];
            foreach ($value as $key => $element) {
                $object[(string) $key] = self::of($element);
            }
            ksort($object);

            return ['object' => $object];
        }

        return match (true) {
            $value === null => 'null',
            is_bool($value) => 'bool',
            is_int($value), is_float($value) => 'number',
            default => 'string',
        };
    }

    /** One shape that fits both: used for list items and repeated runs. */
    public static function merge(array|string $a, array|string $b): array|string
    {
        if ($a === $b) {
            return $a;
        }
        if ($a === '[]') {
            return is_array($b) ? $b : self::union($b, 'null');
        }
        if ($b === '[]') {
            return is_array($a) ? $a : self::union($a, 'null');
        }

        if (is_string($a) && is_string($b)) {
            return self::union($a, $b);
        }

        if (is_string($a) || is_string($b)) {
            [$array, $scalar] = is_array($a) ? [$a, $b] : [$b, $a];
            if ($scalar === 'null') {
                return [...$array, 'nullable' => true];
            }

            return ['mixed' => [$array, $scalar]];
        }

        if (isset($a['object'], $b['object'])) {
            $keys = array_unique([...array_keys($a['object']), ...array_keys($b['object'])]);
            sort($keys);
            $object = [];
            $optional = [...($a['optional'] ?? []), ...($b['optional'] ?? [])];
            foreach ($keys as $key) {
                $inA = array_key_exists($key, $a['object']);
                $inB = array_key_exists($key, $b['object']);
                $object[$key] = $inA && $inB ? self::merge($a['object'][$key], $b['object'][$key]) : ($inA ? $a['object'][$key] : $b['object'][$key]);
                if (! $inA || ! $inB) {
                    $optional[] = $key;
                }
            }

            return array_filter([
                'object' => $object,
                'optional' => array_values(array_unique($optional)) ?: null,
                'nullable' => ($a['nullable'] ?? false) || ($b['nullable'] ?? false) ?: null,
            ], fn ($v) => $v !== null);
        }

        if (array_key_exists('map', $a) && array_key_exists('map', $b)) {
            return ['map' => self::merge($a['map'], $b['map'])];
        }

        if (array_key_exists('list', $a) && array_key_exists('list', $b)) {
            return array_filter([
                'list' => self::merge($a['list'], $b['list']),
                'nullable' => ($a['nullable'] ?? false) || ($b['nullable'] ?? false) ?: null,
            ], fn ($v) => $v !== null);
        }

        return ['mixed' => [$a, $b]];
    }

    /**
     * Differences of $actual against $expected, as "path: what" lines.
     *
     * Null is treated as "no data": a field that was null in one run and a
     * value in the other is not reported, because fixture data, not code,
     * decides that. Missing keys, new keys and changed types are reported.
     */
    public static function diff(array|string $expected, array|string $actual, string $path = '$'): array
    {
        if (self::isUnknown($expected) || self::isUnknown($actual)) {
            return [];
        }

        if (is_string($expected) || is_string($actual)) {
            if (! is_string($expected) || ! is_string($actual)) {
                return ["{$path}: was ".self::describe($expected).', now '.self::describe($actual)];
            }
            $was = self::types($expected);
            $now = self::types($actual);

            return array_diff($now, $was) === [] ? [] : ["{$path}: was {$expected}, now {$actual}"];
        }

        if (isset($expected['object']) !== isset($actual['object'])) {
            return ["{$path}: was ".self::describe($expected).', now '.self::describe($actual)];
        }

        if (isset($expected['object'])) {
            $lines = [];
            $optional = [...($expected['optional'] ?? []), ...($actual['optional'] ?? [])];
            foreach ($expected['object'] as $key => $shape) {
                if (! array_key_exists($key, $actual['object'])) {
                    if (! in_array($key, $optional, true)) {
                        $lines[] = "{$path}.{$key}: missing";
                    }

                    continue;
                }
                array_push($lines, ...self::diff($shape, $actual['object'][$key], "{$path}.{$key}"));
            }
            foreach (array_diff(array_keys($actual['object']), array_keys($expected['object'])) as $key) {
                if (! in_array($key, $optional, true)) {
                    $lines[] = "{$path}.{$key}: new key";
                }
            }

            return $lines;
        }

        if (array_key_exists('list', $expected) && array_key_exists('list', $actual)) {
            return self::diff($expected['list'], $actual['list'], "{$path}[]");
        }

        if (array_key_exists('map', $expected) && array_key_exists('map', $actual)) {
            return self::diff($expected['map'], $actual['map'], "{$path}{*}");
        }

        return $expected == $actual ? [] : ["{$path}: was ".self::describe($expected).', now '.self::describe($actual)];
    }

    private static function isUnknown(array|string $shape): bool
    {
        return $shape === 'null' || $shape === '[]';
    }

    private static function union(string $a, string $b): string
    {
        $types = array_unique([...self::types($a, keepNull: true), ...self::types($b, keepNull: true)]);
        sort($types);

        return implode('|', $types);
    }

    /** @return list<string> */
    private static function types(string $shape, bool $keepNull = false): array
    {
        $types = explode('|', $shape);

        return array_values($keepNull ? $types : array_filter($types, fn ($t) => $t !== 'null' && $t !== '[]'));
    }

    private static function describe(array|string $shape): string
    {
        return is_string($shape) ? $shape : match (true) {
            isset($shape['object']) => 'object',
            array_key_exists('list', $shape) => 'list',
            array_key_exists('map', $shape) => 'map',
            default => 'mixed',
        };
    }
}
