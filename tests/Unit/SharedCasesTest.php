<?php

declare(strict_types=1);

use ParticleAcademy\XFiles\Files\AgentsTxt;
use ParticleAcademy\XFiles\Files\HumansTxt;
use ParticleAcademy\XFiles\Files\LlmsTxt;
use ParticleAcademy\XFiles\Files\RobotsTxt;
use ParticleAcademy\XFiles\Files\SecurityTxt;
use ParticleAcademy\XFiles\Files\Sitemap;
use ParticleAcademy\XFiles\Robots\RobotsPolicy;

/*
 * tests/fixtures/shared-cases.json is the same file in the PHP, Node and Python
 * packages. Change all three copies together, and this hash in each suite.
 */
const SHARED_CASES_SHA256 = '8659d6e161cf55c87348245e91510d0d0277fde5b974125a1724b774b737faf3';

function sharedCasesText(): string
{
    // A Windows checkout may have CRLF line endings; the content is what counts.
    return str_replace("\r\n", "\n", (string) file_get_contents(__DIR__.'/../fixtures/shared-cases.json'));
}

/** @return array<string, array{array<string, mixed>}> */
function sharedCases(string $section): array
{
    $cases = json_decode(sharedCasesText(), true, 512, JSON_THROW_ON_ERROR)[$section];

    return array_combine(array_column($cases, 'id'), array_map(static fn (array $case): array => [$case], $cases));
}

/** @param  list<array{string, int}>  $parts */
function repeated(array $parts): string
{
    return implode('', array_map(static fn (array $part): string => str_repeat(...$part), $parts));
}

/** @return list<string> */
function allowLines(RobotsTxt $robots): array
{
    preg_match_all('/^Allow: (.*)$/m', $robots->render(), $found);

    return $found[1];
}

it('has the same shared cases as the Node and Python packages', function (): void {
    expect(hash('sha256', sharedCasesText()))->toBe(SHARED_CASES_SHA256);
});

it('matches robots rules like the other languages', function (array $case): void {
    $policy = RobotsPolicy::parse($case['robots']);

    foreach ($case['asks'] as [$path, $agent, $allowed]) {
        expect($policy->allowed($path, $agent))->toBe($allowed, json_encode([$path, $agent]));
    }
})->with(fn (): array => sharedCases('matching'));

it('answers a hostile rule at once, and correctly', function (array $case): void {
    $policy = RobotsPolicy::parse("User-agent: *\nDisallow: ".repeated($case['pattern'])."\n");
    $path = repeated($case['path']);

    $started = hrtime(true);
    $matched = $policy->disallowed($path);

    expect($matched)->toBe($case['matches'])
        ->and((hrtime(true) - $started) / 1e9)->toBeLessThan(2.0);
})->with(fn (): array => sharedCases('hostile'));

it('keeps a single-line value on its line', function (array $case): void {
    $class = [
        'AgentsTxt' => AgentsTxt::class, 'HumansTxt' => HumansTxt::class, 'LlmsTxt' => LlmsTxt::class,
        'RobotsTxt' => RobotsTxt::class, 'SecurityTxt' => SecurityTxt::class, 'Sitemap' => Sitemap::class,
    ][$case['class']];

    expect($class::fromArray($case['config'])->render())->toBe($case['render']);
})->with(fn (): array => sharedCases('injection'));

it('drops every Allow that re-opens a protected path, whichever call came first', function (array $case): void {
    $allowed = RobotsTxt::make()->userAgent('*')->allow(...$case['allow'])->protect(...$case['protect']);
    $protected = RobotsTxt::make()->protect(...$case['protect'])->userAgent('*')->allow(...$case['allow']);

    foreach ([$allowed, $protected] as $robots) {
        expect(allowLines($robots))->toBe($case['kept'])
            ->and($robots->validate())->toBe([]);

        foreach ($case['blocked'] as $path) {
            expect($robots->policy()->allowed($path))->toBeFalse($path);
        }
        foreach ($case['open'] as $path) {
            expect($robots->policy()->allowed($path))->toBeTrue($path);
        }
    }
})->with(fn (): array => sharedCases('protect'));

it('protects a path from crawlers that no group names', function (array $case): void {
    $robots = RobotsTxt::fromArray($case['config']);

    expect($robots->render())->toBe($case['render'])
        ->and($robots->validate())->toBe($case['issues']);
    foreach ($case['asks'] as [$path, $agent, $allowed]) {
        expect($robots->policy()->allowed($path, $agent))->toBe($allowed, json_encode([$path, $agent]));
    }
})->with(fn (): array => sharedCases('default_group'));

it('evaluates a numeric User-agent group instead of throwing', function (): void {
    $policy = RobotsPolicy::parse("User-agent: 123\nDisallow: /\n");

    expect($policy->allowed('/x', 'SomeBot'))->toBeTrue()
        ->and($policy->allowed('/x', 'SomeBot/123'))->toBeFalse();
});
