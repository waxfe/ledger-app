<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\JournalEntry;
use App\Models\Transaction;
use App\Models\Account;

class JournalEntrySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Получить ID счетов
        $cashAccount = Account::where('code', '50')->first(); // Касса
        $bankAccount = Account::where('code', '51')->first(); // Расчетный счет
        $revenueAccount = Account::where('code', '90')->first(); //Выручка
        $expenseAccount = Account::where('code', '10')->first(); // Расходы

        // Транзация 1: Оплата за материалы (расход)
        $transaction1 = Transaction::where('description', 'Оплата за материалы')->first();
        // Дебет: Расходы на метериалы
        if ($transaction1 && $expenseAccount && $cashAccount) {
            JournalEntry::create([
                'transaction_id' => $transaction1->id,
                'account_id' => $expenseAccount->id,
                'amount' => 5000.00,
                'type' => 'debit'
            ]);

            //Кредит: Касса
            JournalEntry::create([
                'transaction_id' => $transaction1->id,
                'account_id' => $cashAccount->id,
                'amount' => 5000.00,
                'type' => 'credit'
            ]);
        }

        $transaction2 = Transaction::where('description', 'Поступление выручки')->first();
        if ($transaction2 && $bankAccount && $revenueAccount) {
            //Дебет: Расчетный счет
            JournalEntry::create([
                'transaction_id' => $transaction2->id,
                'account_id' => $bankAccount->id,
                'amount' => 15000.00,
                'type' => 'debit'
            ]);

            // Кредит: Выручка
            JournalEntry::create([
                'transaction_id' => $transaction2->id,
                'account_id' => $revenueAccount->id,
                'amount' => 15000.00,
                'type' => 'credit'
            ]);
        }
    }
}
