<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Transaction\Pages;

use App\MoonShine\Resources\JournalEntry\JournalEntryResource;
use App\MoonShine\Resources\Transaction\TransactionResource;
use App\Models\Transaction;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Contracts\UI\FormBuilderContract;
use MoonShine\Laravel\Fields\Relationships\HasMany;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\ToastType;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\FlexibleRender;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use Throwable;

/**
 * @extends FormPage<TransactionResource>
 */
class TransactionFormPage extends FormPage
{
    protected function fields(): iterable
    {
        return [
            Box::make('Транзакция', [
                ID::make(),

                Date::make('Дата', 'date')
                    ->required()
                    ->withTime(false),

                Textarea::make('Описание', 'description'),
            ]),

            HasMany::make('Проводки', 'journalEntries', resource: JournalEntryResource::class)
                ->creatable(),
        ];
    }

    protected function rules(DataWrapperContract $item): array
    {
        return [
            'date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function formButtons(): ListOf
    {
        $buttons = parent::formButtons();

        $item = $this->getResource()->getItem();

        if ($item && $item->exists && !$item->is_posted) {
            $buttons->add(
                ActionButton::make('✓ Провести')
                    ->method('postTransaction', params: ['id' => $item->getKey()])
                    ->async()
                    ->success()
            );
        }

        // Если проведена — кнопку вообще не показываем,
        // пользователь и так не может попасть на форму редактирования

        return $buttons;
    }

    #[AsyncMethod]
    public function postTransaction(): void
    {
        $id = request()->input('id');
        $transaction = Transaction::find($id);

        if (!$transaction) {
            toast('Транзакция не найдена', ToastType::ERROR);
            return;
        }

        if ($transaction->is_posted) {
            toast('Транзакция уже проведена', ToastType::WARNING);
            return;
        }

        $entries = $transaction->journalEntries()->get();
        $debit = (float) $entries->where('type', 'debit')->sum('amount');
        $credit = (float) $entries->where('type', 'credit')->sum('amount');
        $count = $entries->count();

        if ($count < 2) {
            toast("Нужно минимум 2 проводки (сейчас: {$count})", ToastType::ERROR);
            return;
        }

        if ((int) round($debit * 100) !== (int) round($credit * 100)) {
            toast("Баланс не сходится: дебет {$debit} ≠ кредит {$credit}", ToastType::ERROR);
            return;
        }

        $transaction->update(['is_posted' => true]);

        toast('✓ Транзакция проведена и заблокирована от изменений', ToastType::SUCCESS);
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