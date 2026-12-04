<?php

namespace App\Filament\Pages;

use App\Filament\Support\Fields;
use App\Models\ActivityLog;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Batas estimasi biaya yang memerlukan approval owner (WO dan PR terpisah).
 *
 * @property-read Schema $form
 */
class ApprovalSettings extends Page
{
    protected static ?string $slug = 'pengaturan/approval';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Batas approval';

    protected static ?string $title = 'Batas approval owner';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'wo' => Setting::threshold(Setting::WO_THRESHOLD),
            'pr' => Setting::threshold(Setting::PR_THRESHOLD),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Batas estimasi biaya')
                    ->description('Di bawah batas, status owner otomatis "Tidak perlu" setelah manager approve. Perubahan berlaku untuk keputusan manager berikutnya.')
                    ->schema([
                        Fields::money('wo', 'Work order')->required()
                            ->helperText('WO dengan estimasi biaya ≥ nilai ini perlu approval owner.'),
                        Fields::money('pr', 'Purchase requisition')->required()
                            ->helperText('PR dengan total estimasi ≥ nilai ini perlu approval owner.'),
                    ])
                    ->maxWidth('2xl'),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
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
        $old = ['wo_owner_threshold' => Setting::threshold(Setting::WO_THRESHOLD), 'pr_owner_threshold' => Setting::threshold(Setting::PR_THRESHOLD)];
        Setting::put(Setting::WO_THRESHOLD, (int) $data['wo']);
        Setting::put(Setting::PR_THRESHOLD, (int) $data['pr']);
        ActivityLog::record('update', 'setting', null, 'Batas approval owner', $old,
            ['wo_owner_threshold' => (int) $data['wo'], 'pr_owner_threshold' => (int) $data['pr']], 'Batas approval');

        Notification::make()->title('Batas approval disimpan')->success()->send();
    }
}
