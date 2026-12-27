<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Unit\Application\Services;

use PHPUnit\Framework\TestCase;
use Studiobarg\Notification\Application\Services\TemplateCompilerService;

final class TemplateCompilerServiceTest extends TestCase
{
    private TemplateCompilerService $compiler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->compiler = new TemplateCompilerService();
    }

    public function test_compiles_simple_placeholders(): void
    {
        $template = 'Hello, {{ name }}! Your code is {{ code }}.';
        $payload = ['name' => 'Alice', 'code' => 123456];

        $result = $this->compiler->compile($template, $payload);
        $this->assertSame('Hello, Alice! Your code is 123456.', $result);
    }

    public function test_compiles_nested_dot_notation(): void
    {
        $template = 'Welcome {{ user.profile.first_name }} {{ user.profile.last_name }}!';
        $payload = [
            'user' => [
                'profile' => [
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                ],
            ],
        ];

        $result = $this->compiler->compile($template, $payload);
        $this->assertSame('Welcome John Doe!', $result);
    }

    public function test_escapes_xss_payloads(): void
    {
        $template = 'Comment: {{ comment }}';
        $payload = [
            'comment' => '<script>alert("XSS")</script><img src="x" onerror="evil()">'
        ];

        $result = $this->compiler->compile($template, $payload);
        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringNotContainsString('<img', $result);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;', $result);
    }

    public function test_prevents_ssti_and_recursive_placeholder_expansion(): void
    {
        // Attacker payload contains placeholder syntax intended to be expanded in a second pass
        $template = 'Message: {{ note }}';
        $payload = [
            'note' => 'My note {{ secret }}',
            'secret' => 'SUPER_CONFIDENTIAL_KEY',
        ];

        $result = $this->compiler->compile($template, $payload);

        // The nested {{ secret }} inside the payload must NOT be expanded to SUPER_CONFIDENTIAL_KEY
        $this->assertStringNotContainsString('SUPER_CONFIDENTIAL_KEY', $result);
        $this->assertStringContainsString('&#123;&#123;', $result);
    }

    public function test_defangs_blade_directives(): void
    {
        $template = 'Bio: {{ bio }}';
        $payload = [
            'bio' => '@php phpinfo(); @endphp @include("admin.secret")',
        ];

        $result = $this->compiler->compile($template, $payload);
        $this->assertStringNotContainsString('@php', $result);
        $this->assertStringNotContainsString('@include', $result);
        $this->assertStringContainsString('&#64;php', $result);
    }

    public function test_strips_null_bytes_and_dangerous_control_characters(): void
    {
        $template = 'User: {{ name }}';
        $payload = [
            'name' => "Malicious\x00User\x07Admin",
        ];

        $result = $this->compiler->compile($template, $payload);
        $this->assertSame('User: MaliciousUserAdmin', $result);
    }

    public function test_defangs_dangerous_protocols(): void
    {
        $template = 'Click here: {{ link }}';
        $payload = [
            'link' => 'javascript:alert(document.cookie)',
        ];

        $result = $this->compiler->compile($template, $payload);
        $this->assertStringNotContainsString('javascript:', $result);
        $this->assertStringContainsString('unsafe:', $result);
    }
}

