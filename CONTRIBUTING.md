# Contributing

Runtime code is exactly `src/CanonicalJson.php` and `src/HashChain.php`.
No service provider, database, dependency package or business event schema
belongs here. Consumer usage is in AGENTS.md; the byte contract is in README.

Default bytes are the released fancy-sign contract and stay unchanged within
a major version. Keep large integers, objects versus lists, numeric-looking
keys, UTF-8 key order and unescaped line separators. Strict integer checks are
opt-in for new writers. The generic verifier owns only the sequence/link/hash
walk; each consumer retains its payload fields and scope validation.

Write a failing test first. Run `composer test` (warnings, risky tests and skips
fail), `composer validate --strict`, and PHP syntax checks. Shared vectors and
historical signing captures must run in CI. A missing suite fails. The
development-only `FANCY_CONFORMANCE_ROOT` selects an explicit fixture checkout
through the real shared loader, never a private loader copy.

Keep SQLite forced and provider keys blank. Stored compatibility inputs are
append-only in fancy-conformance; do not regenerate or edit them. Tests check
all four released sealed record types as well as the event chains and the
normalized mark, step-up and field-definition digests. Sodium is test-only.
PostgreSQL and MySQL captures are not covered. No historical pruned/corrected
signing chain exists because fancy-sign has no operation producing one.
