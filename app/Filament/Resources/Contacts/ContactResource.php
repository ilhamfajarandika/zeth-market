<?php

namespace App\Filament\Resources\Contacts;

use App\Enums\ContactType;
use App\Filament\Resources\Contacts\Pages\ManageContacts;
use App\Models\Contact;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class ContactResource extends Resource
{
    protected static ?string $model = Contact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $modelLabel = 'Kontak';

    protected static ?string $pluralModelLabel = 'Kontak';

    protected static ?string $recordTitleAttribute = 'value';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->label('Jenis')
                    ->options(ContactType::class)
                    ->required()
                    ->live(),
                TextInput::make('value')
                    ->label('Isi kontak')
                    ->helperText(fn (Get $get): string => ($type = self::selectedType($get))
                        ? "Isi {$type->example()}. Link dibuat otomatis."
                        : 'Pilih jenis kontak dulu.')
                    ->required()
                    ->maxLength(255)
                    ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        $type = self::selectedType($get);

                        if ($type !== null && $type->url((string) $value) === null) {
                            $fail("Format {$type->getLabel()} tidak valid. Isi {$type->example()}.");
                        }
                    }),
                TextInput::make('label')
                    ->label('Teks tampilan (opsional)')
                    ->helperText('Teks yang tampil di footer, mis. "CS 24 jam". Kosongkan untuk menampilkan isi kontak.')
                    ->maxLength(100),
                TextInput::make('sort')
                    ->label('Urutan')
                    ->helperText('Angka kecil tampil lebih dulu. WhatsApp aktif dengan urutan terkecil dipakai untuk tombol "Hubungi Admin" dan "Beli via WhatsApp".')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->default(0),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->helperText('Jika dimatikan, kontak tidak tampil di storefront.')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('value')
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('value')
                    ->label('Isi kontak')
                    ->searchable(),
                TextColumn::make('label')
                    ->label('Teks tampilan')
                    ->placeholder('—'),
                TextColumn::make('sort')
                    ->label('Urutan')
                    ->numeric()
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageContacts::route('/'),
        ];
    }

    private static function selectedType(Get $get): ?ContactType
    {
        $type = $get('type');

        return $type instanceof ContactType ? $type : ContactType::tryFrom((string) $type);
    }
}
