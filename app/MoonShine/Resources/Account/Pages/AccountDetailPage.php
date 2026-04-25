<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Account\Pages;

use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\Contracts\UI\FieldContract;
use App\MoonShine\Resources\Account\AccountResource;
use App\Services\LedgerService;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\ID;
use Throwable;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Switcher;

/**
 * @extends DetailPage<AccountResource>
 */
class AccountDetailPage extends DetailPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),
            Text::make('Название', 'name'),
            Text::make('Код', 'code'),
            Select::make('Тип', 'type')
                ->options([
                    'asset' => 'Актив',
                    'liability' => 'Пассив',
                    'equity' => 'Капитал',
                    'revenue' => 'Доход',
                    'expense' => 'Расход',
                ]),
            Switcher::make('Активен', 'is_active'),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons();
    }

    /**
     * @param  TableBuilder  $component
     *
     * @return TableBuilder
     */
    protected function modifyDetailComponent(ComponentContract $component): ComponentContract
    {
        return $component;
    }

    /**
     * @return list<ComponentContract>
     * @throws Throwable
     */
    protected function topLayer(): array
    {
        return [
            ...parent::topLayer()
        ];
    }

    /**
     * @return list<ComponentContract>
     * @throws Throwable
     */
    protected function mainLayer(): array
    {
        return [
            ...parent::mainLayer()
        ];
    }

    /**
     * @return list<ComponentContract>
     * @throws Throwable
     */
    protected function bottomLayer(): array
    {
        $account = $this->getResource()->getItem();

        if (!$account) {
            return [...parent::bottomLayer()];
        }

        $service = app(LedgerService::class);
        $balance = $service->getAccountBalance($account->id);

        $debitTypes = ['asset', 'expense'];
        $isDebitAccount = in_array($account->type, $debitTypes);
        $net = in_array($account->type, $debitTypes)
            ? round($balance['debit'] - $balance['credit'], 2)
            : round($balance['credit'] - $balance['debit'], 2);

        $saldoLabel = $isDebitAccount ? 'дебетовое' : 'кредитовое';

        $data = collect([
            [
                'label' => 'Дебет',
                'amount' => number_format($balance['debit'], 2),
            ],
            [
                'label' => 'Кредит',
                'amount' => number_format($balance['credit'], 2),
            ],
            [
                'label' => 'Сальдо',
                'amount' => number_format(abs($net), 2) . "({$saldoLabel})",
            ],
        ]);

        $table = TableBuilder::make()
            ->fields([
                Text::make('Показатель', 'label'),
                Text::make('Сумма', 'amount'),
            ])
            ->items($data)
            ->withNotFound();

        return [
            ...parent::bottomLayer(),
            Box::make('Текущий остаток по счету', [$table]),
        ];
    }
}
