<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Transaction;

use App\Models\Transaction;
use App\MoonShine\Resources\Transaction\Pages\TransactionDetailPage;
use App\MoonShine\Resources\Transaction\Pages\TransactionFormPage;
use App\MoonShine\Resources\Transaction\Pages\TransactionIndexPage;
use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Contracts\Core\PageContract;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\Support\Enums\ToastType;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use Illuminate\Validation\ValidationException;

/**
 * @extends ModelResource<Transaction, TransactionIndexPage, TransactionFormPage, TransactionDetailPage>
 */
class TransactionResource extends ModelResource
{
    protected string $model = Transaction::class;

    protected string $title = 'Транзакции';

    /**
     * @return list<class-string<PageContract>>
     */
    protected function pages(): array
    {
        return [
            TransactionIndexPage::class,
            TransactionFormPage::class,
            TransactionDetailPage::class,
        ];
    }

    protected function beforeUpdating(DataWrapperContract $item): DataWrapperContract
    {
        /** @var \App\Models\Transaction $transaction */
        $transaction = $item->getOriginal();

        if ($transaction->isPosted()) {
            throw ValidationException::withMessages([
                'date' => 'Проведённую транзакцию нельзя изменить.',
            ]);
        }

        $entries = $transaction->journalEntries()->get();
        $debit = (float) $entries->where('type', 'debit')->sum('amount');
        $credit = (float) $entries->where('type', 'credit')->sum('amount');
        $count = $entries->count();

        if ($count < 2) {
            throw ValidationException::withMessages([
                'date' => "Транзакция должна содержать минимум 2 проводки (сейчас: {$count}).",
            ]);
        }

        if ((int) round($debit * 100) !== (int) round($credit * 100)) {
            // Toast для быстрого уведомления
            toast(
                "Ошибка: дебет ({$debit}) ≠ кредит ({$credit})",
                ToastType::ERROR
            );

            throw ValidationException::withMessages([
                'date' => "❌ Баланс не сходится: дебет = {$debit}, кредит = {$credit}",
            ]);
        }

        return $item;
    }

    protected function beforeDeleting(DataWrapperContract $item): DataWrapperContract
    {
        /** @var Transaction $transaction */
        $transaction = $item->getOriginal();

        if ($transaction->isPosted()) {
            throw ValidationException::withMessages([
                'id' => 'Проведённую транзакцию нельзя удалить.',
            ]);
        }

        return $item;
    }
}