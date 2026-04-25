<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\JournalEntry\Pages;

use App\MoonShine\Resources\JournalEntry\JournalEntryResource;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;
use Throwable;

/**
 * @extends DetailPage<JournalEntryResource>
 */
class JournalEntryDetailPage extends DetailPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            ID::make(),

            Text::make('Счёт', 'account.name'),

            Select::make('Тип', 'type')
                ->options([
                    'debit' => 'Дебет',
                    'credit' => 'Кредит',
                ]),

            Number::make('Сумма', 'amount'),
        ];
    }

    protected function modifyEditButton(ActionButtonContract $button): ActionButtonContract
    {
        $entry = $this->getResource()->getItem();
        return $button->canSee(
            fn() => !($entry?->transaction?->is_posted ?? false)
        );
    }

    protected function modifyDeleteButton(ActionButtonContract $button): ActionButtonContract
    {
        $entry = $this->getResource()->getItem();
        return $button->canSee(
            fn() => !($entry?->transaction?->is_posted ?? false)
        );
    }

    protected function buttons(): ListOf
    {
        return parent::buttons();
    }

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