@extends('layouts.app')

@section('title', 'Calendar')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Calendar</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('dashboard') }}">Dashboard</a>
            <a class="btn" href="{{ route('appointments.create') }}">New appointment</a>
        </div>
    </div>

    <div class="card" style="margin-bottom: 16px;">
        <form id="calendar-filters" class="row" style="gap: 12px; flex-wrap: wrap;">
            @if(auth()->user()->role !== 'doctor')
                <div>
                    <label class="label" for="doctor_filter">Doctor</label>
                    <select class="input" id="doctor_filter" name="doctor_id">
                        <option value="">All doctors</option>
                        @foreach($doctors as $doctor)
                            <option value="{{ $doctor->id }}">{{ $doctor->user?->name ?? '—' }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label class="label" for="status_filter">Status</label>
                <select class="input" id="status_filter" name="status">
                    <option value="">All statuses</option>
                    <option value="scheduled">Scheduled</option>
                    <option value="moved">Moved</option>
                    <option value="canceled">Canceled</option>
                    <option value="done">Done</option>
                </select>
            </div>
            <div style="align-self: end;">
                <button class="btn btn-secondary" type="button" id="applyFilters">Apply</button>
                <button class="btn btn-secondary" type="button" id="resetFilters">Reset</button>
            </div>
        </form>
    </div>

    <div class="card" style="margin-bottom: 16px;">
        <div class="row" style="gap: 12px; flex-wrap: wrap;">
            <div class="row" style="gap: 6px;">
                <span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#2f4bff;"></span>
                <span>Scheduled</span>
            </div>
            <div class="row" style="gap: 6px;">
                <span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#f39c12;"></span>
                <span>Moved</span>
            </div>
            <div class="row" style="gap: 6px;">
                <span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#e74c3c;"></span>
                <span>Canceled</span>
            </div>
            <div class="row" style="gap: 6px;">
                <span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#2ecc71;"></span>
                <span>Done</span>
            </div>
        </div>
    </div>

    <div class="card">
        <div id="calendar"></div>
    </div>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.17/index.global.min.css">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.17/index.global.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const calendarEl = document.getElementById('calendar');
            const applyBtn = document.getElementById('applyFilters');
            const resetBtn = document.getElementById('resetFilters');

            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'timeGridWeek',
                firstDay: 1,
                nowIndicator: true,
                height: 'auto',
                slotMinTime: '{{ $settings['workday_start'] }}:00',
                slotMaxTime: '{{ $settings['workday_end'] }}:00',
                slotDuration: '00:{{ str_pad((int) $settings['slot_minutes'], 2, '0', STR_PAD_LEFT) }}:00',
                selectable: true,
                editable: true,
                eventDurationEditable: true,
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: {
                    url: '{{ route('appointments.feed') }}',
                    method: 'GET',
                    extraParams: function () {
                        const doctorFilter = document.getElementById('doctor_filter');
                        const statusFilter = document.getElementById('status_filter');
                        return {
                            doctor_id: doctorFilter ? doctorFilter.value : '',
                            status: statusFilter ? statusFilter.value : ''
                        };
                    }
                },
                eventClick: function (info) {
                    if (info.event.url) {
                        window.location = info.event.url;
                    }
                },
                eventDrop: function (info) {
                    updateEventTime(info);
                },
                eventResize: function (info) {
                    updateEventTime(info);
                },
                dateClick: function (info) {
                    const start = info.dateStr;
                    const url = new URL('{{ route('appointments.create') }}', window.location.origin);
                    url.searchParams.set('starts_at', start);
                    window.location = url.toString();
                }
            });

            function updateEventTime(info) {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const payload = {
                    starts_at: info.event.start?.toISOString(),
                    ends_at: info.event.end?.toISOString() ?? null
                };

                fetch(`/appointments/${info.event.id}/reschedule`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify(payload)
                }).then(async (res) => {
                    if (!res.ok) {
                        let message = 'Unable to reschedule.';
                        try {
                            const data = await res.json();
                            if (data?.error) message = data.error;
                        } catch (_) {}
                        alert(message);
                        info.revert();
                    }
                }).catch(() => {
                    alert('Network error while rescheduling.');
                    info.revert();
                });
            }

            if (applyBtn) {
                applyBtn.addEventListener('click', function () {
                    calendar.refetchEvents();
                });
            }

            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    const doctorFilter = document.getElementById('doctor_filter');
                    const statusFilter = document.getElementById('status_filter');
                    if (doctorFilter) doctorFilter.value = '';
                    if (statusFilter) statusFilter.value = '';
                    calendar.refetchEvents();
                });
            }

            calendar.render();
        });
    </script>
@endsection
