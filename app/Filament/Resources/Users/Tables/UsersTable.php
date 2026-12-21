<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Resources\Users\Actions\DeleteUserAction;
use App\Enums\Role;
use App\Enums\Specialization;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')->label("ID"),
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('role')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn($state) => $state->label()),
                TextColumn::make('created_at')->label('Joined')->date(timezone: config('clinic.timezone')),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->options(Role::optionsForFilter()),
                SelectFilter::make('specialization')
                    ->label('Doctor Specialization')
                    ->options(Specialization::class)
                    ->query(fn(Builder $query, array $data) => $query->when(
                        $data['value'],
                        fn($q) => $q->whereHas('doctor', fn($dq) => $dq->where('specialization', $data['value']))
                    ))
            ])
            ->recordActions([
                EditAction::make(),
                DeleteUserAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DeleteBulkAction::make(),
                ]),
            ]);
    }
}
