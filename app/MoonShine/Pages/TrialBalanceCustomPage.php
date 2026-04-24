<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use App\Services\LedgerService;
use MoonShine\Laravel\Pages\Page;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Components\Layout\Grid;
use MoonShine\UI\Components\Layout\Column;
use MoonShine\UI\Components\FormBuilder;
use MoonShine\UI\Components\ActionButton;
use Illuminate\Http\Request;

class TrialBalanceCustomPage extends Page
{
    protected string $title = 'Оборотно-сальдовая ведомость';

    protected ?string $subTitle = 'Отчет за период';

    public function getBreadcrumbs(): array
    {
        return [
            '#' => $this->getTitle()
        ];
    }

    public function components(): array
    {
        $dateFrom = request()->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo = request()->get('date_to', now()->format('Y-m-d'));

        $ledgerService = app(LedgerService::class);
        $report = $ledgerService->getTrialBalance($dateFrom, $dateTo);

        return [
            Grid::make([
                Column::make([
                    FormBuilder::make(action([$this, 'applyFilters']))
                        ->fill(request()->all())
                        ->fields([
                            Date::make('Дата начала', 'date_from')
                                ->default($dateFrom),
                            Date::make('Дата окончания', 'date_to')
                                ->default($dateTo),
                        ])
                        ->submit('Применить', ['class' => 'btn-primary'])
                ])->columnSpan(12),

                Column::make([
                    TableBuilder::make()
                        ->fields([
                            Text::make('Код счета', 'code'),
                            Text::make('Наименование счета', 'name'),
                            Text::make('Тип счета', 'account_type_label'),
                            Number::make('Остаток на начало (Дебет)', 'opening_debit')
                                ->thousandsSeparator(' ')->decimals(2),
                            Number::make('Остаток на начало (Кредит)', 'opening_credit')
                                ->thousandsSeparator(' ')->decimals(2),
                            Number::make('Обороты (Дебет)', 'turnover_debit')
                                ->thousandsSeparator(' ')->decimals(2),
                            Number::make('Обороты (Кредит)', 'turnover_credit')
                                ->thousandsSeparator(' ')->decimals(2),
                            Number::make('Остаток на конец (Дебет)', 'closing_debit')
                                ->thousandsSeparator(' ')->decimals(2),
                            Number::make('Остаток на конец (Кредит)', 'closing_credit')
                                ->thousandsSeparator(' ')->decimals(2),
                        ])
                        ->items($report)
                        ->simple()
                ])->columnSpan(12),
            ])
        ];
    }

    public function applyFilters(Request $request)
    {
        return redirect()->route('moonshine.trial-balance-custom-page', [
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ]);
    }
}