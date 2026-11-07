<?php

declare(strict_types=1);

namespace Tests;

use Core\Session;
use PHPUnit\Framework\TestCase;

final class SessionTest extends TestCase
{
    private Session $session;

    protected function setUp(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $_SESSION = [];
        $this->session = new Session();
    }

    public function testSetGetAndPop(): void
    {
        $this->session->set('name', 'Jane');
        $this->assertSame('Jane', $this->session->get('name'));
        $this->assertSame('Jane', $this->session->pop('name'));
        $this->assertSame('', $this->session->get('name'));
    }

    public function testSetAcceptsAnArray(): void
    {
        $this->session->set(['a' => 1, 'b' => 2]);

        $this->assertSame(1, $this->session->get('a'));
        $this->assertSame(2, $this->session->get('b'));
    }

    public function testCsrfTokenIsStableAndSafe(): void
    {
        $token = $this->session->csrf_token();

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        $this->assertSame($token, $this->session->csrf_token());
    }

    public function testCsrfValidation(): void
    {
        $token = $this->session->csrf_token();

        $this->assertTrue($this->session->validate_csrf($token));
        $this->assertFalse($this->session->validate_csrf('not-the-token'));
        $this->assertFalse($this->session->validate_csrf(null));
    }

    public function testRotateCsrfTokenChangesTheValue(): void
    {
        $first = $this->session->csrf_token();
        $second = $this->session->rotateCsrfToken();

        $this->assertNotSame($first, $second);
        $this->assertTrue($this->session->validate_csrf($second));
        $this->assertFalse($this->session->validate_csrf($first));
    }

    public function testAuthAndLogout(): void
    {
        $this->assertFalse($this->session->is_logged_in());

        $this->session->auth(['id' => 1, 'name' => 'Jane']);

        $this->assertTrue($this->session->is_logged_in());
        $this->assertSame('Jane', $this->session->user('name'));

        $this->session->logout();
        $this->assertFalse($this->session->is_logged_in());
    }
}
