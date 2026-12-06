@props([
'schedule' => []
])

@php
$isOpen = ($schedule->isopen ?? '') === 'Y';
@endphp

<a href="{{ route('routeSchedule.show', $schedule) }}" class="text-decoration-none text-reset route-schedule-title-link" title="View schedule detail" target="_blank">
    <span @class([ 'badge d-inline-flex flex-column align-items-start gap-1 px-2 py-1' , 'bg-label-success'=> $isOpen,
        'bg-label-warning' => !$isOpen,
        ])>
        <span class="d-inline-flex align-items-center gap-1">
            <i @class([ 'icon-base ti' , 'tabler-circle-check'=> $isOpen,
                'tabler-circle-x' => !$isOpen,
                ])></i>
            <span>{{ $isOpen ? 'Open' : 'Close' }}</span>
            <span class="opacity-75">·</span>
            <x-label-date :date="$schedule->startdate" />
            <span class="opacity-50">→</span>
            <x-label-date :date="$schedule->enddate" />
            <i class="icon-base ti tabler-chevron-right opacity-75"></i>
        </span>
        <span class="d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;color: #000000;">
            <i class="icon-base ti tabler-calendar-event"></i>
            <x-label-date-time :datetime="$schedule->created_at" />
            <span class="opacity-50">·</span>
            <i class="icon-base ti tabler-user"></i>
            <span>{{ $schedule->createdBy->name ?? '-' }}</span>
        </span>
    </span>
</a>

<style>
    .route-schedule-title-link:hover .badge {
        filter: brightness(0.96);
        box-shadow: 0 0 0 1px rgba(67, 89, 113, 0.12);
    }

    .route-schedule-title-link:hover {
        opacity: 0.92;
    }

</style>
