<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\JournalEntry\Pages;

use App\Models\Transaction;
use App\MoonShine\Resources\JournalEntry\JournalEntryResource;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Contracts\UI\FormBuilderContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\ToastType;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\Hidden;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use App\Models\Account;
use Throwable;

/**
 * @extends FormPage<JournalEntryResource>
 */
class JournalEntryFormPage extends FormPage
{
    /**
     * @return list<ComponentContract|FieldContract>
     */
    protected function fields(): iterable
    {
        $accounts = Account::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();

        return [
            Box::make([
                ID::make(),

                Hidden::make('transaction_id'),

                Select::make('Счёт', 'account_id')
                    ->options($accounts)
                    ->required()
                    ->searchable(),

                Select::make('Тип', 'type')
                    ->options([
                        'debit' => 'Дебет',
                        'credit' => 'Кредит',
                    ])
                    ->required(),

                Number::make('Сумма', 'amount')
                    ->required()
                    ->min(0.01)
                    ->step(0.01),
            ]),
        ];
    }

    protected function rules(DataWrapperContract $item): array
    {
        return [
            'account_id' => ['required', 'exists:accounts,id'],
            'type' => ['required', 'in:debit,credit'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons();
    }

    protected function modifyFormComponent(FormBuilderContract $component): FormBuilderContract
    {
        return $component;
    }

    /**
     * @return list<ComponentContract>
     * @throws Throwable
     */
    protected function topLayer(): array
    {
        return [...parent::topLayer()];
    }

    /**
     * @return list<ComponentContract>
     * @throws Throwable
     */
    protected function mainLayer(): array
    {
        return [...parent::mainLayer()];
    }

    /**
     * @return list<ComponentContract>
     * @throws Throwable
     */
    protected function bottomLayer(): array
    {
        return [...parent::bottomLayer()];
    }
}