<?php

namespace App\Filament\Resources\GameAccounts\Schemas;

use App\Enums\AccountStatus;
use App\Models\Game;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class GameAccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('game_id')
                    ->label('Game')
                    ->helperText('Logo game diatur di menu Game (thumbnail). Pilih game mana pun, termasuk game lain di luar Free Fire dan Mobile Legends.')
                    ->relationship('game', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Game $game): string => self::gameOptionLabel($game))
                    ->allowHtml()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->required(),
                TextInput::make('name')
                    ->label('Nama akun')
                    ->required(),
                TextInput::make('strike_price')
                    ->label('Harga sebelum diskon')
                    ->helperText('Opsional. Isi bila akun sedang diskon; harus lebih besar dari harga diskon.')
                    ->integer()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->mask(RawJs::make(<<<'JS'
                        $money($input, ',', '.', 0)
                    JS))
                    ->stripCharacters('.')
                    ->rules([
                        fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                            if (filled($value) && (int) $value <= (int) str_replace('.', '', (string) $get('price'))) {
                                $fail('Harga sebelum diskon harus lebih besar dari harga diskon.');
                            }
                        },
                    ]),
                TextInput::make('price')
                    ->label('Harga diskon (harga jual)')
                    ->helperText('Harga yang dibayar pembeli. Tanpa diskon, isi harga jual biasa.')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->prefix('Rp')
                    ->mask(RawJs::make(<<<'JS'
                        $money($input, ',', '.', 0)
                    JS))
                    ->stripCharacters('.'),
                Toggle::make('is_flash_sale')
                    ->label('Flash sale')
                    ->helperText('Nyalakan agar akun tampil di bagian Flash Sale halaman utama. Harga yang dibayar tetap harga diskon.'),
                Select::make('status')
                    ->helperText('Akun dijual manual di luar sistem: ubah ke Terjual setelah akun diserahkan ke pembeli.')
                    ->options(AccountStatus::class)
                    ->default(AccountStatus::Available->value)
                    ->required(),
                RichEditor::make('public_info')
                    ->label('Info publik')
                    ->helperText('Ditampilkan di halaman detail akun, contoh: skin langka, emblem, riwayat akun.')
                    ->toolbarButtons([['bold', 'italic', 'underline', 'strike', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                    ->columnSpanFull(),
                FileUpload::make('images')
                    ->label('Gambar akun')
                    ->helperText('Maksimal 5 gambar (JPEG, PNG, WebP, maks 2 MB per file). Otomatis diubah ke WebP saat disimpan. Seret untuk mengubah urutan: gambar pertama (berpenanda "Thumbnail") menjadi thumbnail di storefront.')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->maxFiles(5)
                    ->maxSize(2048)
                    ->acceptedFileTypes(['image/webp', 'image/jpeg', 'image/png'])
                    ->disk('public')
                    ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): ?string => self::storeAsWebp($file))
                    ->extraFieldWrapperAttributes(['class' => 'account-images-upload'])
                    ->columnSpanFull(),
                DateTimePicker::make('sold_at')
                    ->label('Terjual pada')
                    ->disabled(),
            ]);
    }

    /**
     * Opsi game dengan logonya (thumbnail yang diatur admin di menu Game).
     */
    private static function gameOptionLabel(Game $game): string
    {
        $logo = $game->thumbnail
            ? '<img src="'.e(Storage::disk('public')->url($game->thumbnail)).'" alt="" style="height:1.5rem;width:1.5rem;border-radius:0.25rem;object-fit:cover">'
            : '';

        return '<span style="display:flex;align-items:center;gap:0.5rem">'.$logo.'<span>'.e($game->name).'</span></span>';
    }

    /**
     * Mengubah gambar ke WebP (kualitas 80) dan menyimpannya di disk public. Null bila file tidak bisa dibaca atau diubah GD.
     * shortcut: tanpa resize dan tanpa koreksi rotasi EXIF, dan file yang dilepas dari form tidak dihapus dari disk; upgrade bila foto kamera sering dipakai.
     */
    private static function storeAsWebp(TemporaryUploadedFile $file): ?string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($image === false) {
            return null;
        }

        imagepalettetotruecolor($image);

        ob_start();
        $encoded = imagewebp($image, null, 80);
        $webp = ob_get_clean();

        if (! $encoded || $webp === false || $webp === '') {
            return null;
        }

        $path = 'game-accounts/images/'.Str::random(40).'.webp';
        Storage::disk('public')->put($path, $webp);

        return $path;
    }
}
