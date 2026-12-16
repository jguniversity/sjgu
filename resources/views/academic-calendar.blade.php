
@extends('layouts.authentication.master')

@section('title', 'Kalender Akademik JGU')

@section('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css">
@endsection

@section('style')
<style>
    #holidayCalendar {
        font-size: 13px;
    }

    #holidayCalendar .fc-toolbar-title {
        font-size: 18px;
        font-weight: 600;
    }

    #holidayCalendar .fc-daygrid-day-number {
        color: #566a7f;
        text-decoration: none;
    }

    #holidayCalendar .fc-event {
        border: none;
        padding: 2px 4px;
        font-size: 11px;
        cursor: pointer;
    }

    #holidayCalendar .academic-event {
        background: #e0f7fa !important;
        border: 1px solid #0dcaf0 !important;
        color: #087990 !important;
    }

    #holidayCalendar .holiday-event {
        background: #ffebe9 !important;
        border: 1px solid #dc3545 !important;
        color: #b42318 !important;
    }

    #holidayCalendar .leave-event {
        background: #fff3d6 !important;
        border: 1px solid #f0ad4e !important;
        color: #946200 !important;
    }

    #holidayCalendar .attendance-event {
        background: #e7f1ff !important;
        border: 1px solid #696cff !important;
        color: #084298 !important;
    }

    #holidayCalendar .fc-day-today {
        background-color: #e8f2ff !important;
    }

    #holidayCalendar .fc-day-today .fc-daygrid-day-number {
        background: #696cff;
        color: rgb(0, 0, 0) !important;
        border-radius: 50%;
        width: 28px;
        height: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 4px;
        font-weight: 600;
    }

    .calendar-summary {
        border-radius: 10px;
        padding: 15px;
        height: 100%;
    }

     /* Teks event */
        #holidayCalendar .fc-event-title,
        #holidayCalendar .fc-event-time {
            color: #000 !important;
        }

    @media (max-width: 576px) {
        #holidayCalendar {
            font-size: 11px;
        }

        #holidayCalendar .fc-toolbar {
            flex-wrap: wrap;
            gap: 10px;
        }

        #holidayCalendar .fc-toolbar-title {
            font-size: 16px;
        }

        #holidayCalendar .fc-header-toolbar {
            flex-direction: column;
        }
        /* Warna teks kalender */
        #holidayCalendar .fc,
        #holidayCalendar .fc-toolbar-title,
        #holidayCalendar .fc-col-header-cell-cushion,
        #holidayCalendar .fc-daygrid-day-number,
        #holidayCalendar .fc-list-day-text,
        #holidayCalendar .fc-list-day-side-text {
            color: #566a7f !important;
        }

        /* Header nama hari */
        #holidayCalendar .fc-col-header-cell {
            background-color: #f5f5f9;
        }

        /* Tanggal pada kalender */
        #holidayCalendar .fc-daygrid-day-number {
            color: #566a7f !important;
        }

        /* Teks event */
        #holidayCalendar .fc-event-title,
        #holidayCalendar .fc-event-time {
            color: #000 !important;
        }

        /* Tombol navigasi */
        #holidayCalendar .fc-button {
            color: #fff !important;
        }
    }
</style>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 py-4">

    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div>
                    <h4 class="mb-1">
                        <i class="bx bx-calendar me-1"></i>
                        Kalender Akademik JGU
                    </h4>
                    <p class="text-muted mb-0">
                        Informasi kalender akademik,
                        hari libur nasional dan cuti bersama.
                    </p>
                </div>

                <div>
                    <label class="form-label mb-1">Tahun Kalender</label>
                    <select id="yearSelector" class="form-select">
                        @for($year = now()->year - 2; $year <= now()->year + 3; $year++)
                            <option value="{{ $year }}"
                                {{ $selectedYear == $year ? 'selected' : '' }}>
                                {{ $year }}
                            </option>
                        @endfor
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Ringkasan Kalender --}}
    <div class="row g-3 mb-3">

        <div class="col-md-4 col-12">
            <div class="calendar-summary" style="background:#e0f7fa;">
                <small style="color:#087990;">Kalender Akademik</small>
                <h3 class="mb-0" style="color:#087990;">
                    {{ $totalAcademic }}
                </h3>
            </div>
        </div>

        <div class="col-md-4 col-6">
            <div class="calendar-summary" style="background:#ffebe9;">
                <small style="color:#b42318;">Hari Libur</small>
                <h3 class="mb-0" style="color:#b42318;">
                    {{ $totalHoliday }}
                </h3>
            </div>
        </div>

        <div class="col-md-4 col-6">
            <div class="calendar-summary" style="background:#fff3d6;">
                <small style="color:#946200;">Cuti Bersama</small>
                <h3 class="mb-0" style="color:#946200;">
                    {{ $totalLeave }}
                </h3>
            </div>
        </div>

    </div>

    {{-- Kalender --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-1">Kalender JGU {{ $selectedYear }}</h5>
                <small class="text-muted">
                    Klik kegiatan untuk melihat detail informasi.
                </small>
            </div>

            <button type="button" class="btn btn-outline-dark" id="addCalendarCategory">
                <i class="bx bx-calendar-plus me-1"></i>
                Tambahkan ke Device
            </button>
        </div>

        <div class="card-body">
            <div id="holidayCalendar"></div>
        </div>
    </div>

    <div class="text-center text-muted mt-3">
        <small>Universitas Global Jakarta</small>
    </div>

</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const selectedYear = {{ $selectedYear }};

    // Ganti tahun
    document.getElementById('yearSelector').addEventListener('change', function () {
        window.location.href = "{{ route('academic_calendar') }}?year=" + this.value;
    });

    const calendarEl = document.getElementById('holidayCalendar');

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        initialDate: '{{ $selectedYear }}-{{ now()->month }}-{{ now()->day }}',
        locale: 'id',
        height: 'auto',
        firstDay: 1,

        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,listMonth'
        },

        buttonText: {
            today: 'Hari Ini',
            month: 'Bulan',
            list: 'Daftar'
        },

        events: @json($calendarEvents),

        datesSet: function(info) {
            const year = info.view.calendar.getDate().getFullYear();

            if (year !== selectedYear) {
                window.location.href =
                    "{{ route('academic_calendar') }}?year=" + year;
            }
        },

        dayCellDidMount: function(info) {
            if (info.date.getDay() === 0) {
                const dayNumber = info.el.querySelector('.fc-daygrid-day-number');

                if (dayNumber) {
                    dayNumber.style.color = '#dc3545';
                    dayNumber.style.fontWeight = 'bold';
                }
            }
        },

        eventClick: function(info) {
            const event = info.event;
            const classes = event.classNames;

            let badgeText = 'Hari Libur';
            let badgeClass = 'bg-danger';

            if (classes.includes('academic-event')) {
                badgeText = 'Kalender Akademik';
                badgeClass = 'bg-info text-dark';
            } else if (classes.includes('leave-event')) {
                badgeText = 'Cuti Bersama';
                badgeClass = 'bg-warning text-dark';
            }

            const dateFormat = {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            };

            const startDate = event.start.toLocaleDateString('id-ID', dateFormat);

            const endDate = event.end
                ? new Date(event.end.getTime() - 86400000)
                    .toLocaleDateString('id-ID', dateFormat)
                : null;

            const date = endDate && endDate !== startDate
                ? `${startDate} - ${endDate}`
                : startDate;

            Swal.fire({
                title: event.title,
                html: `
                    <div class="text-start">
                        <div class="mb-3">
                            <small class="text-muted">Tanggal</small>
                            <div class="fw-bold">${date}</div>
                        </div>

                        <div class="mb-3">
                            <span class="badge ${badgeClass}">
                                ${badgeText}
                            </span>
                        </div>

                        <div>
                            <small class="text-muted">Keterangan</small>
                            <div>${event.extendedProps.description || '-'}</div>
                        </div>
                    </div>
                `,
                confirmButtonText: 'Tutup',
                confirmButtonColor: '#696cff'
            });
        }
    });

    calendar.render();

    // Tombol download kalender
    document.getElementById('addCalendarCategory')
        .addEventListener('click', function() {

        Swal.fire({
            title: 'Tambahkan ke Device Anda',
            text: 'Pilih kategori kalender yang ingin ditambahkan.',
            input: 'select',
            inputOptions: {
                academic: 'Kalender Akademik',
                holiday: 'Hari Libur & Cuti Bersama',
            },
            inputPlaceholder: 'Pilih kategori',
            showCancelButton: true,
            confirmButtonText: 'Lanjutkan',
            cancelButtonText: 'Batal'
        }).then((result) => {

            if (!result.isConfirmed || !result.value) return;

            const category = result.value;
            const allEvents = calendar.getEvents();

            let filteredEvents = [];

            if (category === 'academic') {
                filteredEvents = allEvents.filter(e =>
                    e.classNames.includes('academic-event')
                );
            } else if (category === 'holiday') {
                filteredEvents = allEvents.filter(e =>
                    e.classNames.includes('holiday-event') ||
                    e.classNames.includes('leave-event')
                );
            } 

            if (!filteredEvents.length) {
                Swal.fire('Tidak Ada Kegiatan',
                    'Tidak ditemukan kegiatan pada kategori tersebut.',
                    'info');
                return;
            }

            const names = {
                academic: 'Kalender Akademik',
                holiday: 'Hari Libur dan Cuti Bersama',
                acara: 'Acara',
                rapat: 'Rapat'
            };

            Swal.fire({
                title: 'Konfirmasi',
                text: 'Unduh ' + filteredEvents.length +
                    ' kegiatan kategori ' + names[category] + '?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Unduh',
                cancelButtonText: 'Batal'
            }).then((confirm) => {
                if (confirm.isConfirmed) {
                    downloadCalendarEvents(
                        filteredEvents,
                        'kalender-jgu-' + category
                    );
                }
            });
        });
    });
});

// Membuat file ICS
function downloadCalendarEvents(events, filename) {

    function formatDate(date) {
        return date.getFullYear() +
            String(date.getMonth() + 1).padStart(2, '0') +
            String(date.getDate()).padStart(2, '0');
    }

    function escapeICS(text) {
        return String(text || '')
            .replace(/\\/g, '\\\\')
            .replace(/\n/g, '\\n')
            .replace(/,/g, '\\,')
            .replace(/;/g, '\\;');
    }

    const now = new Date().toISOString()
        .replace(/[-:]/g, '')
        .replace(/\.\d{3}/, '');

    let content = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//JGU//Calendar//ID',
        'CALSCALE:GREGORIAN',
        'METHOD:PUBLISH'
    ];

    events.forEach(function(event, index) {

        const startDate = event.start;

        const endDate = event.end
            ? event.end
            : new Date(
                startDate.getFullYear(),
                startDate.getMonth(),
                startDate.getDate() + 1
            );

        const description = event.extendedProps.description || '';

        content.push(
            'BEGIN:VEVENT',
            'UID:' + Date.now() + '-' + index + '@jgu.ac.id',
            'DTSTAMP:' + now,
            'DTSTART;VALUE=DATE:' + formatDate(startDate),
            'DTEND;VALUE=DATE:' + formatDate(endDate),
            'SUMMARY:' + escapeICS(event.title),
            'DESCRIPTION:' + escapeICS(description),
            'END:VEVENT'
        );
    });

    content.push('END:VCALENDAR');

    const blob = new Blob(
        [content.join('\r\n')],
        { type: 'text/calendar;charset=utf-8' }
    );

    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = filename + '.ics';

    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    setTimeout(() => URL.revokeObjectURL(url), 1000);
}
</script>
@endsection
