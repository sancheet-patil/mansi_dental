<?php

namespace App\Http\Controllers;

use App\Models\doctors;
use App\Models\patient_work;
use App\Models\work_item;

class DashboardController extends Controller
{
    public function dashboard()
    {
        $monthStart = now()->startOfMonth();
        $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth();

        $thisMonth = patient_work::with('work')->where('created_at', '>=', $monthStart)->get();
        $lastMonth = patient_work::with('work')->whereBetween('created_at', [$lastMonthStart, $monthStart])->get();

        // Revenue = work item price × number of teeth (same basis as the invoice).
        $revenue = function ($jobs) {
            return $jobs->sum(function ($p) {
                return optional($p->work)->price * count(array_filter(explode(',', (string) $p->tooth_Number)));
            });
        };

        $topDoctors = doctors::withCount([
                'patients',
                'patients as month_count' => function ($q) use ($monthStart) {
                    $q->where('created_at', '>=', $monthStart);
                },
            ])
            ->orderByDesc('patients_count')
            ->take(5)
            ->get();

        return view('Frontend.dashboard', [
            'totalPatients'   => patient_work::count(),
            'totalDoctors'    => doctors::count(),
            'totalWorkItems'  => work_item::count(),
            'monthJobs'       => $thisMonth->count(),
            'lastMonthJobs'   => $lastMonth->count(),
            'monthRevenue'    => $revenue($thisMonth),
            'lastMonthRevenue'=> $revenue($lastMonth),
            'expiringCount'   => patient_work::whereBetween('warranty_expiry_date', [today(), today()->addDays(30)])->count(),
            'expiring'        => patient_work::with(['doctor', 'work'])
                                    ->whereBetween('warranty_expiry_date', [today(), today()->addDays(60)])
                                    ->orderBy('warranty_expiry_date')->take(8)->get(),
            'recent'          => patient_work::with(['doctor', 'work'])->latest()->take(8)->get(),
            'topDoctors'      => $topDoctors,
        ]);
    }
}
