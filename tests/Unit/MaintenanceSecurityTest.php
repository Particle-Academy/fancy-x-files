<?php

declare(strict_types=1);

use ParticleAcademy\XFiles\Files\AgentsTxt;
use ParticleAcademy\XFiles\Files\HumansTxt;
use ParticleAcademy\XFiles\Files\LlmsTxt;
use ParticleAcademy\XFiles\Files\RobotsTxt;
use ParticleAcademy\XFiles\Files\SecurityTxt;
use ParticleAcademy\XFiles\Files\Sitemap;
use ParticleAcademy\XFiles\Robots\RobotsPolicy;

it('does not depend on the regular expression backtracking limit for access decisions', function (): void {
    $policy = RobotsPolicy::parse("User-agent: *\nDisallow: /a*b$\n");
    $oldLimit = ini_set('pcre.backtrack_limit', '0');
    $oldJit = ini_set('pcre.jit', '0');
    try {
        $blocked = $policy->disallowed('/aaab');
    } finally {
        ini_set('pcre.backtrack_limit', $oldLimit);
        ini_set('pcre.jit', $oldJit);
    }
    expect($blocked)->toBeTrue();
});

it('looks up other agents when a stored name contains only digits', function (): void {
    $policy = RobotsPolicy::parse("User-agent: 123\nDisallow: /\n");
    expect($policy->allowed('/x', 'SomeBot'))->toBeTrue()
        ->and($policy->allowed('/x', 'SomeBot/123'))->toBeFalse();
});

it('keeps each generated single-line value on its line', function (array $case): void {
    $class = ['AgentsTxt' => AgentsTxt::class, 'HumansTxt' => HumansTxt::class,
        'LlmsTxt' => LlmsTxt::class, 'RobotsTxt' => RobotsTxt::class,
        'SecurityTxt' => SecurityTxt::class, 'Sitemap' => Sitemap::class][$case['class']];
    expect($class::fromArray($case['config'])->render())->toBe($case['render']);
})->with(function (): array {
    $cases = json_decode(file_get_contents(__DIR__.'/../fixtures/security-values.json'), true, 512, JSON_THROW_ON_ERROR);

    return array_combine(array_column($cases, 'id'), array_map(static fn (array $case): array => [$case], $cases));
});
