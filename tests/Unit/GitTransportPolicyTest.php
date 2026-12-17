<?php

declare(strict_types=1);

namespace NomadRelay\Monorepo\Tests\Unit;

use NomadRelay\Monorepo\Distribution\GitTransportPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GitTransportPolicyTest extends TestCase
{
    /**
     * @param array<string, string> $config
     * @param array<string, string> $environment
     */
    #[DataProvider('policyProvider')]
    public function testAllowedProtocols(
        array $config,
        array $environment,
        string $expected,
    ): void {
        $policy = new GitTransportPolicy();

        $this->assertSame($expected, $policy->allowedProtocols($config, $environment));
    }

    /**
     * @return iterable<string, array{array<string, string>, array<string, string>, string}>
     */
    public static function policyProvider(): iterable
    {
        yield 'defaults' => [[], [], 'https:ssh:file'];
        yield 'non-interactive defaults' => [[], ['GIT_PROTOCOL_FROM_USER' => '0'], 'https:ssh'];
        yield 'explicit user' => [['protocol.allow' => 'user'], ['GIT_PROTOCOL_FROM_USER' => '1'], 'https:ssh:file'];
        yield 'default denial' => [['protocol.allow' => 'never'], [], ''];
        yield 'empty policy' => [['protocol.allow' => ''], [], ''];
        yield 'unknown policy' => [['protocol.ssh.allow' => 'invalid'], [], 'https:file'];
        yield 'specific exception' => [
            ['protocol.allow' => 'never', 'protocol.ssh.allow' => 'ALWAYS'],
            [],
            'ssh',
        ];
        yield 'explicit denial' => [
            ['protocol.allow' => 'always', 'protocol.file.allow' => 'never'],
            ['GIT_ALLOW_PROTOCOL' => 'file:ssh:http'],
            'ssh',
        ];
        yield 'empty inherited list' => [[], ['GIT_ALLOW_PROTOCOL' => ''], ''];
        yield 'no intersection' => [[], ['GIT_ALLOW_PROTOCOL' => 'http:git'], ''];
        yield 'no custom protocols' => [['protocol.allow' => 'always'], ['GIT_ALLOW_PROTOCOL' => 'custom:https'], 'https'];
        yield 'restricted user' => [
            ['protocol.allow' => 'user', 'protocol.https.allow' => 'always'],
            ['GIT_PROTOCOL_FROM_USER' => '0'],
            'https',
        ];
    }
}
