<?php

declare(strict_types=1);

use FancyHashChain\CanonicalJson;
use FancyHashChain\HashChain;
use ParticleAcademy\Conformance\Conformance;

it('identifies the pinned shared fixture collection explicitly', function (): void {
    $root = hcRoot();
    $version = $root === null ? Conformance::version() : trim(file_get_contents($root.'/VERSION'));
    fwrite(STDOUT, "fancy-conformance fixtures: {$version} (immutable CI source pin)\n");
    expect($version)->toBe('0.68.0');
});

it('retains the exact heads and per-row hashes of released stored signing chains', function (string $suite, array $case): void {
    $rows = json_decode(hcFile($suite, $case['input']['events']), true, 64, JSON_THROW_ON_ERROR);
    expect(HashChain::verify((function () use ($rows) {
        yield from $rows;
    })(), hcSigningPayload(...)))->toBe($case['expected']['chain']);
    foreach ($rows as $row) {
        expect(HashChain::hashOf($row['prev_hash'], hcSigningPayload($row)))->toBe($row['hash']);
    }
    $head = $rows[0]['hash'];
    $failure = fn (int $seq, string $problem) => ['ok' => false, 'checked' => 1, 'head' => $head, 'seq' => $seq, 'problem' => $problem];
    $changed = $rows;
    $changed[1]['actor'] .= '!';
    expect(HashChain::verify($changed, hcSigningPayload(...)))->toBe($failure(2, 'hash_mismatch'));
    $deleted = $rows;
    array_splice($deleted, 1, 1);
    expect(HashChain::verify($deleted, hcSigningPayload(...)))->toBe($failure(3, 'sequence_gap'));
    $reordered = $rows;
    [$reordered[1], $reordered[2]] = [$reordered[2], $reordered[1]];
    expect(HashChain::verify($reordered, hcSigningPayload(...)))->toBe($failure(3, 'sequence_gap'));
})->with(function () {
    foreach (['sign/stored-chain', 'sign/stored-inputs'] as $suite) {
        foreach (hcCases($suite) as $case) {
            yield $case['id'] => [$suite, $case];
        }
    }
});

it('preserves all four sealed record types using only their public bytes and sodium', function (): void {
    $types = [];
    foreach (['sign/stored-chain', 'sign/stored-inputs'] as $suite) {
        foreach (hcCases($suite) as $case) {
            $input = $case['input'];
            $decode = fn (string $key) => json_decode(hcFile($suite, $input[$key]), true, 64, JSON_THROW_ON_ERROR);
            $records = [$decode('completion')];
            if ($input['mode'] === 'data') {
                $records = [...$records, ...$decode('signatures'), $decode('final')];
            }
            foreach ($records as $record) {
                $payload = $record;
                unset($payload['token'], $payload['seal']);
                $canonical = CanonicalJson::encode($payload);
                $type = $record['type'].':'.$record['version'];
                $prefix = match ($type) {
                    'fancy-sign.completion:1' => 'fsig_v1_',
                    'fancy-sign.completion:2' => 'fsig_v2_',
                    'fancy-sign.signature:1' => 'fsig_sig_v1_',
                    'fancy-sign.final:1' => 'fsig_fin_v1_',
                };
                expect($prefix.hash('sha256', $canonical))->toBe($record['token']);
                expect(sodium_crypto_sign_verify_detached(base64_decode($record['seal'], true), $canonical,
                    base64_decode($input['public_keys'][$record['key_id']], true)))->toBeTrue();
                $types[$type] = true;
            }
        }
    }
    $actual = array_keys($types);
    sort($actual);
    expect($actual)->toBe(['fancy-sign.completion:1', 'fancy-sign.completion:2', 'fancy-sign.final:1', 'fancy-sign.signature:1']);
});

it('reproduces the actual sealed mark, field-definition and step-up digests', function (array $case): void {
    $input = $case['input'];
    $value = json_decode(hcFile('sign/stored-inputs', $input['preimage']), false, 64, JSON_THROW_ON_ERROR);
    $canonical = CanonicalJson::encode($value);
    $records = json_decode(hcFile('sign/stored-inputs', $input['signatures']), true, 64, JSON_THROW_ON_ERROR);
    expect($canonical)->toBe(hcFile('sign/stored-inputs', $input['canonical']))
        ->and(hash('sha256', $canonical))->toBe($case['expected']['sha256'])
        ->and($records[0][$input['binding']['field']])->toBe($case['expected']['sha256']);
})->with(fn () => array_map(fn ($case) => [$case], hcCases('sign/stored-inputs')));
