<?php

namespace Tests\Unit;

use App\Enums\AccessDecision;
use App\Enums\AccessType;
use App\Enums\BindingType;
use App\Enums\SyncStatus;
use PHPUnit\Framework\TestCase;

class EnumsTest extends TestCase
{
    public function test_enum_values(): void
    {
        $this->assertSame('staff', BindingType::Staff->value);
        $this->assertSame('vehicle', BindingType::Vehicle->value);
        $this->assertSame('running', SyncStatus::Running->value);
        $this->assertSame('success', SyncStatus::Success->value);
        $this->assertSame('error', SyncStatus::Error->value);
        $this->assertSame('allowed', AccessDecision::Allowed->value);
        $this->assertSame('denied', AccessDecision::Denied->value);
        $this->assertSame('tag', AccessType::Tag->value);
        $this->assertSame('manual', AccessType::Manual->value);
    }
}
