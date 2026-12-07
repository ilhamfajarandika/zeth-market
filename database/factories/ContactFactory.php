<?php

namespace Database\Factories;

use App\Enums\ContactType;
use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ContactType::Instagram,
            'label' => null,
            'value' => '@'.fake()->unique()->userName(),
            'sort' => 0,
            'is_active' => true,
        ];
    }

    public function whatsapp(string $number = '081234567890'): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => ContactType::WhatsApp,
            'value' => $number,
        ]);
    }
}
