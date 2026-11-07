<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

final class FunctionsTest extends TestCase
{
    public function testEsc(): void
    {
        $this->assertSame(
            '&lt;b&gt;&quot;quoted&quot;&lt;/b&gt;',
            esc('<b>"quoted"</b>')
        );
    }

    public function testUrl(): void
    {
        $this->assertSame(ROOT_URL, url());
        $this->assertSame(ROOT_URL . '/signin', url('signin'));
        $this->assertSame(ROOT_URL . '/signin', url('/signin'));
    }

    public function testGetDate(): void
    {
        $this->assertSame('7th Nov, 2026', get_date('2026-11-07'));
        $this->assertSame('', get_date(null));
    }

    public function testRandomString(): void
    {
        $value = get_random_string_max(12);

        $this->assertSame(12, strlen($value));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]+$/', $value);
    }

    public function testOldValuePrefersPostAndFallsBackToFlashedInput(): void
    {
        $_POST = ['email' => 'jane@example.com'];
        $_SESSION['APP']['old_input'] = ['email' => 'old@example.com', 'fname' => 'Jane'];

        $this->assertSame('jane@example.com', old_value('email'));
        $this->assertSame('Jane', old_value('fname'));
        $this->assertSame('', old_value('missing'));

        unset($_POST['email']);
        $this->assertSame('old@example.com', old_value('email'));

        $_POST = [];
        $_SESSION['APP']['old_input'] = [];
    }

    public function testPaginationVars(): void
    {
        $_GET['page'] = '3';
        $vars = get_pagination_vars();

        $this->assertSame(3, $vars['page']);
        $this->assertSame(2, $vars['prev_page']);
        $this->assertSame(4, $vars['next_page']);

        unset($_GET['page']);
        $this->assertSame(1, get_pagination_vars()['page']);
    }
}
