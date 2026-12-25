# fancy-hash-chain

Byte-stable canonical JSON and streaming SHA-256 hash-chain verification for
PHP **^8.4**. Two classes, no framework and no runtime package dependencies.

> **For agents.** Find the `fancy-hash-chain` backend package through the Fancy
> MCP catalog at `https://ui.particle.academy/mcp` (MCP id `fancy-ui`).
> [AGENTS.md](AGENTS.md) describes installation and API usage.

```bash
composer require 'particle-academy/fancy-hash-chain:>=0.1.0 <2.0'
```

## Canonical bytes

```php
use FancyHashChain\CanonicalJson;

$bytes = CanonicalJson::encode(['z' => [], 'a' => (object) []]);
// {"a":{},"z":[]}
$portableWrite = CanonicalJson::encode(['count' => 42], strictIntegers: true);
```

This preserves the released fancy-sign byte contract. Objects sort keys by
**UTF-8 byte order**, recursively; lists retain order. Output has no whitespace
and does not escape slashes, Unicode, U+2028 or U+2029. Empty arrays are `[]`;
use `stdClass` for `{}`. Decode JSON with `assoc: false` to preserve objects
whose keys are `"0"`, `"1"`, etc. This format is **not RFC 8785/JCS**.

Floats in JSON data are refused, including integral floats. Use integer or
string values. Legacy verification accepts every PHP integer, including
9007199254740993; a port needs integer-preserving decoding. Strict writing is
an explicit policy: `strictIntegers: true` refuses integers outside
[-9007199254740991, 9007199254740991], and accepts only JSON scalars, arrays
and `stdClass`. It never changes the default verification path. Legacy
JSON-serializable PHP objects retain their existing `json_encode` behavior;
they are outside the JSON-data contract and are refused in strict mode.

Invalid UTF-8 and unsupported values raise errors. NUL-prefixed object keys
retain the released PHP error; a writer must validate or clean them first.
Supply finite, acyclic JSON data. Encoding failures are never replaced by an
empty string or partial JSON.

## Hash and verify

```php
use FancyHashChain\HashChain;

$body = ['purpose' => 'invoice-audit/1', 'seq' => 1, 'action' => 'created'];
$row = [
    'seq' => 1,
    'prev_hash' => HashChain::GENESIS,
    'hash' => HashChain::hashOf(HashChain::GENESIS, $body),
    'body' => $body,
];
$result = HashChain::verify([$row], fn (array $row) => $row['body']);
// ['ok' => true, 'checked' => 1, 'head' => $row['hash']]
```

The exact formula is **SHA-256(previous + LF + canonical payload UTF-8 bytes)**,
returned as lowercase hexadecimal. Genesis is 64 zeroes. `hashOf` adds no fields
or domain prefix. New protocols can put a purpose/version in their payload;
existing protocols keep their original payload unchanged.

`verify(iterable $rows, callable $payload): array` traverses rows once, without
collecting them. Rows supply `seq`, `prev_hash`, `hash`; sequence starts at 1.
The callback owns every hashed field and any scope/schema validation. Throwing
from it or failing encoding reports `hash_mismatch` at that row. The first
sequence or link error reports `sequence_gap` or `broken_link`. Every result
includes `checked` and `head`; failures also include `seq` and `problem`.
Database locking, append transactions, row schemas and event names belong to
the caller. This package does not store rows or sign records.

Verification checks the rows supplied. It cannot establish that newest rows
were not removed or that a whole history was not rewritten. Retain the expected
head and count separately, or use an independently retained sealed record, and
compare them with the result. The caller owns that trust anchor.

## Compatibility promise and tests

**Default canonical bytes never change within a major version.** Stored
evidence is never migrated or rehashed to accommodate a code change. Tests use
language-neutral independent vectors plus actual released fancy-sign 0.7.1
stored chains, Completion, DataCompletion, SignatureRecord and FinalRecord
seals, and mark/field/step-up digest inputs. All must remain byte-identical.

The data lives in `particle-academy/fancy-conformance` (development only).
CI pins the shared source containing the supplementary fixtures; a missing
suite fails rather than skipping. `FANCY_CONFORMANCE_ROOT` can select that
fixture checkout for local tests. Run:

```bash
composer update
composer test
composer validate --strict
```

SQLite captures only. PostgreSQL and MySQL storage read-back behavior is **not
covered**. Fancy-sign exposes no pruning/correction operation, so no such
stored chain is claimed. Sodium is used only in compatibility tests to check
existing public signatures; it is not a runtime dependency of this package.

MIT. See [LICENSE](LICENSE), [AGENTS.md](AGENTS.md) for usage and
[CONTRIBUTING.md](CONTRIBUTING.md) for work on the package.
