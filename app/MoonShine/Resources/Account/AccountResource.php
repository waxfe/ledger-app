<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Account;

use App\Models\Account;
use App\MoonShine\Resources\Account\Pages\AccountIndexPage;
use App\MoonShine\Resources\Account\Pages\AccountFormPage;
use App\MoonShine\Resources\Account\Pages\AccountDetailPage;
use Illuminate\Validation\ValidationException;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Resources\ModelResource;

/**
 * @extends ModelResource<Account, AccountIndexPage, AccountFormPage, AccountDetailPage>
 */
class AccountResource extends ModelResource
{
    protected string $model = Account::class;

    protected string $title = 'Счета';



    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:accounts,code'],
            'type' => ['required', 'in:asset,liability,equity,revenue,expense'],
            'is_active' => ['boolean'],
        ];
    }
    protected function pages(): array
    {
        return [
            AccountIndexPage::class,
            AccountFormPage::class,
            AccountDetailPage::class,
        ];
    }

    protected function beforeDeleting(DataWrapperContract $item): DataWrapperContract
    {
        /** @var Account $account */
        $account = $item->getOriginal();

        // Проверяем, есть ли проводки у этого счета
        $entriesCount = $account->journalEntries()->count();

        if ($entriesCount > 0) {
            throw ValidationException::withMessages([
                'id' => "Невозможно удалить счет «{$account->name}», так как он используется в {$entriesCount} проводках. Сначала удалите или измените проводки, использующие этот счет.",
            ]);
        }

        return $item;
    }
}
