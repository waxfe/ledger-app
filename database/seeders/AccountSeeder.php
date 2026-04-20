<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Account;

class AccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $accounts = [
            ['name' => 'Касса', 'code' => '50', 'type' => 'asset', 'is_active' => true],
            ['name' => 'Расчетный счет', 'code' => '51', 'type' => 'asset', 'is_active' => true],
            ['name' => 'Уставной капитал', 'code' => '80', 'type' => 'equity', 'is_active' => true],
            ['name' => 'Выручка', 'code' => '90', 'type' => 'revenue', 'is_active' => true],
            ['name' => 'Расходы на материалы', 'code' => '10', 'type' => 'expense', 'is_active' => true],
        ];

        foreach ($accounts as $account) {
            Account::create($account);
        }
    }
}
