<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use LogicException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        throw new LogicException(
            'AdminUserSeeder está desativado. Registe e verifique a conta autorizada e use o comando admin:bootstrap-super.'
        );
    }
}
