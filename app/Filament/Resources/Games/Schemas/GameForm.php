<?php

namespace App\Filament\Resources\Games\Schemas;

use App\Models\Game;
use App\Services\Supplier\MeloCatalogService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Throwable;

class GameForm
{
    /**
     * Pilihan jenis karakter di modal format ID.
     *
     * @var array<string, array{pattern: string, option: string, name: string, unit: string}>
     */
    private const array ID_CHARSETS = [
        'digits' => ['pattern' => '\d', 'option' => 'Angka saja (0–9)', 'name' => 'Angka saja', 'unit' => 'digit'],
        'alnum' => ['pattern' => '[A-Za-z0-9]', 'option' => 'Huruf dan angka', 'name' => 'Huruf dan angka', 'unit' => 'karakter'],
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('melo_brand_id')
                    ->label('Brand Melo (opsional)')
                    ->helperText('Tautkan ke brand Melo agar item/voucher bisa di-sync. Game tanpa tautan tetap bisa dibuat manual.')
                    ->options(fn (): array => app(MeloCatalogService::class)->brandOptions())
                    ->searchable()
                    ->live()
                    ->unique(ignoreRecord: true)
                    ->afterStateUpdated(fn (?string $state, Get $get, Set $set) => self::fillFromMeloBrand($state, $get, $set))
                    ->columnSpanFull(),
                Select::make('melo_game_code')
                    ->label('Game cek nickname Melo (opsional)')
                    ->helperText('Daftar dari GET /check-nickname/games Melo. Kosongkan jika game tidak mendukung cek nickname.')
                    ->options(fn (?Game $record): array => self::nicknameGameOptions($record))
                    ->searchable(),
                Select::make('category_id')
                    ->relationship('category', 'name'),
                TextInput::make('name')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                        if ($operation === 'create') {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('slug')
                    ->required()
                    ->alphaDash()
                    ->unique(ignoreRecord: true),
                TextInput::make('publisher'),
                FileUpload::make('thumbnail')
                    ->image()
                    ->disk('public')
                    ->directory('games/thumbnails')
                    ->visibility('public')
                    ->acceptedFileTypes(['image/webp', 'image/jpeg', 'image/png'])
                    ->maxSize(2048)
                    ->imageAspectRatio('1:1')
                    ->automaticallyCropImagesToAspectRatio()
                    ->automaticallyResizeImagesToWidth('512')
                    ->automaticallyResizeImagesToHeight('512')
                    ->helperText('Persegi 1:1, otomatis dipotong dan diubah ke 512×512 px. WebP disarankan agar ringan.'),
                TextInput::make('banner'),
                Textarea::make('description')
                    ->columnSpanFull(),
                Textarea::make('instruction')
                    ->columnSpanFull(),
                Toggle::make('requires_zone_id')
                    ->label('Perlu Zone/Server ID')
                    ->live(),
                TextInput::make('user_id_label')
                    ->required()
                    ->default('User ID'),
                TextInput::make('zone_id_label')
                    ->required(fn (Get $get): bool => (bool) $get('requires_zone_id')),
                ...self::idFormatFields('user_id', 'User ID', isNullable: true, maxLength: 50),
                ...self::idFormatFields('zone_id', 'Zone ID', isNullable: false, maxLength: 20),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
                Toggle::make('is_popular')
                    ->label('Trending')
                    ->helperText('Tampil di section Trending beranda. Jika tidak ada yang ditandai, 6 game pertama dipakai.'),
                TextInput::make('sort')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->default(0),
            ]);
    }

    /**
     * Isi nama, slug, thumbnail, dan label input dari brand Melo yang dipilih (tidak menimpa isian admin).
     * Thumbnail Melo diunduh ke storage karena field-nya upload file, bukan URL.
     */
    private static function fillFromMeloBrand(?string $brandId, Get $get, Set $set): void
    {
        if (blank($brandId)) {
            return;
        }

        $catalog = app(MeloCatalogService::class);

        try {
            $brand = $catalog->brand((int) $brandId);
            $defaults = $catalog->inquiryDefaults((int) $brandId);
        } catch (Throwable) {
            return;
        }

        if ($brand !== null) {
            blank($get('name')) && $set('name', $brand['name']);
            blank($get('slug')) && $set('slug', Str::slug($brand['slug'] ?: $brand['name']));
        }

        if (blank($get('thumbnail')) && filled($defaults['thumbnail'])) {
            $path = $catalog->storeThumbnail($defaults['thumbnail']);
            // State FileUpload berbentuk [uuid => path].
            $path && $set('thumbnail', [(string) Str::uuid() => $path]);
        }

        $set('requires_zone_id', $defaults['requires_zone_id']);
        filled($defaults['user_id_label']) && $set('user_id_label', $defaults['user_id_label']);
        filled($defaults['zone_id_label']) && $set('zone_id_label', $defaults['zone_id_label']);
    }

    /**
     * Kode yang sudah tersimpan tetap ada di pilihan walau Melo sedang tidak bisa dihubungi, supaya tidak terhapus saat simpan.
     *
     * @return array<string, string>
     */
    private static function nicknameGameOptions(?Game $record): array
    {
        $options = app(MeloCatalogService::class)->nicknameGameOptions();
        $saved = $record?->melo_game_code;

        if (filled($saved) && ! array_key_exists($saved, $options)) {
            $options[$saved] = $saved;
        }

        return $options;
    }

    /**
     * Admin tidak mengetik regex: kolom `{prefix}_regex` disimpan tersembunyi, diisi lewat modal "Atur format",
     * dan kolom `{prefix}_format` menampilkan artinya dalam kalimat biasa. `$maxLength` mengikuti batas `max` di CheckoutRequest.
     *
     * @return array<int, Hidden|TextInput>
     */
    private static function idFormatFields(string $prefix, string $label, bool $isNullable, int $maxLength): array
    {
        $regexField = "{$prefix}_regex";
        $actionSuffix = Str::studly($prefix).'Format';

        $setFormat = Action::make("set{$actionSuffix}")
            ->label("Atur format {$label}")
            ->icon('heroicon-m-pencil-square')
            ->modalHeading("Atur format {$label}")
            ->modalDescription("Isian {$label} pembeli yang tidak sesuai format ini ditolak saat checkout.")
            ->modalSubmitActionLabel('Simpan format')
            ->fillForm(fn (Get $get): array => self::parseIdPattern($get($regexField)) ?? ['charset' => 'digits', 'min' => 1])
            ->schema([
                Radio::make('charset')
                    ->label('Jenis karakter')
                    ->options(array_map(fn (array $charset): string => $charset['option'], self::ID_CHARSETS))
                    ->required(),
                TextInput::make('min')
                    ->label('Panjang minimal')
                    ->integer()
                    ->minValue(1)
                    ->maxValue($maxLength)
                    ->required(),
                TextInput::make('max')
                    ->label('Panjang maksimal')
                    ->integer()
                    ->maxValue($maxLength)
                    ->gte('min')
                    ->required(),
            ])
            ->action(function (array $data, Set $set) use ($prefix, $regexField): void {
                $pattern = self::buildIdPattern($data['charset'], (int) $data['min'], (int) $data['max']);
                $set($regexField, $pattern);
                $set("{$prefix}_format", self::describeIdPattern($pattern));
            });

        $formatField = TextInput::make("{$prefix}_format")
            ->label("Format {$label}")
            ->dehydrated(false)
            ->readOnly()
            ->placeholder('Belum diatur, semua isian diterima')
            ->afterStateHydrated(fn (TextInput $component, Get $get) => $component->state(self::describeIdPattern($get($regexField))))
            ->helperText("Dipakai untuk menolak {$label} yang salah ketik saat checkout. Klik ikon pensil untuk mengatur.")
            ->suffixAction($setFormat);

        if ($isNullable) {
            $formatField->suffixAction(
                Action::make("clear{$actionSuffix}")
                    ->label("Hapus format {$label}")
                    ->icon('heroicon-m-x-mark')
                    ->color('danger')
                    ->visible(fn (Get $get): bool => filled($get($regexField)))
                    ->action(function (Set $set) use ($prefix, $regexField): void {
                        $set($regexField, null);
                        $set("{$prefix}_format", null);
                    }),
            );
        } else {
            $formatField->required(fn (Get $get): bool => (bool) $get('requires_zone_id'));
        }

        return [
            Hidden::make($regexField)->rule(self::validRegex()),
            $formatField,
        ];
    }

    /**
     * Regex tanpa delimiter yang dicocokkan ValidatesGameIdPattern, contoh: ^\d{6,12}$ atau ^\d{4}$.
     */
    public static function buildIdPattern(string $charset, int $min, int $max): string
    {
        $length = $min === $max ? (string) $min : "{$min},{$max}";

        return '^'.self::ID_CHARSETS[$charset]['pattern'].'{'.$length.'}$';
    }

    /**
     * Hanya mengenali bentuk buatan buildIdPattern(); pola lain dianggap format khusus.
     *
     * @return array{charset: string, min: int, max: int}|null
     */
    public static function parseIdPattern(?string $pattern): ?array
    {
        if (blank($pattern) || ! preg_match('/^\^(\\\\d|\[A-Za-z0-9\])\{(\d+)(?:,(\d+))?\}\$$/', $pattern, $matches)) {
            return null;
        }

        $charset = array_search($matches[1], array_map(fn (array $charset): string => $charset['pattern'], self::ID_CHARSETS), true);

        return [
            'charset' => $charset,
            'min' => (int) $matches[2],
            'max' => (int) ($matches[3] ?? $matches[2]),
        ];
    }

    /**
     * Arti pola dalam kalimat biasa, contoh: "Angka saja, maksimal 6 digit".
     */
    public static function describeIdPattern(?string $pattern): ?string
    {
        if (blank($pattern)) {
            return null;
        }

        $format = self::parseIdPattern($pattern);

        if ($format === null) {
            return "Format khusus: {$pattern}";
        }

        ['name' => $name, 'unit' => $unit] = self::ID_CHARSETS[$format['charset']];
        ['min' => $min, 'max' => $max] = $format;

        $length = match (true) {
            $min === $max => "tepat {$min}",
            $min === 1 => "maksimal {$max}",
            default => "{$min}–{$max}",
        };

        return "{$name}, {$length} {$unit}";
    }

    /**
     * Pola regex tanpa delimiter harus bisa dikompilasi PHP.
     */
    private static function validRegex(): Closure
    {
        return fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
            if (blank($value)) {
                return;
            }

            if (@preg_match('/'.str_replace('/', '\/', (string) $value).'/', '') === false) {
                $fail('Pola regex tidak valid.');
            }
        };
    }
}
