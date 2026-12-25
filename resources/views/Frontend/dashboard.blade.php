@extends('layouts.layout')
@section('css')
<style>
    .stat-tile .stat-value { font-size: 28px; font-weight: 600; line-height: 1.1; }
    .stat-tile .stat-label { color: #6c757d; font-size: 13px; text-transform: uppercase; letter-spacing: .04em; }
    .stat-tile .stat-sub { color: #6c757d; font-size: 12px; }
    .dash-table td, .dash-table th { vertical-align: middle; }
</style>
@stop
@section('frontend')
@php
    $inr = function ($n) { return '₹'.number_format((float) $n, 0); };
    $delta = function ($now, $before) {
        if ($before == 0) return $now > 0 ? 'new this month' : 'no change';
        $pct = round(($now - $before) / $before * 100);
        return ($pct >= 0 ? '▲ ' : '▼ ').abs($pct).'% vs last month';
    };
@endphp

<div class="row">
    <div class="col-sm-12">
        <div class="page-title-box">
            <div class="float-right">
                <a href="{{ route('patient.addView') }}" class="btn btn-primary"><i class="ti-plus mr-1"></i> Add New Patient</a>
            </div>
            <h4 class="page-title">Dashboard</h4>
        </div>
    </div>
</div>

{{-- Headline numbers --}}
<div class="row">
    <div class="col-md-6 col-xl-3">
        <div class="card stat-tile"><div class="card-body">
            <div class="stat-label">Jobs this month</div>
            <div class="stat-value mt-1">{{ $monthJobs }}</div>
            <div class="stat-sub mt-1">{{ $delta($monthJobs, $lastMonthJobs) }}</div>
        </div></div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card stat-tile"><div class="card-body">
            <div class="stat-label">Revenue this month</div>
            <div class="stat-value mt-1">{{ $inr($monthRevenue) }}</div>
            <div class="stat-sub mt-1">{{ $delta($monthRevenue, $lastMonthRevenue) }}</div>
        </div></div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card stat-tile"><div class="card-body">
            <div class="stat-label">Total patients</div>
            <div class="stat-value mt-1">{{ $totalPatients }}</div>
            <div class="stat-sub mt-1">{{ $totalDoctors }} {{ \Illuminate\Support\Str::plural('doctor', $totalDoctors) }} · {{ $totalWorkItems }} {{ \Illuminate\Support\Str::plural('work item', $totalWorkItems) }}</div>
        </div></div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card stat-tile"><div class="card-body">
            <div class="stat-label">Warranties expiring</div>
            <div class="stat-value mt-1">{{ $expiringCount }}</div>
            <div class="stat-sub mt-1">
                in the next 30 days ·
                <a href="{{ route('patient.list', ['warranty' => 'expiring']) }}">view</a>
            </div>
        </div></div>
    </div>
</div>

<div class="row">
    {{-- Recent work --}}
    <div class="col-xl-7">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="header-title mt-0 mb-0">Recent work</h4>
                    <a href="{{ route('patient.list') }}" class="small">All patients →</a>
                </div>
                @if ($recent->isEmpty())
                    <p class="text-muted mb-0">No patient work yet. <a href="{{ route('patient.addView') }}">Add the first one</a>.</p>
                @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0 dash-table">
                        <thead><tr><th>Code</th><th>Patient</th><th>Doctor</th><th>Work</th><th class="text-right">Date</th></tr></thead>
                        <tbody>
                        @foreach ($recent as $p)
                            <tr>
                                <td><a href="{{ route('patient.qrcode', $p->id) }}" title="Download QR">{{ $p->work_code }}</a></td>
                                <td>{{ $p->patient_name }}</td>
                                <td>{{ optional($p->doctor)->full_name ?? '—' }}</td>
                                <td>{{ optional($p->work)->work_item ?? '—' }}</td>
                                <td class="text-right">{{ optional($p->created_at)->format('d M Y') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Top doctors --}}
    <div class="col-xl-5">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="header-title mt-0 mb-0">Top referring doctors</h4>
                    <a href="{{ route('doctor.list') }}" class="small">All doctors →</a>
                </div>
                @if ($topDoctors->isEmpty())
                    <p class="text-muted mb-0">No doctors yet. <a href="{{ route('doctor.list') }}">Add a doctor</a>.</p>
                @else
                <table class="table table-sm mb-0 dash-table">
                    <thead><tr><th>Doctor</th><th class="text-right">This month</th><th class="text-right">All time</th></tr></thead>
                    <tbody>
                    @foreach ($topDoctors as $d)
                        <tr>
                            <td>
                                <a href="{{ route('patient.list', ['doctor_id' => $d->id]) }}">{{ $d->full_name }}</a>
                                <div class="small text-muted">{{ $d->ClinicName }}</div>
                            </td>
                            <td class="text-right">{{ $d->month_count }}</td>
                            <td class="text-right">{{ $d->patients_count }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Upcoming warranty expiries --}}
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="header-title mt-0 mb-3">Warranties expiring in the next 60 days</h4>
                @if ($expiring->isEmpty())
                    <p class="text-muted mb-0">No warranties expire in the next 60 days.</p>
                @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0 dash-table">
                        <thead><tr><th>Code</th><th>Patient</th><th>Doctor</th><th>Work</th><th>Expires</th><th>Status</th></tr></thead>
                        <tbody>
                        @foreach ($expiring as $p)
                            @php $days = today()->diffInDays($p->warranty_expiry_date, false); @endphp
                            <tr>
                                <td>{{ $p->work_code }}</td>
                                <td>{{ $p->patient_name }}</td>
                                <td>{{ optional($p->doctor)->full_name ?? '—' }}</td>
                                <td>{{ optional($p->work)->work_item ?? '—' }}</td>
                                <td>{{ $p->warranty_expiry_date->format('d M Y') }}</td>
                                <td>
                                    @if ($days <= 30)
                                        <span class="badge badge-soft-warning"><i class="mdi mdi-alert-outline"></i> {{ $days }} days left</span>
                                    @else
                                        <span class="badge badge-soft-secondary"><i class="mdi mdi-clock-outline"></i> {{ $days }} days left</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
