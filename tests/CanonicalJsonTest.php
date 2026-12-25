<?php

declare(strict_types=1);

use FancyHashChain\CanonicalJson;
use FancyHashChain\HashChain;

it('matches independently generated canonical UTF-8 and chain bytes', function (array $case): void {
    $value = json_decode($case['input']['json'], false, 512, JSON_THROW_ON_ERROR);
    $canonical = CanonicalJson::encode($value);
    expect($canonical)->toBe($case['expected']['canonical'])
        ->and(hash('sha256', $canonical))->toBe($case['expected']['sha256'])
        ->and(HashChain::hashOf($case['input']['previous'], $value))->toBe($case['expected']['chain_hash']);
})->with(fn () => array_map(fn ($case) => [$case], hcCases('hash-chain/canonical')));

it('keeps legacy integers while strict writing is an explicit opt-in', function (): void {
    expect(CanonicalJson::encode(['n' => 9007199254740993]))->toBe('{"n":9007199254740993}')
        ->and(CanonicalJson::encode(['n' => -9007199254740993]))->toBe('{"n":-9007199254740993}')
        ->and(CanonicalJson::encode(['n' => 9007199254740991], strictIntegers: true))->toBe('{"n":9007199254740991}');
    foreach ([9007199254740993, -9007199254740993, PHP_INT_MAX, PHP_INT_MIN] as $number) {
        expect(fn () => CanonicalJson::encode(['nested' => (object) ['n' => $number]], strictIntegers: true))->toThrow(InvalidArgumentException::class);
    }
});

it('refuses floats even when nested', function (mixed $value): void {
    expect(fn () => CanonicalJson::encode($value))->toThrow(InvalidArgumentException::class);
})->with([[1.0], [[1.5]], [(object) ['n' => NAN]], [(object) ['n' => INF]], [['x' => ['n' => -INF]]]]);

it('raises on invalid UTF-8, resources and NUL-prefixed object keys', function (): void {
    expect(fn () => CanonicalJson::encode("\xFF"))->toThrow(JsonException::class);
    $resource = fopen('php://memory', 'r');
    try {
        expect(fn () => CanonicalJson::encode($resource))->toThrow(JsonException::class);
    } finally {
        fclose($resource);
    }
    expect(fn () => CanonicalJson::encode(["\0invalid" => 'x']))->toThrow(Error::class);
});

it('preserves legacy JSON-serializable values while strict write mode accepts JSON data only', function (): void {
    $value = new class implements JsonSerializable
    {
        public function jsonSerialize(): mixed
        {
            return ['x' => 1];
        }
    };
    expect(CanonicalJson::encode($value))->toBe('{"x":1}')
        ->and(fn () => CanonicalJson::encode($value, strictIntegers: true))->toThrow(InvalidArgumentException::class);
});
