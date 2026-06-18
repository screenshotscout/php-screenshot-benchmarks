<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Support;

use InvalidArgumentException;

final class Cli
{
    /**
     * @param list<string> $argv
     * @return array<string, mixed>
     */
    public static function parse(array $argv): array
    {
        $options = ['_' => []];
        $count = count($argv);

        for ($i = 1; $i < $count; $i++) {
            $arg = $argv[$i];
            if (!str_starts_with($arg, '--')) {
                $options['_'][] = $arg;
                continue;
            }

            $name = substr($arg, 2);
            $value = true;

            if (str_contains($name, '=')) {
                [$name, $value] = explode('=', $name, 2);
            } elseif (($i + 1) < $count && !str_starts_with($argv[$i + 1], '--')) {
                $value = $argv[++$i];
            }

            self::appendOption($options, $name, $value);
        }

        return $options;
    }

    /**
     * @param array<string, mixed> $options
     * @return list<string>
     */
    public static function list(array $options, string $name): array
    {
        if (!array_key_exists($name, $options)) {
            return [];
        }

        $value = $options[$name];
        if (is_array($value)) {
            return array_values(array_map('strval', $value));
        }

        return [strval($value)];
    }

    /**
     * @param array<string, mixed> $options
     */
    public static function string(array $options, string $name, ?string $default = null): ?string
    {
        if (!array_key_exists($name, $options)) {
            return $default;
        }

        $value = $options[$name];
        if (is_array($value)) {
            $value = end($value);
        }

        return is_bool($value) ? $default : strval($value);
    }

    /**
     * @param array<string, mixed> $options
     * @param list<string> $allowed
     */
    public static function choice(array $options, string $name, array $allowed, string $default): string
    {
        $value = self::string($options, $name, $default) ?? $default;
        if (!in_array($value, $allowed, true)) {
            throw new InvalidArgumentException(
                "Invalid --{$name} value '{$value}'. Expected one of: " . implode(', ', $allowed)
            );
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $options
     */
    public static function positional(array $options, int $index): ?string
    {
        $values = $options['_'] ?? [];
        if (!is_array($values) || !isset($values[$index])) {
            return null;
        }

        return strval($values[$index]);
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function appendOption(array &$options, string $name, mixed $value): void
    {
        if (!array_key_exists($name, $options)) {
            $options[$name] = $value;
            return;
        }

        if (!is_array($options[$name])) {
            $options[$name] = [$options[$name]];
        }

        $options[$name][] = $value;
    }
}

