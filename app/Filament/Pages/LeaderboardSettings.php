<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Filter leaderboard belanja di halaman Pelanggan: periode dan jumlah baris.
 * Disimpan di tabel `settings` (`Setting::get()`); nilai di luar daftar jatuh ke default.
 */
class LeaderboardSettings extends Page
{
    public const PERIODS = ['today' => 'Hari ini', 'month' => 'Bulan ini', 'year' => 'Tahun ini'];

    public const DEFAULT_PERIOD = 'month';

    public const LIMITS = [5 => 'Top 5', 10 => 'Top 10', 20 => 'Top 20'];

    public const DEFAULT_LIMIT = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Leaderboard';

    protected static ?string $title = 'Pengaturan Leaderboard';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function period(): string
    {
        $period = Setting::get('leaderboard_period', self::DEFAULT_PERIOD);

        return array_key_exists($period, self::PERIODS) ? $period : self::DEFAULT_PERIOD;
    }

    public static function limit(): int
    {
        $limit = (int) Setting::get('leaderboard_limit', (string) self::DEFAULT_LIMIT);

        return array_key_exists($limit, self::LIMITS) ? $limit : self::DEFAULT_LIMIT;
    }

    public function mount(): void
    {
        $this->form->fill(['period' => static::period(), 'limit' => static::limit()]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('period')
                    ->label('Periode')
                    ->options(self::PERIODS)
                    ->required()
                    ->selectablePlaceholder(false),
                Select::make('limit')
                    ->label('Jumlah pelanggan')
                    ->options(self::LIMITS)
                    ->required()
                    ->selectablePlaceholder(false),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::updateOrCreate(['key' => 'leaderboard_period'], ['value' => $data['period']]);
        Setting::updateOrCreate(['key' => 'leaderboard_limit'], ['value' => (string) $data['limit']]);

        Notification::make()->title('Pengaturan leaderboard disimpan')->success()->send();
    }
}
