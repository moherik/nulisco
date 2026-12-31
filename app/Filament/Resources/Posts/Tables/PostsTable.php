<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Enums\PostStatus;
use App\Enums\PostVisibility;
use App\Models\Post;
use App\Models\User;
use App\Services\Moderation\PostModerationService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->limit(40)
                    ->placeholder('(tanpa judul)'),
                TextColumn::make('author.name')
                    ->label('Penulis')
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('visibility')
                    ->badge(),
                TextColumn::make('likes_count')
                    ->label('Suka')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('replies_count')
                    ->label('Balasan')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('reposts_count')
                    ->label('Repost')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('deleted_at')
                    ->label('Dihapus')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(PostStatus::class),
                SelectFilter::make('visibility')
                    ->label('Visibilitas')
                    ->options(PostVisibility::class),
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->relationship('category', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('hide')
                    ->label('Sembunyikan')
                    ->icon('heroicon-o-eye-slash')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Post $record): bool => $record->status !== PostStatus::Hidden)
                    ->action(function (Post $record): void {
                        $actor = auth()->user();

                        app(PostModerationService::class)->hide(
                            $record,
                            $actor instanceof User ? $actor : null,
                        );
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->schema([
                        Textarea::make('note')
                            ->label('Alasan penolakan')
                            ->required()
                            ->maxLength(500)
                            ->rows(3),
                    ])
                    ->visible(fn (Post $record): bool => $record->status === PostStatus::Pending)
                    ->action(function (Post $record, array $data): void {
                        /** @var User $admin */
                        $admin = auth()->user();

                        app(PostModerationService::class)->reject(
                            $record,
                            $admin,
                            (string) ($data['note'] ?? ''),
                        );
                    }),
                Action::make('publish')
                    ->label('Setujui & terbitkan')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Post $record): bool => $record->status !== PostStatus::Published)
                    ->action(function (Post $record): void {
                        /** @var User $admin */
                        $admin = auth()->user();

                        app(PostModerationService::class)->approve($record, $admin);
                    }),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
