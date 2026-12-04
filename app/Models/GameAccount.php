<?php

namespace App\Models;

use App\Enums\AccountStatus;
use Database\Factories\GameAccountFactory;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Akun game yang dijual. Tidak menyimpan kredensial; penjualan dilakukan manual oleh admin.
 */
#[Fillable(['game_id', 'name', 'price', 'strike_price', 'is_flash_sale', 'public_info', 'images', 'status', 'sold_at'])]
class GameAccount extends Model
{
    /** @use HasFactory<GameAccountFactory> */
    use HasFactory;

    /**
     * Status akun diubah manual oleh admin, jadi sold_at mengikuti status: terisi saat Terjual, kosong selain itu.
     */
    protected static function booted(): void
    {
        static::saving(function (GameAccount $account): void {
            if ($account->isDirty('status')) {
                $account->sold_at = $account->status === AccountStatus::Sold ? ($account->sold_at ?? now()) : null;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'strike_price' => 'integer',
            'is_flash_sale' => 'boolean',
            'images' => 'array',
            'status' => AccountStatus::class,
            'sold_at' => 'datetime',
        ];
    }

    /**
     * Persen diskon dari harga sebelum diskon, atau null bila tidak ada diskon yang masuk akal (harga coret harus lebih besar).
     */
    public function discountPercent(): ?int
    {
        if ($this->strike_price === null || $this->strike_price <= $this->price) {
            return null;
        }

        return (int) round((($this->strike_price - $this->price) / $this->strike_price) * 100);
    }

    /**
     * Info publik sebagai HTML aman (disanitasi). Data lama berupa teks biasa, jadi baris barunya dipertahankan.
     */
    public function publicInfoHtml(): ?string
    {
        if ($this->publicInfoText() === null) {
            return null;
        }

        if ($this->public_info === strip_tags($this->public_info)) {
            return '<p>'.nl2br(e($this->public_info)).'</p>';
        }

        return RichContentRenderer::make($this->public_info)->toHtml();
    }

    /**
     * Info publik tanpa tag, untuk kartu dan tabel. Null jika kosong.
     */
    public function publicInfoText(): ?string
    {
        if (blank($this->public_info)) {
            return null;
        }

        $text = $this->public_info === strip_tags($this->public_info)
            ? $this->public_info
            : RichContentRenderer::make($this->public_info)->toText();

        return trim($text) === '' ? null : trim($text);
    }

    /**
     * @return BelongsTo<Game, $this>
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }
}
