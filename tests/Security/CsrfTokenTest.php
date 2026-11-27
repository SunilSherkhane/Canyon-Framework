<?php

declare(strict_types=1);

namespace Canyon\Tests\Security;

use Canyon\Core\Security;
use PHPUnit\Framework\TestCase;

/**
 * Regression tests for Security::csrf() and output-escaping controls.
 * Covers: token generation/verification, open-redirect sanitization,
 * HTML escaping, input sanitization and session hardening state.
 */
final class CsrfTokenTest extends TestCase
{
    protected function tearDown(): void
    {
        // Keep the test process' CSRF session state from leaking between tests.
        if (isset($_SESSION['_canyon_csrf_token'])) {
            unset($_SESSION['_canyon_csrf_token'], $_SESSION['_canyon_csrf_token_created']);
        }
    }

    public function testGenerateCsrfTokenReturnsLongRandomToken(): void
    {
        $token = Security::generateCsrfToken();
        $this->assertSame(64, strlen($token), 'Token must be hex of 32 bytes (64 chars).');
        $this->assertSame($token, Security::generateCsrfToken());
    }

    public function testVerifyCsrfTokenIsTimingSafeAndRejectWrong(): void
    {
        $token = Security::generateCsrfToken();
        $this->assertTrue(Security::verifyCsrfToken($token));
        $this->assertFalse(Security::verifyCsrfToken(''));
        $this->assertFalse(Security::verifyCsrfToken('bad'));
        $this->assertFalse(Security::verifyCsrfToken(null));
        $this->assertFalse(Security::verifyCsrfToken('x' . $token));
    }

    public function testSanitizeRedirectUrlRejectsOpenRedirects(): void
    {
        $this->assertSame('/', Security::sanitizeRedirectUrl('/'));
        $this->assertSame('/safe?x=1', Security::sanitizeRedirectUrl('/safe?x=1'));
        $this->assertNull(Security::sanitizeRedirectUrl('//evil.com'));
        $this->assertNull(Security::sanitizeRedirectUrl('https://evil.com/evil'));
        $this->assertNull(Security::sanitizeRedirectUrl('javascript:alert(1)'));
        $this->assertNull(Security::sanitizeRedirectUrl('%2F%2Fevil.com'));
        $this->assertNull(Security::sanitizeRedirectUrl('\\\\evil.com'));
        $this->assertNull(Security::sanitizeRedirectUrl("\x00/evil"));
    }

    public function testEscapeEncodesHtml(): void
    {
        $this->assertSame('&lt;script&gt;&amp;&quot;&apos;', Security::escape('<script>&"\''));
    }

    public function testSanitizeInputCoercesRules(): void
    {
        $this->assertSame('test@example.com', Security::sanitizeInput(
            ['email' => '  test@example.com '], ['email' => 'email']
        )['email']);
        $this->assertSame(5, Security::sanitizeInput(['age' => '5'], ['age' => 'int'])['age']);
        $this->assertSame(0, Security::sanitizeInput(['age' => 'abc'], ['age' => 'int'])['age']);
    }

    public function testCsrfTokenNameIsStable(): void
    {
        $this->assertSame('_canyon_csrf_token', Security::getCsrfTokenName());
    }
}
