<?php

namespace App\Filament\Support;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Services\PhotoService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\RawJs;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

/**
 * Komponen form, tabel dan infolist yang dipakai bersama oleh beberapa resource.
 */
class Fields
{
    /** Input Rupiah dengan pemisah ribuan otomatis. */
    public static function money(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->prefix('Rp')
            ->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))
            ->stripCharacters('.')
            ->numeric()
            ->minValue(0)
            ->maxValue(999_999_999_999)
            ->inputMode('numeric');
    }

    public static function date(string $name = 'date', string $label = 'Tanggal'): DatePicker
    {
        return DatePicker::make($name)
            ->label($label)
            ->native(false)
            ->displayFormat('d M Y')
            ->default(today())
            ->maxDate(today())
            ->closeOnDateSelection()
            ->required()
            ->validationMessages(['before_or_equal' => 'Tanggal tidak boleh di masa depan.']);
    }

    /**
     * Upload foto: maks 10 per dokumen, diresize ke lebar 800px dan disimpan JPEG. File asli dibuang.
     */
    public static function photos(string $folder, string $helper): FileUpload
    {
        return FileUpload::make('photos')
            ->label('Foto')
            ->helperText($helper.' Maks 10 foto, 20 MB per foto. Foto otomatis diperkecil ke lebar 800px.')
            ->multiple()
            ->maxFiles(10)
            ->maxSize(20480)
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'])
            ->disk('public')
            ->visibility('public')
            ->directory($folder)
            ->panelLayout('grid')
            ->openable()
            ->appendFiles()
            ->validationMessages([
                'max' => 'Ukuran satu foto maksimal 20 MB.',
                'mimetypes' => 'Foto harus berformat JPG, PNG, WEBP atau HEIC.',
            ])
            ->saveUploadedFileUsing(function (TemporaryUploadedFile $file) use ($folder): string {
                try {
                    return PhotoService::storeResized($file, $folder)['path'];
                } catch (Throwable) {
                    throw ValidationException::withMessages([
                        'data.photos' => 'Foto "'.$file->getClientOriginalName().'" tidak bisa diproses. Gunakan JPG atau PNG.',
                    ]);
                }
            });
    }

    // ------------------------------------------------------------------ tabel

    public static function branchFilter(): SelectFilter
    {
        return SelectFilter::make('branch_id')
            ->label('Cabang')
            ->options(fn (): array => auth()->user()->accessibleBranches()->mapWithKeys(fn ($b) => [$b->id => $b->label()])->all())
            ->visible(fn (): bool => ! auth()->user()->isOperator());
    }

    /** Filter departemen berdasarkan kode, dari semua cabang yang boleh diakses user. */
    public static function departmentFilter(): SelectFilter
    {
        return SelectFilter::make('department')
            ->label('Departemen')
            ->options(fn (): array => Department::filterOptions(auth()->user()->isOwner() ? null : auth()->user()->branchIds()));
    }

    public static function periodFilter(string $column = 'date'): Filter
    {
        return Filter::make('period')
            ->label('Periode')
            ->schema([
                DatePicker::make('from')->label('Dari tanggal')->native(false)->displayFormat('d M Y'),
                DatePicker::make('until')->label('Sampai tanggal')->native(false)->displayFormat('d M Y'),
            ])
            ->columns(2)
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate($column, '>=', $d))
                ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate($column, '<=', $d)))
            ->indicateUsing(function (array $data): array {
                $out = [];
                if ($data['from'] ?? null) {
                    $out[] = 'Dari '.tgl(Carbon::parse($data['from']));
                }
                if ($data['until'] ?? null) {
                    $out[] = 'Sampai '.tgl(Carbon::parse($data['until']));
                }

                return $out;
            });
    }

    /**
     * Filter status approval + pilihan "Dibatalkan".
     *
     * @param  array<string, string>  $options
     */
    public static function statusFilter(string $column, array $options, string $label): SelectFilter
    {
        return SelectFilter::make($column)
            ->label($label)
            ->options($options + ['cancelled' => 'Dibatalkan'])
            ->query(function (Builder $query, array $data) use ($column): Builder {
                $value = $data['value'] ?? null;
                if ($value === 'cancelled') {
                    return $query->whereNotNull('cancelled_at');
                }

                return $value ? $query->whereNull('cancelled_at')->where($column, $value) : $query;
            });
    }

    // ------------------------------------------------------------------ infolist

    public static function photoGallery(): Section
    {
        return Section::make('Foto')
            ->schema([
                ImageEntry::make('photo_paths')
                    ->hiddenLabel()
                    ->state(fn (Model $record): array => $record->attachments->pluck('path')->all())
                    ->disk('public')
                    ->visibility('public')
                    ->imageHeight(140)
                    ->placeholder('Belum ada foto.'),
            ])
            ->collapsible();
    }

    public static function history(): Section
    {
        return Section::make('Riwayat')
            ->schema([
                RepeatableEntry::make('history')
                    ->hiddenLabel()
                    ->state(fn (Model $record): array => ActivityLog::with('user')
                        ->where('subject_type', $record::class)->where('subject_id', $record->getKey())
                        ->latest('id')->limit(50)->get()
                        ->map(fn (ActivityLog $log) => [
                            'when' => $log->created_at->format('d M Y H:i'),
                            'who' => $log->user?->name ?? 'Sistem',
                            'action' => $log->actionLabel(),
                            'description' => $log->description,
                        ])->all())
                    ->schema([
                        TextEntry::make('when')->label('Waktu'),
                        TextEntry::make('who')->label('Oleh'),
                        TextEntry::make('action')->label('Aksi')->badge(),
                        TextEntry::make('description')->label('Keterangan')->placeholder('–'),
                    ])
                    ->columns(4)
                    ->contained(false)
                    ->placeholder('Belum ada riwayat.'),
            ])
            ->collapsible()
            ->collapsed();
    }

    /** Select cabang untuk form (dipakai manager saat membuat OP). Mengganti cabang mengosongkan departemen. */
    public static function branchSelect(): Select
    {
        return Select::make('branch_id')
            ->label('Cabang')
            ->options(fn (): array => auth()->user()->accessibleBranches()->mapWithKeys(fn ($b) => [$b->id => $b->label()])->all())
            ->required()
            ->native(false)
            ->live()
            ->afterStateUpdated(fn (Set $set) => $set('department', null));
    }

    /**
     * Select departemen untuk dokumen: hanya departemen aktif milik cabang dokumen.
     * Cabang diambil dari dokumen (edit), field branch_id (manager membuat OP), atau cabang operator.
     */
    public static function departmentSelect(): Select
    {
        $branchId = fn (Get $get, ?Model $record): ?int => $record?->branch_id
            ?? (filled($get('branch_id')) ? (int) $get('branch_id') : null)
            ?? (auth()->user()->isOperator() ? auth()->user()->primaryBranch()?->id : null);

        return Select::make('department')
            ->label('Departemen')
            ->options(fn (Get $get, ?Model $record): array => Department::optionsFor($branchId($get, $record), $record?->department))
            ->native(false)
            ->required()
            ->helperText(fn (Get $get, ?Model $record): ?string => $branchId($get, $record) !== null
                && Department::optionsFor($branchId($get, $record), $record?->department) === []
                    ? 'Cabang ini belum punya departemen aktif. Minta owner menambahkannya di Pengaturan → Departemen.'
                    : null);
    }
}
