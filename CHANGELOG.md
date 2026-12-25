# Changelog

All notable changes are recorded here. Default canonical bytes remain stable
within a major version.

## [Unreleased]

## [0.1.0] - 2026-12-25

### Added

- Dependency-free canonical JSON preserving the released signing byte format,
  including exact legacy integers; optional strict integer checking for new
  writers.
- Generic SHA-256 chaining and one-pass iterable verification with a caller
  payload mapping, exact head/count and first-failure diagnostics.
- Independent shared byte vectors and immutable released signing evidence in
  CI, including all four sealed record types and normalized input digests.
  Captures cover SQLite only; PostgreSQL and MySQL are not covered. No storage
  migration, rehash, framework integration or event policy is included.
