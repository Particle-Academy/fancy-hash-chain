<?php

declare(strict_types=1);

use FancyHashChain\HashChain;

function hcRows(): array
{
    $rows = [];
    $previous = HashChain::GENESIS;
    foreach (['one', 'two', 'three'] as $i => $value) {
        $payload = ['purpose' => 'example/1', 'value' => $value, 'seq' => $i + 1];
        $row = ['seq' => $i + 1, 'prev_hash' => $previous, 'payload' => $payload];
        $row['hash'] = HashChain::hashOf($previous, $payload);
        $rows[] = $row;
        $previous = $row['hash'];
    }

    return $rows;
}

it('streams any iterable once and hashes only the caller supplied payload', function (): void {
    $rows = hcRows();
    $calls = 0;
    $stream = (function () use ($rows): Generator {
        yield from $rows;
    })();
    $actual = HashChain::verify($stream, function (array $row) use (&$calls) {
        $calls++;

        return $row['payload'];
    });
    expect($actual)->toBe(['ok' => true, 'checked' => 3, 'head' => $rows[2]['hash']])->and($calls)->toBe(3);
    expect(HashChain::verify([], fn () => null))->toBe(['ok' => true, 'checked' => 0, 'head' => HashChain::GENESIS]);
});

it('names the same first problem for changed, deleted, reordered and broken rows', function (): void {
    $rows = hcRows();
    $walk = fn (array $copy) => HashChain::verify($copy, fn ($row) => $row['payload']);
    $failure = fn (int $seq, string $problem) => ['ok' => false, 'checked' => 1, 'head' => $rows[0]['hash'], 'seq' => $seq, 'problem' => $problem];
    $changed = $rows;
    $changed[1]['payload']['value'] = 'changed';
    expect($walk($changed))->toBe($failure(2, 'hash_mismatch'));
    $deleted = $rows;
    array_splice($deleted, 1, 1);
    expect($walk($deleted))->toBe($failure(3, 'sequence_gap'));
    $reordered = $rows;
    [$reordered[1], $reordered[2]] = [$reordered[2], $reordered[1]];
    expect($walk($reordered))->toBe($failure(3, 'sequence_gap'));
    $broken = $rows;
    $broken[1]['prev_hash'] = HashChain::GENESIS;
    expect($walk($broken))->toBe($failure(2, 'broken_link'));
    $badHash = $rows;
    $badHash[1]['hash'] = false;
    expect($walk($badHash))->toBe($failure(2, 'hash_mismatch'));
});

it('reports a payload mapping or encoding failure at the current row', function (): void {
    $rows = hcRows();
    foreach ([fn () => throw new RuntimeException('bad row'), fn () => 1.5] as $mapper) {
        expect(HashChain::verify($rows, $mapper))->toBe(['ok' => false, 'checked' => 0, 'head' => HashChain::GENESIS, 'seq' => 1, 'problem' => 'hash_mismatch']);
    }
});

it('stops the iterable at the first failure without reading ahead', function (): void {
    $stream = (function (): Generator {
        yield ['seq' => 2];
        throw new RuntimeException('The verifier read past the first failure.');
    })();
    expect(HashChain::verify($stream, fn () => throw new RuntimeException('Mapper must not run before sequence validation.')))
        ->toBe(['ok' => false, 'checked' => 0, 'head' => HashChain::GENESIS, 'seq' => 2, 'problem' => 'sequence_gap']);
});
