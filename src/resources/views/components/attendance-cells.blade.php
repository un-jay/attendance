@props(['attendance' => null])
@php($minutes = $attendance?->workMinutes())
<td>{{ $attendance?->clock_in_at->format('H:i') }}</td>
<td>{{ $attendance?->clockOutLabel() }}</td>
<td>{{ $attendance ? \App\Support\Duration::format($attendance->breakMinutes()) : '' }}</td>
<td>{{ $minutes === null ? '' : \App\Support\Duration::format($minutes) }}</td>
