<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ContactType: string implements HasLabel
{
    case WhatsApp = 'whatsapp';
    case Instagram = 'instagram';
    case TikTok = 'tiktok';
    case Facebook = 'facebook';
    case Telegram = 'telegram';
    case Email = 'email';

    public function getLabel(): string
    {
        return match ($this) {
            self::WhatsApp => 'WhatsApp',
            self::Instagram => 'Instagram',
            self::TikTok => 'TikTok',
            self::Facebook => 'Facebook',
            self::Telegram => 'Telegram',
            self::Email => 'Email',
        };
    }

    /**
     * Contoh isian untuk teks bantuan form admin.
     */
    public function example(): string
    {
        return match ($this) {
            self::WhatsApp => 'nomor HP, mis. 0812-3456-7890',
            self::Email => 'alamat email, mis. cs@tokomu.com',
            self::Facebook => 'username halaman, mis. tokomu',
            default => 'username, mis. @tokomu',
        };
    }

    /**
     * Link dibangun dari isian dengan host tetap, bukan dari URL ketikan admin. Null berarti isian tidak valid.
     */
    public function url(string $value): ?string
    {
        $value = trim($value);

        if ($this === self::WhatsApp) {
            $digits = self::whatsappDigits($value);

            return $digits !== null && preg_match('/^628\d{7,12}$/', $digits) ? "https://wa.me/{$digits}" : null;
        }

        if ($this === self::Email) {
            return filter_var($value, FILTER_VALIDATE_EMAIL) ? "mailto:{$value}" : null;
        }

        $handle = ltrim($value, '@');

        if (! preg_match('/^[A-Za-z0-9._]{1,60}$/', $handle)) {
            return null;
        }

        return match ($this) {
            self::Instagram => "https://www.instagram.com/{$handle}",
            self::TikTok => "https://www.tiktok.com/@{$handle}",
            self::Facebook => "https://www.facebook.com/{$handle}",
            self::Telegram => "https://t.me/{$handle}",
        };
    }

    /**
     * Nomor WhatsApp jadi digit berawalan 62 (0812… → 62812…), atau null bila tidak ada digit.
     */
    public static function whatsappDigits(string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', $number) ?? '';

        if ($digits === '') {
            return null;
        }

        return str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
    }
}
