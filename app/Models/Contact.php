<?php

namespace App\Models;

use App\Enums\ContactType;
use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'label', 'value', 'sort', 'is_active'])]
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ContactType::class,
            'sort' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Contact>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    public function url(): ?string
    {
        return $this->type->url($this->value);
    }

    /**
     * Nomor WA admin untuk tombol "Hubungi Admin" dan "Beli via WhatsApp": kontak WhatsApp aktif pertama,
     * cadangannya ADMIN_WHATSAPP di .env. Dihitung sekali per request karena dipanggil per kartu akun.
     */
    public static function adminWhatsappDigits(): ?string
    {
        return once(function (): ?string {
            $number = static::query()->active()->where('type', ContactType::WhatsApp)->value('value')
                ?? config('services.whatsapp.admin_number');

            return ContactType::whatsappDigits((string) $number);
        });
    }
}
