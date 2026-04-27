<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use App\Services\LedgerService;
use MoonShine\Laravel\Pages\Page;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Support\Enums\FormMethod;
use MoonShine\UI\Components\FormBuilder;
use MoonShine\UI\Components\Layout\Div;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Text;

class TrialBalancePage extends Page
{
    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            '#' => $this->getTitle()
        ];
    }

    public function getTitle(): string
    {
        return $this->title ?: 'Оборотно-сальдовая ведомость';
    }

    /**
     * @return list<ComponentContract>
     */
    public function components(): array
    {
        $request = request();

        $dateTo = $request->input('date_to') ?? now()->format('Y-m-d');
        $dateFrom = $request->input('date_from') ?? now()->startOfMonth()->format('Y-m-d');

        $data = collect();

        if ($dateFrom || $dateTo) {
            $service = app(LedgerService::class);
            $data = $service->getTrialBalance($dateFrom, $dateTo);
        }

        return [
            Div::make([
                FormBuilder::make()
                    ->method(FormMethod::GET)
                    ->fields([
                        Date::make('Дата с', 'date_from')->default($dateFrom),
                        Date::make('Дата по', 'date_to')->default($dateTo),
                    ])
                    ->submit('Сформировать'),
            ])->class('mb-4'),

            TableBuilder::make()
                ->items($data)
                ->fields([
                    Text::make('Код', 'code'),
                    Text::make('Счёт', 'name'),

                    Text::make('Нач. Дебет', 'opening_debit'),
                    Text::make('Нач. Кредит', 'opening_credit'),

                    Text::make('Оборот Дебет', 'turnover_debit'),
                    Text::make('Оборот Кредит', 'turnover_credit'),

                    Text::make('Кон. Дебет', 'closing_debit'),
                    Text::make('Кон. Кредит', 'closing_credit'),
                ]),
        ];
    }
}
