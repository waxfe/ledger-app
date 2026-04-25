<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Transaction\Pages;

use App\MoonShine\Resources\JournalEntry\JournalEntryResource;
use App\MoonShine\Resources\Transaction\TransactionResource;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Fields\Relationships\HasMany;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Text;
use Throwable;

/**
 * @extends DetailPage<TransactionResource>
 */
class TransactionDetailPage extends DetailPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        $transaction = $this->getResource()->getItem();
        $isPosted = $transaction?->is_posted ?? false;

        return [
            ID::make(),

            Date::make('Дата', 'date')
                ->format('d.m.Y'),

            Text::make('Описание', 'description'),

            // Просмотр проводок внутри транзакции
            HasMany::make('Проводки', 'journalEntries', resource: JournalEntryResource::class)
                ->modifyItemButtons(
                    function ($detail, $edit, $delete, $massDelete) use ($isPosted) {
                        if ($isPosted) {
                            return [$detail];
                        }
                        return [$detail, $edit, $delete, $massDelete];
                    }
                ),
        ];
    }

    protected function modifyEditButton(ActionButtonContract $button): ActionButtonContract
    {
        $item = $this->getResource()->getItem();

        return $button->canSee(
            fn() => !($item?->is_posted ?? false)
        );
    }

    protected function modifyDeleteButton(ActionButtonContract $button): ActionButtonContract
    {
        $item = $this->getResource()->getItem();

        return $button->canSee(
            fn() => !($item?->is_posted ?? false)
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