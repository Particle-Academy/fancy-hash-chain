# Using fancy-hash-chain

Install `particle-academy/fancy-hash-chain` with Composer. PHP ^8.4 and JSON
are required; there are no runtime package dependencies or Laravel provider.

The Fancy MCP catalog is `https://ui.particle.academy/mcp` (MCP id `fancy-ui`).
Use backend-package search for slug `fancy-hash-chain` and its install
instructions; this is a backend library, not a UI component.

- `FancyHashChain\CanonicalJson::encode(mixed $value, bool $strictIntegers = false): string`
  emits the legacy signing format. Keep JSON objects as `stdClass`. Floats are
  refused; integers above 2^53 stay exact. Opt into strict integers only for
  new writes, never while verifying existing evidence.
- `FancyHashChain\HashChain::hashOf(string $previous, mixed $payload): string`
  hashes previous + LF + canonical UTF-8 bytes with PHP's SHA-256.
- `HashChain::verify(iterable $rows, callable $payload): array` reads rows once.
  Supply the exact payload mapping and validate scope/schema in that callback.
  It returns `ok`, `checked`, `head`, and on failure `seq`, `problem`.

The consumer owns fields, event types, locking and storage. Keep an expected
head/count elsewhere if completeness matters. New protocols may include a
purpose in their payload; do not add one to an existing chain.

See README for the exact byte contract and limits. Notes for changing this
repository are in CONTRIBUTING.md. Never regenerate historical fixtures to
make a changed encoder pass.
