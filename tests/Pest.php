<?php

declare(strict_types=1);

use ParticleAcademy\Conformance\Conformance;

function hcRoot(): ?string
{
    $root = getenv('FANCY_CONFORMANCE_ROOT');

    return $root === false || $root === '' ? null : $root;
}

function hcCases(string $suite): array
{
    return Conformance::cases($suite, hcRoot());
}

function hcFile(string $suite, array $reference): string
{
    return Conformance::fixtureBytes($suite, $reference, hcRoot());
}

/** The SIGNING contract, owned by the consumer, not the generic package. */
function hcSigningPayload(array $row): array
{
    $data = is_string($row['data']) ? json_decode($row['data'], false, 512, JSON_THROW_ON_ERROR) : $row['data'];

    return ['seq' => (int) $row['seq'], 'envelope_id' => $row['envelope_id'],
        'at' => $row['at'], 'type' => $row['type'], 'actor' => $row['actor'], 'source' => $row['source'],
        'ip' => $row['ip'], 'user_agent' => $row['user_agent'], 'data' => $data === [] ? new stdClass : $data];
}
