<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Studiobarg\User\Domain\ValueObjects\RoleName;
use Studiobarg\User\Domain\Entities\User;
use Studiobarg\User\Domain\Enums\UserStatus as UserStatusEnum;
use Studiobarg\User\Domain\Enums\UserType;
use Studiobarg\User\Domain\Exceptions\UnauthorizedRoleAssignmentException;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Password;
use Studiobarg\User\Domain\ValueObjects\UserId;
use Studiobarg\User\Domain\ValueObjects\Username;
use Studiobarg\User\Domain\ValueObjects\UserStatus;

final class DomainSecurityTest extends TestCase
{
    // ==========================================
    // 1. UserType Enum & Legacy Purge
    // ==========================================

    public function test_user_type_contains_only_standard_roles(): void
    {
        $cases = UserType::cases();
        $values = UserType::values();

        $this->assertCount(3, $cases);
        $this->assertEquals(['super admin', 'admin', 'user'], $values);

        // Ensure legacy real estate roles are completely absent
        $this->assertFalse(in_array('consultant', $values, true));
        $this->assertFalse(in_array('agency', $values, true));
        $this->assertFalse(in_array('independent', $values, true));
        $this->assertFalse(in_array('property', $values, true));
    }

    public function test_user_type_helpers(): void
    {
        $superAdmin = UserType::SUPER_ADMIN;
        $admin = UserType::ADMIN;
        $user = UserType::USER;

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($admin->isSuperAdmin());

        $this->assertTrue($superAdmin->isAdmin());
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($user->isAdmin());

        $this->assertTrue($user->isUser());
        $this->assertFalse($admin->isUser());
    }

    // ==========================================
    // 2. UserStatus Enum & Value Object
    // ==========================================

    public function test_user_status_enum_lifecycle(): void
    {
        $this->assertEquals('active', UserStatusEnum::ACTIVE->value);
        $this->assertEquals('inactive', UserStatusEnum::INACTIVE->value);
        $this->assertEquals('ban', UserStatusEnum::BANNED->value);

        $this->assertTrue(UserStatusEnum::ACTIVE->isActive());
        $this->assertTrue(UserStatusEnum::INACTIVE->isInactive());
        $this->assertTrue(UserStatusEnum::BANNED->isBanned());
    }

    public function test_user_status_vo_and_interoperability(): void
    {
        $activeVO = UserStatus::active();
        $this->assertTrue($activeVO->isActive());
        $this->assertEquals(UserStatusEnum::ACTIVE, $activeVO->toEnum());

        $bannedVO = UserStatus::banned();
        $this->assertTrue($bannedVO->isBanned());

        $fromEnum = UserStatus::fromEnum(UserStatusEnum::INACTIVE);
        $this->assertTrue($fromEnum->isInactive());

        $this->expectException(InvalidArgumentException::class);
        new UserStatus('invalid_status_xyz');
    }

    // ==========================================
    // 3. Email Value Object
    // ==========================================

    public function test_email_normalizes_and_validates(): void
    {
        $email = Email::fromString('  User.Test@Example.COM  ');
        $this->assertEquals('user.test@example.com', $email->value());
        $this->assertEquals('user.test@example.com', (string) $email);
    }

    public function test_email_rejects_invalid_formats_and_header_injections(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Email::fromString("victim@domain.com\r\nBcc: attacker@evil.com");
    }

    public function test_email_rejects_empty(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Email::fromString('   ');
    }

    // ==========================================
    // 4. Mobile Value Object
    // ==========================================

    public function test_mobile_normalizes_persian_arabic_digits_and_prefixes(): void
    {
        // Persian digits with +98 prefix
        $mobile1 = Mobile::fromString('+۹۸۹۱۲۳۴۵۶۷۸۹');
        $this->assertEquals('09123456789', $mobile1->value());

        // Arabic digits with 0098 prefix
        $mobile2 = Mobile::fromString('۰۰۹۸۹۱۲۳۴۵۶۷۸۹');
        $this->assertEquals('09123456789', $mobile2->value());

        // International 98 without leading +
        $mobile3 = Mobile::fromString('989123456789');
        $this->assertEquals('09123456789', $mobile3->value());

        // Standard 0912
        $mobile4 = Mobile::fromString('09123456789');
        $this->assertEquals('09123456789', $mobile4->value());

        // Masked representation
        $this->assertEquals('0912***6789', $mobile1->getMasked());
    }

    public function test_mobile_rejects_invalid_numbers(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Mobile::fromString('08123456789'); // Not starting with 09
    }

    // ==========================================
    // 5. Password Value Object
    // ==========================================

    public function test_password_hashes_and_verifies(): void
    {
        $raw = 'SecretP@ssw0rd!';
        $password = Password::fromRaw($raw);

        $this->assertNotEmpty($password->hashedValue());
        $this->assertNotEquals($raw, $password->hashedValue());
        $this->assertTrue($password->verify($raw));
        $this->assertFalse($password->verify('WrongPassword123!'));

        // Verify plain text is never exposed
        $this->assertEquals('********', (string) $password);
        $debug = $password->__debugInfo();
        $this->assertEquals(['hashedValue' => '********'], $debug);
    }

    public function test_password_rejects_short_length(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('at least 8 characters');
        Password::fromRaw('Ab1!');
    }

    public function test_password_rejects_over_72_characters(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot exceed 72 bytes');
        Password::fromRaw(str_repeat('A', 70) . 'a1!');
    }

    public function test_password_rejects_missing_uppercase(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('uppercase');
        Password::fromRaw('lowercase1@!');
    }

    public function test_password_rejects_missing_lowercase(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('lowercase');
        Password::fromRaw('UPPERCASE1@!');
    }

    public function test_password_rejects_missing_number(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('number');
        Password::fromRaw('Uppercase@!');
    }

    public function test_password_rejects_missing_special_character(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('special character');
        Password::fromRaw('Uppercase123');
    }

    // ==========================================
    // 6. Username Value Object
    // ==========================================

    public function test_username_normalizes_to_lowercase(): void
    {
        $username = Username::fromString('  John_Doe-99.pro  ');
        $this->assertEquals('john_doe-99.pro', $username->value());
        $this->assertTrue($username->equals('JOHN_DOE-99.PRO'));
    }

    public function test_username_rejects_reserved_words(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('reserved');
        Username::fromString('admin');
    }

    public function test_username_rejects_superadmin_reserved(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('reserved');
        Username::fromString('SuperAdmin');
    }

    public function test_username_rejects_purely_numeric(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('only numbers');
        Username::fromString('123456789');
    }

    public function test_username_rejects_consecutive_special_chars(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Username::fromString('john..doe');
    }

    public function test_username_rejects_leading_trailing_symbols(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Username::fromString('_johndoe');
    }

    // ==========================================
    // 7. UserId Value Object
    // ==========================================

    public function test_userid_accepts_uuid_and_ulid(): void
    {
        // UUID v4
        $uuidStr = '550e8400-e29b-41d4-a716-446655440000';
        $userId1 = UserId::fromString($uuidStr);
        $this->assertEquals($uuidStr, $userId1->value());

        // ULID (26 chars)
        $ulidStr = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
        $userId2 = UserId::fromString($ulidStr);
        $this->assertEquals($ulidStr, $userId2->value());

        // Generated UUID
        $generated = UserId::generate();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $generated->value());
    }

    public function test_userid_rejects_invalid_format(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UserId::fromString('invalid-id-payload');
    }

    // ==========================================
    // 8. User Entity & RolePermission Integration
    // ==========================================

    public function test_user_entity_lifecycle_and_role_management(): void
    {
        $user = new User(
            id: UserId::generate(),
            name: 'John Doe',
            email: Email::fromString('john@example.com'),
            status: UserStatusEnum::ACTIVE,
            mobile: Mobile::fromString('09121112233'),
            password: Password::fromRaw('SecureP@ss123'),
            username: Username::fromString('john_doe')
        );

        $this->assertTrue($user->isActive());
        $this->assertFalse($user->isSuperAdmin());
        $this->assertFalse($user->isAdmin());

        // Assign 'user' role
        $user->assignRole(RoleName::fromString('user'));
        $this->assertTrue($user->hasRole('user'));
        $this->assertFalse($user->isAdmin());

        // Assign 'admin' role
        $user->assignRole('admin');
        $this->assertTrue($user->hasRole('admin'));
        $this->assertTrue($user->isAdmin());
        $this->assertFalse($user->isSuperAdmin());

        // Assign 'Super Admin' role
        $user->assignRole(RoleName::fromString('Super Admin'));
        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue($user->isAdmin());

        // Remove role
        $user->removeRole('admin');
        $this->assertFalse($user->hasRole('admin'));
        // Still is admin because of Super Admin
        $this->assertTrue($user->isAdmin());

        // Status transition
        $user->ban();
        $this->assertTrue($user->isBanned());
        $this->assertFalse($user->isActive());
    }

    public function test_user_entity_has_no_eloquent_traits(): void
    {
        $reflection = new \ReflectionClass(User::class);
        $traits = $reflection->getTraitNames();

        // Must NOT use Illuminate\Database\Eloquent\Concerns\HasUuids
        $this->assertNotContains('Illuminate\Database\Eloquent\Concerns\HasUuids', $traits);
        $this->assertEmpty($traits, 'Domain Entity should be free of ORM traits.');
    }

    // ==========================================
    // 9. UnauthorizedRoleAssignmentException
    // ==========================================

    public function test_unauthorized_role_assignment_exception(): void
    {
        $ex = UnauthorizedRoleAssignmentException::forSuperAdminAssignment();
        $this->assertEquals(403, $ex->getStatusCode());
        $this->assertStringContainsString('Privilege Escalation Protection', $ex->getMessage());
        $this->assertStringContainsString('Super Admin', $ex->getMessage());
    }
}

