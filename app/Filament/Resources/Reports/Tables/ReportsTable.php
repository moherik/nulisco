<?php

namespace App\Filament\Resources\Reports\Tables;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Services\Moderation\ReportService;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Dilaporkan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('reporter.name')
                    ->label('Pelapor')
                    ->searchable(),
                TextColumn::make('target')
                    ->label('Target')
                    ->state(fn (Report $record): string => self::describeTarget($record))
                    ->limit(60),
                TextColumn::make('reason')
                    ->label('Alasan')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('details')
                    ->label('Catatan')
                    ->limit(60)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('resolver.name')
                    ->label('Moderator')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('resolved_at')
                    ->label('Diselesaikan')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(ReportStatus::class),
                SelectFilter::make('reason')
                    ->label('Alasan')
                    ->options(ReportReason::class),
                SelectFilter::make('reportable_type')
                    ->label('Jenis target')
                    ->options([
                        Post::class => 'Postingan',
                        User::class => 'Akun',
                    ]),
            ])
            ->recordActions([
                Action::make('resolve')
                    ->label('Selesaikan')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Report $record): bool => $record->isPending())
                    ->action(function (Report $record): void {
                        app(ReportService::class)->resolve($record, auth()->user());
                    }),
                Action::make('dismiss')
                    ->label('Abaikan')
                    ->icon('heroicon-o-x-mark')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (Report $record): bool => $record->isPending())
                    ->action(function (Report $record): void {
                        app(ReportService::class)->dismiss($record, auth()->user());
                    }),
                Action::make('hideTarget')
                    ->label('Sembunyikan postingan')
                    ->icon('heroicon-o-eye-slash')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Report $record): bool => $record->reportable instanceof Post)
                    ->action(function (Report $record): void {
                        $service = app(ReportService::class);
                        $service->hideTarget($record);
                        $service->resolve($record, auth()->user());
                    }),
                Action::make('suspendTarget')
                    ->label('Tangguhkan akun')
                    ->icon('heroicon-o-lock-closed')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Report $record): bool => $record->reportable instanceof User)
                    ->action(function (Report $record): void {
                        $service = app(ReportService::class);
                        $service->suspendTarget($record);
                        $service->resolve($record, auth()->user());
                    }),
                Action::make('viewTarget')
                    ->label('Lihat target')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->openUrlInNewTab()
                    ->url(fn (Report $record): ?string => self::targetUrl($record))
                    ->visible(fn (Report $record): bool => self::targetUrl($record) !== null),
            ]);
    }

    protected static function describeTarget(Report $report): string
    {
        $target = $report->reportable;

        if ($target instanceof Post) {
            $label = $target->title ?: Str::limit(strip_tags((string) $target->body), 40);

            return 'Postingan: '.($label ?: '#'.$target->id);
        }

        if ($target instanceof User) {
            return 'Akun: @'.$target->username;
        }

        return 'Target tidak tersedia';
    }

    protected static function targetUrl(Report $report): ?string
    {
        $target = $report->reportable;

        if ($target instanceof Post) {
            return route('posts.show', $target->slug ?? $target->id);
        }

        if ($target instanceof User) {
            return route('profile.show', ['username' => $target->username]);
        }

        return null;
    }
}
