<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Collection;

class LedgerService
{
    /**
     * Получить оборотно-сальдовую ведомость за период
     * 
     * @param string|null $dateFrom Дата начала периода (Y-m-d)
     * @param string|null $dateTo Дата окончания периода (Y-m-d)
     * @return Collection Коллекция строк отчёта
     */

    public function createTransaction(array $data, array $entries): Transaction
    {
        $this->validateEntries($entries);

        return DB::transaction(function () use ($data, $entries) {
            $transaction = Transaction::create($data);

            foreach ($entries as $entry) {
                $transaction->journalEntries()->create($entry);
            }

            return $transaction->load('journalEntries');
        });
    }

    public function validateEntries(array $entries): void
    {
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
                'entries' => 'Транзакция должна содержать хотя бы одну дебетовую и одну кредитовую проводку.',
            ]);
        }

        if ((int) round($debit * 100) !== (int) round($credit * 100)) {
            throw ValidationException::withMessages([
                'entries' => "Сумма дебета ({$debit}) не равна сумме кредита ({$credit})."
            ]);
        }
    }

    public function getTrialBalance(?string $dateFrom = null, ?string $dateTo = null): \Illuminate\Support\Collection
    {
        $dateTo = $dateTo ? Carbon::parse($dateTo) : Carbon::now();
        $dateFrom = $dateFrom ? Carbon::parse($dateFrom) : $dateTo->copy()->startOfMonth();
        $balanceDate = $dateFrom->copy()->subDay();

        $accounts = Account::where('is_active', true)
            ->orderBy('code')
            ->get();

        foreach ($accounts as $account) {
            $openingBalance = $this->getBalance($account->id, $balanceDate);
            $turnovers = $this->getTurnovers($account->id, $dateFrom, $dateTo);
            $closingBalance = $this->calculateClosingBalance($account->type, $openingBalance, $turnovers);

            // Заполняем виртуальные поля
            $account->opening_debit = $openingBalance['debit'];
            $account->opening_credit = $openingBalance['credit'];
            $account->turnover_debit = $turnovers['debit'];
            $account->turnover_credit = $turnovers['credit'];
            $account->closing_debit = $closingBalance['debit'];
            $account->closing_credit = $closingBalance['credit'];
        }

        // Добавляем итоговую строку
        $total = $this->createTotalRow($accounts);
        $accounts->push($total);

        return $accounts;
    }

    // Получить остаток по счету на определенную дату
    private function getBalance(int $accountId, ?Carbon $date = null): array
    {
        $query = DB::table('journal_entries')
            ->join('transactions', 'journal_entries.transaction_id', '=', 'transactions.id')
            ->where('journal_entries.account_id', $accountId);

        if ($date) {
            $query->whereDate('transactions.date', '<=', $date);
        }

        $result = $query->select(
            DB::raw("SUM(CASE WHEN journal_entries.type = 'debit' 
                THEN journal_entries.amount ELSE 0 END) as total_debit"),
            DB::raw("SUM(CASE WHEN journal_entries.type = 'credit' 
                THEN journal_entries.amount ELSE 0 END) as total_credit")
        )->first();

        return [
            'debit' => round((float) ($result->total_debit ?? 0), 2),
            'credit' => round((float) ($result->total_credit ?? 0), 2),
        ];
    }

    public function getAccountBalance(int $accountId, ?Carbon $date = null): array
    {
        return $this->getBalance($accountId, $date);
    }

    // Получить обороты по счету за период
    private function getTurnovers(int $accountId, Carbon $dateFrom, Carbon $dateTo): array
    {
        $result = DB::table('journal_entries')
            ->join('transactions', 'journal_entries.transaction_id', '=', 'transactions.id')
            ->where('journal_entries.account_id', $accountId)
            ->whereDate('transactions.date', '>=', $dateFrom)
            ->whereDate('transactions.date', '<=', $dateTo)
            ->select(
                DB::raw("SUM(CASE WHEN journal_entries.type = 'debit' 
                    THEN journal_entries.amount ELSE 0 END) as total_debit"),
                DB::raw("SUM(CASE WHEN journal_entries.type = 'credit' 
                    THEN journal_entries.amount ELSE 0 END) as total_credit")
            )->first();

        return [
            'debit' => round((float) ($result->total_debit ?? 0), 2),
            'credit' => round((float) ($result->total_credit ?? 0), 2),
        ];
    }

    // Расчет конечного счета в зависимости от типа счета
    private function calculateClosingBalance(string $accountType, array $openingBalance, array $turnovers): array
    {
        // Активные и расходные счета (дебетовые остатки)
        $debitBalanceTypes = ['asset', 'expense'];

        // Пассивные, капитальные и доходные счета (кредитовые остатки)
        $creditBalanceTypes = ['liability', 'equity', 'revenue'];

        if (in_array($accountType, $debitBalanceTypes)) {
            $debit = $openingBalance['debit'] + $turnovers['debit'] - $turnovers['credit'];
            $credit = 0;

            // Остаток не может быть отрицательным
            if ($debit < 0) {
                $debit = 0;
            }
        } elseif (in_array($accountType, $creditBalanceTypes)) {
            $credit = $openingBalance['credit'] + $turnovers['credit'] - $turnovers['debit'];
            $debit = 0;

            // Остаток не может быть отрицательным
            if ($credit < 0) {
                $credit = 0;
            }
        } else {
            $debit = 0;
            $credit = 0;
        }

        return [
            'debit' => round($debit, 2),
            'credit' => round($credit, 2),
        ];
    }

    // Получить итоговую строку счета
    private function createTotalRow($accounts): Account
    {
        $total = new Account();
        $total->code = '';
        $total->name = 'ИТОГО';
        $total->type = null;
        $total->account_type_label = '';

        $total->opening_debit = $accounts->sum('opening_debit');
        $total->opening_credit = $accounts->sum('opening_credit');
        $total->turnover_debit = $accounts->sum('turnover_debit');
        $total->turnover_credit = $accounts->sum('turnover_credit');
        $total->closing_debit = $accounts->sum('closing_debit');
        $total->closing_credit = $accounts->sum('closing_credit');

        return $total;
    }
}