<?php

namespace App\Filament\Widgets;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $newUsers = User::query()
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        $pendingReports = Report::query()->pending()->count();

        $pendingPosts = Post::query()
            ->whereNull('parent_id')
            ->where('status', PostStatus::Pending->value)
            ->count();

        return [
            Stat::make('Pengguna', number_format(User::query()->count(), 0, ',', '.'))
                ->description('Total akun terdaftar')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
            Stat::make('Pengguna baru', number_format($newUsers, 0, ',', '.'))
                ->description('7 hari terakhir')
                ->descriptionIcon('heroicon-m-user-plus')
                ->color('info'),
            Stat::make(
                'Postingan terbit',
                number_format(Post::query()->where('status', PostStatus::Published->value)->count(), 0, ',', '.'),
            )
                ->description('Total: '.number_format(Post::withTrashed()->count(), 0, ',', '.').' postingan')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('success'),
            Stat::make('Menunggu moderasi', number_format($pendingPosts, 0, ',', '.'))
                ->description($pendingPosts > 0 ? 'Artikel perlu ditinjau' : 'Antrean moderasi kosong')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendingPosts > 0 ? 'warning' : 'success'),
            Stat::make('Laporan menunggu', number_format($pendingReports, 0, ',', '.'))
                ->description($pendingReports > 0 ? 'Perlu ditinjau' : 'Semua laporan sudah ditangani')
                ->descriptionIcon('heroicon-m-flag')
                ->color($pendingReports > 0 ? 'warning' : 'success'),
        ];
    }
}
