<?php

namespace App\Filament\Resources\GameAccounts\Schemas;

use App\Enums\AccountStatus;
use App\Models\Game;
use Closure;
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
                self::imageUpload('thumbnail')
                    ->label('Thumbnail akun')
                    ->helperText('Foto utama yang tampil di kartu akun (beranda, daftar akun, pencarian) dan jadi foto pertama di halaman detail. Kartu memotong foto ke rasio 16:10, jadi taruh bagian terpenting di tengah. Tanpa foto, kartu menampilkan gambar pengganti. JPEG, PNG, atau WebP, maks 2 MB; otomatis diubah ke WebP.')
                    ->imagePreviewHeight('160')
                    ->columnSpanFull(),
                self::imageUpload('gallery')
                    ->label('Foto tambahan')
                    ->helperText('Opsional, maksimal 4 foto. Tampil di galeri halaman detail setelah thumbnail. Seret untuk mengubah urutan. Format dan ukuran sama seperti thumbnail.')
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->maxFiles(4)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Form memisahkan thumbnail dan foto tambahan; kolom `images` tetap satu daftar dengan thumbnail di indeks 0.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function mergeImages(array $data): array
    {
        $data['images'] = array_values(array_filter([$data['thumbnail'] ?? null, ...($data['gallery'] ?? [])]));
        unset($data['thumbnail'], $data['gallery']);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function splitImages(array $data): array
    {
        $images = array_values($data['images'] ?? []);
        $data['thumbnail'] = $images[0] ?? null;
        $data['gallery'] = array_slice($images, 1);
        unset($data['images']);

        return $data;
    }

    private static function imageUpload(string $name): FileUpload
    {
        return FileUpload::make($name)
            ->image()
            ->maxSize(2048)
            ->acceptedFileTypes(['image/webp', 'image/jpeg', 'image/png'])
            ->disk('public')
            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): ?string => self::storeAsWebp($file));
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
     * Mengubah gambar ke WebP (kualitas 80) dengan lebar maks 1200 px dan menyimpannya di disk public. Null bila file tidak bisa dibaca atau diubah GD.
     * shortcut: tanpa koreksi rotasi EXIF, dan file yang dilepas dari form tidak dihapus dari disk; upgrade bila foto kamera sering dipakai.
     */
    private static function storeAsWebp(TemporaryUploadedFile $file): ?string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($image === false) {
            return null;
        }

        imagepalettetotruecolor($image);

        if (imagesx($image) > 1200) {
            $image = imagescale($image, 1200) ?: $image;
        }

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
