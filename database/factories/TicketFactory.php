<?php

namespace Database\Factories;

use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'titulo' => $this->faker->sentence(4), // Gera uma frase curta para o título
            'descricao_cliente' => $this->faker->paragraph(), // Gera um texto descritivo
            'status' => $this->faker->randomElement(['aberto', 'em_atendimento', 'resolvido']), // Escolhe um status aleatório
        ];
    }
}


