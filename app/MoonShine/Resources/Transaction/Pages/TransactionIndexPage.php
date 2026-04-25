<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Transaction\Pages;

use App\Models\Account;
use App\MoonShine\Resources\Transaction\TransactionResource;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Laravel\QueryTags\QueryTag;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Metrics\Wrapped\Metric;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use Throwable;

/**
 * @extends IndexPage<TransactionResource>
 */
class TransactionIndexPage extends IndexPage
{
    protected bool $isLazy = true;

    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),

            Date::make('Дата', 'date')
                ->format('d.m.Y')
                ->sortable(),

            Text::make('Описание', 'description'),

            Switcher::make('Проведена', 'is_posted')
                ->disabled(),
        ];
    }

    /**
     * @return list<FieldContract>
     */
    protected function filters(): iterable
    {
        $accounts = Account::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();

        return [
            Date::make('Дата от', 'date_from')
                ->withTime(false)
                ->onApply(function ($query, $value) {
                    if ($value) {
                        $query->whereDate('date', '>=', $value);
                    }
                }),

            Date::make('Дата до', 'date_to')
                ->withTime(false)
                ->onApply(function ($query, $value) {
                    if ($value) {
                        $query->whereDate('date', '<=', $value);
                    }
                }),

            Select::make('Счёт', 'account_id')
                ->options($accounts)
                ->nullable()
                ->onApply(function ($query, $value) {
                    if ($value) {
                        $query->whereHas('journalEntries', function ($q) use ($value) {
                            $q->where('account_id', $value);
                        });
                    }
                }),
        ];
    }

    protected function modifyDetailButton(ActionButtonContract $button): ActionButtonContract
    {
        return $button;
    }

    protected function modifyEditButton(ActionButtonContract $button): ActionButtonContract
    {
        return $button->canSee(
            fn(mixed $item, mixed $data) => !($data?->getOriginal()->is_posted ?? false)
        );
    }

    protected function modifyDeleteButton(ActionButtonContract $button): ActionButtonContract
    {
        return $button->canSee(
            fn(mixed $item, mixed $data) => !($data?->getOriginal()->is_posted ?? false)
        );
    }

    protected function buttons(): ListOf
    {
        return parent::buttons();
    }

    /**
     * @return list<QueryTag>
     */
    protected function queryTags(): array
    {
        return [];
    }

    /**
     * @return list<Metric>
     */
    protected function metrics(): array
    {
        return [];
    }

    protected function modifyListComponent(ComponentContract $component): ComponentContract
    {
        return $component;
    }

    /**
     * @return list<ComponentContract>
     * @throws Throwable
     */
    protected function topLayer(): array
    {
        $queryParams = request()->query();
        $exportUrl = route('moonshine.transactions.export.excel', $queryParams);

        return [
            ...parent::topLayer(),
            ActionButton::make('📊 Экспорт в Excel', $exportUrl)
                ->icon('document-arrow-down')
                ->primary(),
        ];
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