<?php

declare(strict_types=1);

namespace FancyHashChain;

use Throwable;

/** SHA-256 over previous hash + LF + canonical payload UTF-8 bytes. */
final class HashChain
{
    public const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    public static function hashOf(string $previous, mixed $payload): string
    {
        return hash('sha256', $previous."\n".CanonicalJson::encode($payload));
    }

    /**
     * The consumer owns its payload fields, scope and event validation. Rows
     * supply seq, prev_hash and hash; the mapper supplies exactly what to hash.
     * It may throw to refuse an invalid row. The iterable is traversed once.
     *
     * This checks the supplied rows, not whether the newest rows are missing.
     * Compare returned head and checked against a separately retained anchor.
     *
     * @param  iterable<array<string, mixed>>  $rows
     * @param  callable(array<string, mixed>): mixed  $payload
     * @return array{ok: bool, checked: int, head: string, seq?: int, problem?: string}
     */
    public static function verify(iterable $rows, callable $payload): array
    {
        $previous = self::GENESIS;
        $expected = 1;
        $checked = 0;
        foreach ($rows as $row) {
            $seq = (int) ($row['seq'] ?? 0);
            if ($seq !== $expected) {
                return ['ok' => false, 'checked' => $checked, 'head' => $previous, 'seq' => $seq, 'problem' => 'sequence_gap'];
            }
            if (($row['prev_hash'] ?? null) !== $previous) {
                return ['ok' => false, 'checked' => $checked, 'head' => $previous, 'seq' => $seq, 'problem' => 'broken_link'];
            }
            try {
                $ok = self::hashOf($previous, $payload($row)) === ($row['hash'] ?? null);
            } catch (Throwable) {
                $ok = false;
            }
            if (! $ok) {
                return ['ok' => false, 'checked' => $checked, 'head' => $previous, 'seq' => $seq, 'problem' => 'hash_mismatch'];
            }
            $previous = (string) $row['hash'];
            $expected++;
            $checked++;
        }

        return ['ok' => true, 'checked' => $checked, 'head' => $previous];
    }
}
