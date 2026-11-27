import { Calendar } from '@fullcalendar/core';
import esLocale from '@fullcalendar/core/locales/es';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import interactionPlugin from '@fullcalendar/interaction';

/**
 * Agenda de citas. Lee las URLs desde los atributos data-* del contenedor:
 *   data-events-url  -> JSON de eventos
 *   data-create-url  -> formulario de nueva cita
 *   data-vet-filter  -> id del <select> para filtrar por veterinario
 *   data-now         -> fecha y hora actual de la clínica
 */
const el = document.getElementById('calendar');

if (el) {
    const vetFilter = document.getElementById(el.dataset.vetFilter);

    const calendar = new Calendar(el, {
        plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
        locale: esLocale,
        // Las horas llegan en hora local de la clínica: se muestran tal cual,
        // sin importar la zona horaria del navegador.
        timeZone: 'UTC',
        now: el.dataset.now,
        initialView: window.innerWidth < 768 ? 'timeGridDay' : 'timeGridWeek',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
        },
        slotMinTime: '08:00:00',
        slotMaxTime: '20:00:00',
        allDaySlot: false,
        nowIndicator: true,
        height: 'auto',
        events: {
            url: el.dataset.eventsUrl,
            extraParams: () => ({ veterinarian_id: vetFilter?.value ?? '' }),
        },
        eventDidMount: (info) => {
            const { veterinarian, status } = info.event.extendedProps;
            info.el.title = `${info.event.title}\n${veterinarian} · ${status}`;
        },
        dateClick: (info) => {
            const params = new URLSearchParams({ date: info.dateStr.substring(0, 10) });
            if (vetFilter?.value) params.append('veterinarian_id', vetFilter.value);
            window.location = `${el.dataset.createUrl}?${params}`;
        },
    });

    calendar.render();
    vetFilter?.addEventListener('change', () => calendar.refetchEvents());
}
