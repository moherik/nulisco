<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('username')
                    ->searchable()
                    ->prefix('@'),
                TextColumn::make('email')
                    ->searchable()
                    ->copyable(),
                IconColumn::make('is_admin')
                    ->label('Admin')
                    ->boolean(),
                TextColumn::make('suspended_at')
                    ->label('Status')
                    ->badge()
                    ->state(fn (User $record): string => $record->isSuspended() ? 'Ditangguhkan' : 'Aktif')
                    ->color(fn (string $state): string => $state === 'Ditangguhkan' ? 'danger' : 'success'),
                TextColumn::make('posts_count')
                    ->label('Postingan')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('followers_count')
                    ->label('Pengikut')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Bergabung')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_admin')
                    ->label('Administrator')
                    ->placeholder('Semua')
                    ->trueLabel('Hanya admin')
                    ->falseLabel('Bukan admin')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->where('is_admin', true),
                        false: fn (Builder $query): Builder => $query->where('is_admin', false),
                    ),
                TernaryFilter::make('suspended')
                    ->label('Status akun')
                    ->placeholder('Semua')
                    ->trueLabel('Ditangguhkan')
                    ->falseLabel('Aktif')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('suspended_at'),
                        false: fn (Builder $query): Builder => $query->whereNull('suspended_at'),
                    ),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('toggleSuspend')
                    ->label(fn (User $record): string => $record->isSuspended() ? 'Aktifkan' : 'Tangguhkan')
                    ->icon(fn (User $record): string => $record->isSuspended()
                        ? 'heroicon-o-lock-open'
                        : 'heroicon-o-lock-closed')
                    ->color(fn (User $record): string => $record->isSuspended() ? 'success' : 'danger')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => $record->id !== auth()->id())
                    ->action(function (User $record): void {
                        $record->forceFill([
                            'suspended_at' => $record->isSuspended() ? null : now(),
                        ])->save();
                    }),
                Action::make('toggleAdmin')
                    ->label(fn (User $record): string => $record->isAdmin() ? 'Cabut admin' : 'Jadikan admin')
                    ->icon('heroicon-o-shield-check')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => $record->id !== auth()->id())
                    ->action(function (User $record): void {
                        $record->forceFill([
                            'is_admin' => ! $record->isAdmin(),
                        ])->save();
                    }),
            ])
            ->toolbarActions([]);
    }
}
