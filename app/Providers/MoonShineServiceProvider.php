<?php

declare(strict_types=1);

namespace App\Providers;

use App\MoonShine\Actions\ExportExcelAction;
use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;
use App\MoonShine\Resources\MoonShineUser\MoonShineUserResource;
use App\MoonShine\Resources\MoonShineUserRole\MoonShineUserRoleResource;
use App\MoonShine\Resources\Account\AccountResource;
use App\MoonShine\Resources\Transaction\TransactionResource;
use App\MoonShine\Resources\JournalEntry\JournalEntryResource;
use Illuminate\Support\Facades\Route;
use App\MoonShine\Pages\TrialBalancePage;

class MoonShineServiceProvider extends ServiceProvider
{
    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $core
            ->resources([
                MoonShineUserResource::class,
                MoonShineUserRoleResource::class,
                AccountResource::class,
                TransactionResource::class,
                JournalEntryResource::class,
            ])
            ->pages([
                ...$core->getConfig()->getPages(),
                TrialBalancePage::class,
            ])

        ;

        $this->registerExportRoutes();
    }

    protected function registerExportRoutes(): void
    {
        Route::middleware(['web', 'moonshine'])
            ->prefix('moonshine')
            ->name('moonshine.')
            ->group(function () {
                Route::get('/transactions/export/excel', ExportExcelAction::class)
                    ->name('transactions.export.excel');
            });
    }
}
