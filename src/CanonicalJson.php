<?php

declare(strict_types=1);

namespace FancyHashChain;

use InvalidArgumentException;
use stdClass;

/**
 * The byte contract used by released fancy-sign: UTF-8 byte-sorted object keys,
 * stable list order, unescaped Unicode/slashes/line separators, and no floats.
 * These default bytes never change within a major version. This is not JCS.
 */
final class CanonicalJson
{
    public const FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS | JSON_THROW_ON_ERROR;

    /**
     * Legacy verification accepts all PHP integers. New writers can opt into
     * portable safe integers without changing verification of stored evidence.
     * Strict mode accepts JSON data (scalars, arrays and stdClass) only.
     */
    public static function encode(mixed $value, bool $strictIntegers = false): string
    {
        return json_encode(self::normalise($value, $strictIntegers), self::FLAGS);
    }

    private static function normalise(mixed $value, bool $strictIntegers): mixed
    {
        if (is_float($value)) {
            throw new InvalidArgumentException('Canonical JSON refuses floats; use an integer or a string.');
        }
        if ($strictIntegers && is_int($value) && ($value < -9007199254740991 || $value > 9007199254740991)) {
            throw new InvalidArgumentException('Strict canonical JSON refuses integers outside the exact portable range.');
        }
        if ($value instanceof stdClass) {
            return self::object(get_object_vars($value), $strictIntegers);
        }
        if (! is_array($value)) {
            if ($strictIntegers && (is_object($value) || is_resource($value))) {
                throw new InvalidArgumentException('Strict canonical JSON accepts JSON data only.');
            }

            return $value;
        }
        if (array_is_list($value)) {
            return array_map(fn (mixed $item) => self::normalise($item, $strictIntegers), $value);
        }

        return self::object($value, $strictIntegers);
    }

    /** @param array<array-key, mixed> $members */
    private static function object(array $members, bool $strictIntegers): stdClass
    {
        ksort($members, SORT_STRING);
        $out = new stdClass;
        foreach ($members as $key => $item) {
            // Preserve the released PHP Error for NUL-prefixed object keys.
            $out->{(string) $key} = self::normalise($item, $strictIntegers);
        }

        return $out;
    }
}
