<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Langkah terakhir daftar lewat Google: hanya nomor WhatsApp yang diisi user, identitas lain dari session.
 */
class GoogleRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('whatsapp'))) {
            $this->merge(['whatsapp' => User::normalizeWhatsapp($this->input('whatsapp'))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'whatsapp' => ['required', 'string', 'regex:/^(\+62|62|0)8\d{7,12}$/', Rule::unique(User::class, 'whatsapp')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'whatsapp.unique' => 'Nomor WhatsApp ini sudah terdaftar.',
        ];
    }
}
