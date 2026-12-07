<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class NeedySeeder extends Seeder
{
    public function run()
    {
        $names = [
            'Ana Teresa',
            'Carlos Manuel',
            'Fatima Gomes',
            'Joao Paulo',
            'Lucia Fernandes',
            'Miguel Domingos',
            'Paula Andrade',
            'Rui Mateus',
            'Sara Pinto',
            'Tiago Silveira',
        ];

        foreach ($names as $i => $name) {
            User::updateOrCreate(
                ['email' => "needy{$i}@facilita.test"],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'type' => 'needy',
                    'blood_group' => ['A+', 'O+', 'B+'][$i % 3],
                    'description' => 'Preciso de ajuda para despesas basicas e cuidados essenciais.',
                ]
            );
        }
    }
}
