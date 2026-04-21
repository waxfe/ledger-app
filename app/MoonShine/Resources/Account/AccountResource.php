<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Account;

use Illuminate\Database\Eloquent\Model;
use App\Models\Account;
use App\MoonShine\Resources\Account\Pages\AccountIndexPage;
use App\MoonShine\Resources\Account\Pages\AccountFormPage;
use App\MoonShine\Resources\Account\Pages\AccountDetailPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Switcher;
use MoonShine\Contracts\Core\PageContract;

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
}
