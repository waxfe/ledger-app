<?php

namespace Tests\Unit;

use App\Services\LedgerService;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LedgerServiceTest extends TestCase
{
    private LedgerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LedgerService();
    }

    #[Test]
    public function it_validates_correct_entries()
    {
        $entries = [
            ['type' => 'debit', 'amount' => 1000],
            ['type' => 'credit', 'amount' => 1000],
        ];

        $this->service->validateEntries($entries);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_throws_exception_when_debit_does_not_equal_credit()
    {
        $this->expectException(ValidationException::class);

        $entries = [
            ['type' => 'debit', 'amount' => 1000],
            ['type' => 'credit', 'amount' => 500],
        ];

        $this->service->validateEntries($entries);
    }

    #[Test]
    public function it_throws_exception_when_only_debit_entries()
    {
        $this->expectException(ValidationException::class);

        $entries = [
            ['type' => 'debit', 'amount' => 1000],
            ['type' => 'debit', 'amount' => 500],
        ];

        $this->service->validateEntries($entries);
    }

    #[Test]
    public function it_throws_exception_when_only_credit_entries()
    {
        $this->expectException(ValidationException::class);

        $entries = [
            ['type' => 'credit', 'amount' => 1000],
            ['type' => 'credit', 'amount' => 500],
        ];

        $this->service->validateEntries($entries);
    }
}