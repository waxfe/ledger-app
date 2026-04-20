<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Transaction;

class TransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $transactions = [
            [
                'date' => '2026-01-15',
                'description' => 'Оплата за материалы',
            ],
            [
                'date' => '2026-01-20',
                'description' => 'Поступление выручки',
            ],
            [
                'date' => '2026-02-01',
                'description' => 'Выплата зарплаты',
            ],
        ];

        foreach ($transactions as $transaction) {
            Transaction::create($transaction);
        }
    }
}
