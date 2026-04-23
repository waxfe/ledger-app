<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LedgerService
{
    /**
     * Создать транзакцию с проводками.
     * $entries = [['account_id' => 1, 'type' => 'debit', 'amount' => 100.00], ...]
     */
    public function createTransaction(array $data, array $entries): Transaction
    {
        $this->validateEntries($entries);

        return DB::transaction(function () use ($data, $entries) {
            $transaction = Transaction::create($data);

            foreach ($entries as $entry) {
                $transaction->journalEntries()->create($entry);
            }

            return $transaction;
        });
    }

    /**
     * Обновить транзакцию с проводками (удаляем старые, создаём новые).
     */
    public function updateTransaction(Transaction $transaction, array $data, array $entries): Transaction
    {
        $this->validateEntries($entries);

        return DB::transaction(function () use ($transaction, $data, $entries) {
            $transaction->update($data);
            $transaction->journalEntries()->delete();

            foreach ($entries as $entry) {
                $transaction->journalEntries()->create($entry);
            }

            return $transaction;
        });
    }

    /**
     * Проверить: минимум 2 проводки, есть дебет и кредит, суммы равны.
     */
    public function validateEntries(array $entries): void
    {
        if (count($entries) < 2) {
            throw ValidationException::withMessages([
                'journal_entries' => 'Транзакция должна содержать минимум 2 проводки.',
            ]);
        }

        $debit = 0;
        $credit = 0;

        foreach ($entries as $entry) {
            $amount = (float) ($entry['amount'] ?? 0);
            if (($entry['type'] ?? '') === 'debit') {
                $debit += $amount;
            } else {
                $credit += $amount;
            }
        }

        if ($debit === 0.0 || $credit === 0.0) {
            throw ValidationException::withMessages([
                'journal_entries' => 'Транзакция должна содержать хотя бы одну дебетовую и одну кредитовую проводку.',
            ]);
        }

        // Сравниваем через целые числа (копейки) чтобы избежать float погрешности
        if ((int) round($debit * 100) !== (int) round($credit * 100)) {
            throw ValidationException::withMessages([
                'journal_entries' => "Сумма дебета ({$debit}) не равна сумме кредита ({$credit}).",
            ]);
        }
    }
}