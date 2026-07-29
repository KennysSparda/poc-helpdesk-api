<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Ticket::factory(10)->create([
            'titulo' => 'Saida de estoque com erro',
            'descricao' => 'Preciso de ajuda para validar uma venda',
        ]);

    }
}
