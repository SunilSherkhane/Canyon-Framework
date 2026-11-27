<?php

declare(strict_types=1);

namespace Canyon\Tests\Security;

use Canyon\Core\Validation;
use PHPUnit\Framework\TestCase;

/**
 * Regression tests for the Validation class: rule application, failure
 * collection and the validateOrFail() rejection path.
 */
final class ValidationTest extends TestCase
{
    public function testPassesWhenAllRulesApply(): void
    {
        $v = new Validation(
            ['email' => 'me@example.com', 'age' => '30'],
            ['email' => 'email', 'age' => 'int']
        );
        $this->assertTrue($v->passes());
        $this->assertEmpty($v->errors());
    }

    public function testFailsWhenARuleBreaks(): void
    {
        $v = new Validation(['email' => 'not-an-email'], ['email' => 'email']);
        $this->assertTrue($v->fails());
        $this->assertArrayHasKey('email', $v->errors());
        $this->assertSame('The email field must be a valid email address.', $v->firstError());
    }

    public function testDefaultMessagesForMixedRules(): void
    {
        $v = new Validation(['name' => ''], ['name' => 'required|string']);
        $this->assertTrue($v->fails());
        $this->assertSame('The name field is required.', $v->firstError());
    }

    public function testValidateOrFailThrowsOnFailure(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The email field must be a valid email address.');
        $validator = new Validation(['email' => 'nope'], ['email' => 'email']);
        $validator->validateOrFail();
    }

    public function testMinLengthRule(): void
    {
        $v = new Validation(['pass' => 'abcde'], ['pass' => 'min_length:3']);
        $this->assertTrue($v->passes());
        $v = new Validation(['pass' => 'ab'], ['pass' => 'min_length:3']);
        $this->assertTrue($v->fails());
    }
}
