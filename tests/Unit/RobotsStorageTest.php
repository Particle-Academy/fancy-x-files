<?php

declare(strict_types=1);

use ParticleAcademy\XFiles\Robots\RobotsPolicy;

it('stores shared rule blocks once while keeping every access decision', function (): void {
    $fixture = json_decode(file_get_contents(__DIR__.'/../fixtures/robots-blocks.json'), true, 512, JSON_THROW_ON_ERROR);
    $policy = RobotsPolicy::parse($fixture['text']);
    foreach ($fixture['cases'] as [$agent,$path,$allowed]) {
        expect($policy->allowed($path, $agent))->toBe($allowed);
    }
    $records = 0;
    $walk = static function (mixed $value) use (&$walk, &$records): void {
        if (! is_array($value)) {
            return;
        }
        if (isset($value['type'],$value['pattern'])) {
            $records++;

            return;
        }
        foreach ($value as $child) {
            $walk($child);
        }
    };
    foreach ((new ReflectionClass($policy))->getProperties() as $property) {
        $walk($property->getValue($policy));
    }
    expect($records)->toBe($fixture['storedRules']);
});
