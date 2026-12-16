/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 *
 * Standalone (non-Vue) FullCalendar bundle for the admin Events page, which
 * has been converted to Livewire. Uses the vanilla @fullcalendar/core API
 * instead of @fullcalendar/vue3 -- resources/assets/js/components/event/
 * show.vue (and its <show-event> registration in app.js) stay untouched
 * since 5 other portals (Teacher/Student/Reception/Alumni/Accountant) still
 * use it.
 *
 * Clicking an event bridges into the existing (still-Vue) event-popup
 * detail modal exactly the way show.vue did, via the same global event bus
 * app.js already exposes as window.bus.
 */

import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';
import timeGridPlugin from '@fullcalendar/timegrid';

window.initEventCalendar = function (elementId, events) {
    const calendarEl = document.getElementById(elementId);

    if (!calendarEl) {
        return null;
    }

    const calendar = new Calendar(calendarEl, {
        plugins: [dayGridPlugin, interactionPlugin, timeGridPlugin],
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay',
        },
        initialView: 'dayGridMonth',
        initialEvents: events,
        editable: true,
        selectable: true,
        selectMirror: true,
        dayMaxEvents: true,
        weekends: true,
        eventClick(clickInfo) {
            const detailEl = document.getElementById('show-detail');

            if (detailEl) {
                detailEl.classList.remove('hide-menu');
                detailEl.classList.add('block');
            }

            window.bus.emit('dataEventDetail', clickInfo.event.id);
        },
    });

    calendar.render();

    return calendar;
};
