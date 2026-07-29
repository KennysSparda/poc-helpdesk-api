<?php

namespace App\Http\Requests;

use App\Enums\TicketStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'titulo'            => 'sometimes|string|max:255',
            'descricao_cliente' => 'sometimes|string',
            'rascunho_ia'       => 'nullable|string',
            'resposta_final'    => 'nullable|string',
            'status'            => ['sometimes', Rule::enum(TicketStatus::class)],
        ];
    }
}
