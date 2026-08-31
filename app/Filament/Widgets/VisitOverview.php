<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use App\Models\Employee;
use App\Models\Visit;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class VisitOverview extends BaseWidget
{
    protected static ?int $sort = 1;
    protected ?string $pollingInterval = '15s';

    protected function getStats(): array
    {
        Employee::has('visits')->count();
        $currentlyInside = Visit::whereNull('check_out_at')->count();
        $todayVisits = Visit::whereDate('check_in_at', Carbon::today())->count();

        $topEmployee = Employee::withCount(['visits' => function ($query) {
            $query->whereBetween('check_in_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
        }])
        ->orderByDesc('visits_count')
        ->first();

        $topEmployeeText = $topEmployee && $topEmployee->visits_count > 0 
            ? $topEmployee->name . ' (' . $topEmployee->visits_count . ' زيارة)'
            : 'لا يوجد زيارات هذا الأسبوع';

        return [
            Stat::make('الزوار بالداخل حالياً', $currentlyInside)
                ->description('لم يسجلوا خروجاً بعد')
                ->descriptionIcon('heroicon-m-arrow-right-on-rectangle')
                ->color($currentlyInside > 0 ? 'warning' : 'gray'),

            Stat::make('إجمالي زيارات اليوم', $todayVisits)
                ->description('تاريخ اليوم: ' . Carbon::today()->format('Y-m-d'))
                ->descriptionIcon('heroicon-m-calendar')
                ->color('success'),

            Stat::make('الأكثر استقبالاً هذا الأسبوع', $topEmployeeText)
                ->description('أعلى موظف استقبالاً للزوار')
                ->descriptionIcon('heroicon-m-user')
                ->color('info'),
        ];
    }
}