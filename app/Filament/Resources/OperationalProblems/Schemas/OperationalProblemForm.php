<?php

namespace App\Filament\Resources\OperationalProblems\Schemas;

use App\Enums\Department;
use App\Filament\Support\DocumentActions;
use App\Filament\Support\Fields;
use App\Models\OperationalProblem;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OperationalProblemForm
{
    public static function configure(Schema $schema): Schema
    {
        $asManager = fn (?OperationalProblem $record): bool => $record === null && auth()->user()->isManager();

        return $schema
            ->components([
                Section::make('Data laporan')
                    ->description(fn (?OperationalProblem $record): ?string => $asManager($record)
                        ? 'Laporan dari manager langsung terkirim ke owner.'
                        : 'Laporan dikirim ke manager untuk di-approve. Bisa diedit selama belum diputuskan manager.')
                    ->schema([
                        TextInput::make('number')
                            ->label('No laporan')
                            ->placeholder('Dibuat otomatis saat disimpan')
                            ->disabled()
                            ->dehydrated(false),
                        Fields::date(),
                        Fields::branchSelect()->visible($asManager),
                        TextInput::make('branch_label')
                            ->label('Cabang')
                            ->formatStateUsing(fn (?OperationalProblem $record): ?string => ($record?->branch ?? auth()->user()->primaryBranch())?->label())
                            ->disabled()
                            ->dehydrated(false)
                            ->hidden($asManager),
                        Select::make('department')
                            ->label('Departemen')
                            ->options(Department::class)
                            ->native(false)
                            ->required(),
                        DocumentActions::urgencyField()->visible($asManager),
                        TextInput::make('title')
                            ->label('Judul masalah')
                            ->maxLength(200)
                            ->required()
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(5)
                            ->maxLength(5000)
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columns(['md' => 2])
                    ->columnSpanFull(),
                Section::make('Foto')
                    ->schema([
                        Fields::photos('operational_problem', 'Upload foto masalah di sini.')->hiddenLabel(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
