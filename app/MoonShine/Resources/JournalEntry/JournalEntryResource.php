<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\JournalEntry;

use App\Models\JournalEntry;
use App\Models\Transaction;
use App\MoonShine\Resources\JournalEntry\Pages\JournalEntryDetailPage;
use App\MoonShine\Resources\JournalEntry\Pages\JournalEntryFormPage;
use App\MoonShine\Resources\JournalEntry\Pages\JournalEntryIndexPage;
use Illuminate\Validation\ValidationException;
use MoonShine\Contracts\Core\PageContract;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\Support\Enums\ToastType;

/**
 * @extends ModelResource<JournalEntry, JournalEntryIndexPage, JournalEntryFormPage, JournalEntryDetailPage>
 */
class JournalEntryResource extends ModelResource
{
    protected string $model = JournalEntry::class;

    protected string $title = 'Проводки';

    protected bool $withPolicy = false;

    protected function pages(): array
    {
        return [
            JournalEntryIndexPage::class,
            JournalEntryFormPage::class,
            JournalEntryDetailPage::class,
        ];
    }

    protected function beforeCreating(DataWrapperContract $item): DataWrapperContract
    {
        return $this->validateBalance($item);
    }

    protected function beforeUpdating(DataWrapperContract $item): DataWrapperContract
    {
        return $this->validateBalance($item);
    }

    protected function beforeDeleting(DataWrapperContract $item): DataWrapperContract
    {
        /** @var \App\Models\JournalEntry $entry */
        $entry = $item->getOriginal();

        $transaction = Transaction::find($entry->transaction_id);

        if ($transaction?->is_posted) {
            throw ValidationException::withMessages([
                'amount' => 'Нельзя удалять проводки проведённой транзакции.',
            ]);
        }

        return $item;
    }

    private function validateBalance(DataWrapperContract $item): DataWrapperContract
    {
        $transactionId = request()->input('transaction_id');

        $transaction = Transaction::find($transactionId);

        if (!$transaction) {
            return $item;
        }

        // Запрещаем изменение проводок проведённой транзакции
        if ($transaction->is_posted) {
            throw ValidationException::withMessages([
                'amount' => 'Нельзя изменять проводки проведённой транзакции.',
            ]);
        }

        // Просто разрешаем — баланс проверяется при сохранении транзакции
        return $item;
    }

    protected function afterCreated(DataWrapperContract $item): DataWrapperContract
    {
        return $this->notifyBalance($item);
    }

    protected function afterUpdated(DataWrapperContract $item): DataWrapperContract
    {
        return $this->notifyBalance($item);
    }

    private function notifyBalance(DataWrapperContract $item): DataWrapperContract
    {
        /** @var JournalEntry $entry */
        $entry = $item->getOriginal();

        $transactionId = $entry->transaction_id
            ?? request()->input('transaction_id');

        if (!$transactionId) {
            return $item;
        }

        $transaction = Transaction::find($transactionId);

        if (!$transaction) {
            return $item;
        }

        $entries = $transaction->journalEntries()->get();
        $debit = (float) $entries->where('type', 'debit')->sum('amount');
        $credit = (float) $entries->where('type', 'credit')->sum('amount');
        $count = $entries->count();

        $balanced = $count >= 2
            && (int) round($debit * 100) === (int) round($credit * 100);

        toast(
            $balanced
            ? "Баланс транзакции #{$transactionId} сходится ✓"
            : "Транзакция #{$transactionId}: дебет {$debit}, кредит {$credit}",
            $balanced ? ToastType::SUCCESS : ToastType::INFO
        );

        return $item;
    }
}