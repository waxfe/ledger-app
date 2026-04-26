<?php

namespace Tests\Feature\Api;

use App\Http\Middleware\BasicAuthMiddleware;
use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Account $debitAccount;
    protected Account $creditAccount;

    protected function setUp(): void
    {
        parent::setUp();

        // Создание пользователя для аунтефикации
        $this->withoutMiddleware(BasicAuthMiddleware::class);

        // Создание тестового счета
        $this->debitAccount = Account::create([
            'code' => '10',
            'name' => 'Материалы',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $this->creditAccount = Account::create([
            'code' => '51',
            'name' => 'Расчетный счет',
            'type' => 'asset',
            'is_active' => true,
        ]);
    }

    #[Test]
    public function it_can_create_a_transaction(): void
    {
        $response = $this->withBasicAuth('test@example.com', 'password123')
            ->postJson('/api/transactions/create', [
                'date' => '2026-04-01',
                'description' => 'Тестовая транзакция',
                'entries' => [
                    [
                        'account_id' => $this->debitAccount->id,
                        'type' => 'debit',
                        'amount' => 1000.00,
                    ],
                    [
                        'account_id' => $this->creditAccount->id,
                        'type' => 'credit',
                        'amount' => 1000.00,
                    ],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Транзакция создана успешно.',
            ]);

        $this->assertDatabaseHas('transactions', [
            'description' => 'Тестовая транзакция',
        ]);

        $this->assertDatabaseHas('journal_entries', [
            'account_id' => $this->debitAccount->id,
            'type' => 'debit',
            'amount' => 1000.00,
        ]);
    }

    #[Test]
    public function it_fails_when_debit_and_credit_are_not_equal(): void
    {
        $response = $this->withBasicAuth('test@example.com', 'password123')
            ->postJson('/api/transactions/create', [
                'date' => '2024-03-25',
                'description' => 'Неверная транзакция',
                'entries' => [
                    [
                        'account_id' => $this->debitAccount->id,
                        'type' => 'debit',
                        'amount' => 1000.00,
                    ],
                    [
                        'account_id' => $this->creditAccount->id,
                        'type' => 'credit',
                        'amount' => 500.00,
                    ],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['entries']);
    }

    #[Test]
    public function it_fails_when_only_one_entry_provided(): void
    {
        $response = $this->withBasicAuth('test@example.com', 'password123')
            ->postJson('/api/transactions/create', [
                'date' => '2024-03-25',
                'description' => 'Одна проводка',
                'entries' => [
                    [
                        'account_id' => $this->debitAccount->id,
                        'type' => 'debit',
                        'amount' => 1000.00,
                    ],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['entries']);
    }

    #[Test]
    public function it_fails_with_invalid_account_id(): void
    {
        $response = $this->withBasicAuth('test@example.com', 'password123')
            ->postJson('/api/transactions/create', [
                'date' => '2024-03-25',
                'description' => 'Неверный счет',
                'entries' => [
                    [
                        'account_id' => 9999,
                        'type' => 'debit',
                        'amount' => 1000.00,
                    ],
                    [
                        'account_id' => $this->creditAccount->id,
                        'type' => 'credit',
                        'amount' => 1000.00,
                    ],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['entries.0.account_id']);
    }

    #[Test]
    public function it_requires_authentication(): void
    {
        $response = $this->postJson('/api/transactions/create', [
            'date' => '2024-03-25',
            'description' => 'Без аутентификации',
            'entries' => [
                [
                    'account_id' => $this->debitAccount->id,
                    'type' => 'debit',
                    'amount' => 1000.00,
                ],
                [
                    'account_id' => $this->creditAccount->id,
                    'type' => 'credit',
                    'amount' => 1000.00,
                ],
            ],
        ]);

        $response->assertStatus(401);
    }
}
