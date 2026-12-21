<?php

namespace App\Filament\Resources\AuditLogs;

use UnitEnum;
use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Security';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime(timezone: config('clinic.timezone')),
                TextColumn::make('user.name')->label('Who')->placeholder('System')->searchable(),
                TextColumn::make('event')->badge(),
                TextColumn::make('subject')
                    ->label('Record')
                    ->state(fn (AuditLog $record) => class_basename($record->subject_type).' #'.$record->subject_id),
                TextColumn::make('summary')
                    ->label('Changes')
                    ->state(fn (AuditLog $record) => collect($record->changes)
                        ->map(fn (array $change, string $field) => $field.': '.($change['old'] ?? 'empty').' → '.($change['new'] ?? 'empty'))
                        ->values()
                        ->all())
                    ->listWithLineBreaks()
                    ->wrap(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAuditLogs::route('/')];
    }
}
