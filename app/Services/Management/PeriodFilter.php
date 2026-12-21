<?php

namespace App\Services\Management;

use Carbon\Carbon;
use Illuminate\Http\Request;

class PeriodFilter
{
    public function __construct(
        public readonly string $mode,
        public readonly Carbon $startDate,
        public readonly Carbon $endDate,
        public readonly Carbon $prevStartDate,
        public readonly Carbon $prevEndDate,
        public readonly ?int $polyclinicId,
        public readonly ?int $departmentId,
        public readonly ?string $serviceType,
        public readonly string $label,
        public readonly string $prevLabel,
    ) {
    }

    public static function fromRequest(Request $request, string $defaultMode = 'month'): self
    {
        $mode = (string) $request->input('period_mode', $defaultMode);
        $today = Carbon::today();

        if ($mode === 'day' || $request->filled('date')) {
            $date = $request->filled('date') ? Carbon::parse((string) $request->input('date')) : $today;
            $start = $date->copy()->startOfDay();
            $end = $date->copy()->endOfDay();
            $prevStart = $date->copy()->subDay()->startOfDay();
            $prevEnd = $date->copy()->subDay()->endOfDay();
            $label = 'Tanggal '.$date->translatedFormat('d M Y');
            $prevLabel = 'Hari Sebelumnya ('.$prevStart->translatedFormat('d M Y').')';
            $mode = 'day';
        } elseif ($mode === 'year') {
            $year = (int) $request->input('year', $today->year);
            $start = Carbon::create($year, 1, 1)->startOfDay();
            $end = Carbon::create($year, 12, 31)->endOfDay();
            $prevStart = $start->copy()->subYear();
            $prevEnd = $end->copy()->subYear();
            $label = 'Tahun '.$year;
            $prevLabel = 'Tahun Sebelumnya ('.($year - 1).')';
        } elseif ($mode === 'custom' && $request->filled('date_from') && $request->filled('date_to')) {
            $start = Carbon::parse((string) $request->input('date_from'))->startOfDay();
            $end = Carbon::parse((string) $request->input('date_to'))->endOfDay();
            if ($end->lt($start)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }
            $days = max(1, (int) $start->diffInDays($end) + 1);
            $prevEnd = $start->copy()->subDay()->endOfDay();
            $prevStart = $prevEnd->copy()->subDays($days - 1)->startOfDay();
            $label = $start->format('d/m/Y').' - '.$end->format('d/m/Y');
            $prevLabel = $prevStart->format('d/m/Y').' - '.$prevEnd->format('d/m/Y');
        } else {
            $year = (int) $request->input('year', $today->year);
            $month = max(1, min(12, (int) $request->input('month', $today->month)));
            $start = Carbon::create($year, $month, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $prevStart = $start->copy()->subMonth()->startOfMonth();
            $prevEnd = $prevStart->copy()->endOfMonth();
            $label = $start->translatedFormat('F Y');
            $prevLabel = $prevStart->translatedFormat('F Y');
            $mode = 'month';
        }

        return new self(
            mode: $mode,
            startDate: $start,
            endDate: $end,
            prevStartDate: $prevStart,
            prevEndDate: $prevEnd,
            polyclinicId: $request->filled('polyclinic_id') ? (int) $request->input('polyclinic_id') : null,
            departmentId: $request->filled('department_id') ? (int) $request->input('department_id') : null,
            serviceType: $request->filled('service_type') ? (string) $request->input('service_type') : null,
            label: $label,
            prevLabel: $prevLabel,
        );
    }

    public function toViewArray(): array
    {
        return [
            'period_mode' => $this->mode,
            'date' => $this->startDate->format('Y-m-d'),
            'month' => (int) $this->startDate->format('m'),
            'year' => (int) $this->startDate->format('Y'),
            'date_from' => $this->startDate->format('Y-m-d'),
            'date_to' => $this->endDate->format('Y-m-d'),
            'polyclinic_id' => $this->polyclinicId,
            'department_id' => $this->departmentId,
            'service_type' => $this->serviceType,
            'label' => $this->label,
            'prev_label' => $this->prevLabel,
        ];
    }
}
