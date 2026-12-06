@extends('layouts.default')

@section('content')
@php
    $isOpen = ($schedule->isopen ?? '') === 'Y';
    $days = collect($schedule->day_of_week ?? []);
@endphp

<div class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="card-body p-4 p-lg-5"
                 style="background: linear-gradient(135deg, {{ $isOpen ? 'rgba(40,199,111,0.12)' : 'rgba(255,171,0,0.12)' }} 0%, rgba(255,255,255,0) 55%);">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span @class([
                                'badge rounded-pill px-3 py-2',
                                'bg-label-success' => $isOpen,
                                'bg-label-warning' => !$isOpen,
                            ])>
                                <i @class([
                                    'icon-base ti me-1',
                                    'tabler-circle-check' => $isOpen,
                                    'tabler-circle-x' => !$isOpen,
                                ])></i>
                                {{ $isOpen ? 'Open Schedule' : 'Close Schedule' }}
                            </span>
                            <span class="text-muted small">ID: {{ Str::limit($schedule->id, 13) }}</span>
                        </div>

                        @if ($subRoute?->route)
                        <h4 class="mb-2 fw-bold">
                            <x-station.route-title-normal
                                :departStation="$subRoute->route->departStation"
                                :destStation="$subRoute->route->destStation" />
                        </h4>
                        @endif

                        <div class="d-flex align-items-center gap-2 fs-5">
                            <span class="badge bg-label-primary px-3 py-2">
                                <i class="icon-base ti tabler-clock me-1"></i>
                                <x-label-time :time="$subRoute->depart_time" />
                            </span>
                            <i class="icon-base ti tabler-arrow-right text-muted"></i>
                            <span class="badge bg-label-primary px-3 py-2">
                                <i class="icon-base ti tabler-clock-check me-1"></i>
                                <x-label-time :time="$subRoute->arrival_time" />
                            </span>
                            @if ($subRoute->boat_type)
                            <span class="badge bg-label-secondary px-3 py-2">
                                <i class="icon-base ti tabler-ship me-1"></i>
                                {{ $subRoute->boat_type }}
                            </span>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('routeSchedule.calendar', ['subRoute' => $subRoute->id]) }}"
                           class="btn btn-secondary waves-effect">
                            <i class="icon-base ti tabler-calendar-clock me-1"></i>
                            Calendar
                        </a>
                        <a href="{{ route('routeSchedule.index') }}" class="btn btn-outline-secondary waves-effect">
                            <i class="icon-base ti tabler-arrow-left me-1"></i>
                            Back
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <h6 class="text-uppercase text-muted mb-3" style="letter-spacing: .04em; font-size: .75rem;">
                    Schedule Period
                </h6>
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="avatar avatar-md">
                        <span class="avatar-initial rounded bg-label-info">
                            <i class="icon-base ti tabler-calendar-range"></i>
                        </span>
                    </div>
                    <div>
                        <div class="fw-semibold">
                            <x-label-date :date="$schedule->startdate" />
                            <span class="text-muted mx-1">→</span>
                            <x-label-date :date="$schedule->enddate" />
                        </div>
                        <small class="text-muted">Effective date range</small>
                    </div>
                </div>

                <h6 class="text-uppercase text-muted mb-2" style="letter-spacing: .04em; font-size: .75rem;">
                    Days of Week
                </h6>
                <div class="d-flex flex-wrap gap-2 mb-1">
                    @foreach ($dayLabels as $code => $label)
                        <span @class([
                            'badge rounded-pill px-2 py-1',
                            'bg-primary' => $days->contains($code),
                            'bg-label-secondary' => !$days->contains($code),
                        ])>{{ $label }}</span>
                    @endforeach
                </div>
                @if ($days->isEmpty())
                <small class="text-muted">No specific days recorded (daily override may apply).</small>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <h6 class="text-uppercase text-muted mb-3" style="letter-spacing: .04em; font-size: .75rem;">
                    Daily Results
                </h6>
                <div class="row g-3">
                    <div class="col-6">
                        <div class="rounded-3 p-3 bg-label-success h-100">
                            <div class="small text-success mb-1">
                                <i class="icon-base ti tabler-circle-check me-1"></i> Open days
                            </div>
                            <div class="fs-3 fw-bold text-heading">{{ number_format($dailyOpenCount) }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="rounded-3 p-3 bg-label-warning h-100">
                            <div class="small text-warning mb-1">
                                <i class="icon-base ti tabler-circle-x me-1"></i> Close days
                            </div>
                            <div class="fs-3 fw-bold text-heading">{{ number_format($dailyCloseCount) }}</div>
                        </div>
                    </div>
                </div>
                <p class="small text-muted mt-3 mb-0">
                    Generated daily rows linked to this schedule action.
                </p>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <h6 class="text-uppercase text-muted mb-3" style="letter-spacing: .04em; font-size: .75rem;">
                    Audit Info
                </h6>
                <div class="d-flex flex-column gap-3">
                    <div class="d-flex align-items-start gap-3">
                        <span class="avatar avatar-sm">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="icon-base ti tabler-user"></i>
                            </span>
                        </span>
                        <div>
                            <div class="small text-muted">Created By</div>
                            <div class="fw-semibold">{{ $schedule->createdBy->name ?? '-' }}</div>
                            <div class="small text-muted">
                                <x-label-date-time :datetime="$schedule->created_at" />
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-start gap-3">
                        <span class="avatar avatar-sm">
                            <span class="avatar-initial rounded bg-label-secondary">
                                <i class="icon-base ti tabler-user-edit"></i>
                            </span>
                        </span>
                        <div>
                            <div class="small text-muted">Updated By</div>
                            <div class="fw-semibold">{{ $schedule->updatedBy->name ?? '-' }}</div>
                            <div class="small text-muted">
                                <x-label-date-time :datetime="$schedule->updated_at" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0">Schedule History</h5>
                    <small class="text-muted">Recent actions for this departure time</small>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Period</th>
                            <th>Days</th>
                            <th>Created</th>
                            <th>By</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($history as $item)
                        @php $itemOpen = ($item->isopen ?? '') === 'Y'; @endphp
                        <tr @class(['table-active' => $item->id === $schedule->id])>
                            <td>
                                <span @class([
                                    'badge',
                                    'bg-label-success' => $itemOpen,
                                    'bg-label-warning' => !$itemOpen,
                                ])>
                                    {{ $itemOpen ? 'Open' : 'Close' }}
                                </span>
                                @if ($item->id === $schedule->id)
                                <span class="badge bg-label-primary ms-1">Current</span>
                                @endif
                            </td>
                            <td>
                                <x-label-date :date="$item->startdate" />
                                <span class="text-muted">→</span>
                                <x-label-date :date="$item->enddate" />
                            </td>
                            <td>
                                @php $itemDays = collect($item->day_of_week ?? []); @endphp
                                @if ($itemDays->isEmpty())
                                <span class="text-muted">-</span>
                                @else
                                {{ $itemDays->implode(', ') }}
                                @endif
                            </td>
                            <td>
                                <x-label-date-time :datetime="$item->created_at" />
                            </td>
                            <td>{{ $item->createdBy->name ?? '-' }}</td>
                            <td class="text-end">
                                @if ($item->id !== $schedule->id)
                                <a href="{{ route('routeSchedule.show', $item) }}" class="btn btn-sm btn-icon btn-outline-primary rounded-pill">
                                    <i class="icon-base ti tabler-eye"></i>
                                </a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No history found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@stop
