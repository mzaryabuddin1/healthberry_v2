/* FullCalendar: holidays editor (#holCal) and the attendance calendar of a user (#progCal). */
(function () {
  if (typeof FullCalendar === 'undefined') return;
  var DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

  // ---- Holidays: click a day to add / rename, click a holiday to update or remove
  var hol = document.getElementById('holCal');
  if (hol) {
    var off = (hol.getAttribute('data-off') || '').split(',').map(function (x) { return DAYS.indexOf(x.trim()); }).filter(function (i) { return i > -1; });
    var quick = document.getElementById('holQuick'), del = document.getElementById('holDel');
    var cal = new FullCalendar.Calendar(hol, {
      initialView: 'dayGridMonth', firstDay: 1, height: 'auto', fixedWeekCount: false, navLinks: false, dayMaxEvents: 2,
      headerToolbar: { left: 'prev,next today', center: 'title', right: '' },
      events: hol.getAttribute('data-events'),
      dayCellClassNames: function (a) { return off.indexOf(a.date.getDay()) > -1 ? ['hb-fc-off'] : []; },
      dateClick: function (i) { ask(i.dateStr, '', null); },
      eventClick: function (i) { ask(i.event.startStr.slice(0, 10), i.event.title, i.event.id); }
    });
    cal.render();

    function ask(date, title, id) {
      Swal.fire({
        title: new Date(date + 'T00:00').toDateString(), input: 'text', inputValue: title, inputPlaceholder: 'Holiday name, e.g. Eid ul Fitr',
        showCancelButton: true, showDenyButton: !!id, denyButtonText: 'Remove', confirmButtonText: id ? 'Update' : 'Mark as holiday', confirmButtonColor: '#21aa5b',
        inputValidator: function (v) { return v.trim() ? null : 'Give the holiday a name.'; }
      }).then(function (r) {
        if (r.isDenied && id) { del.action = location.origin + location.pathname.replace(/\/$/, '') + '/' + id + '/delete'; del.requestSubmit(); return; }
        if (!r.isConfirmed) return;
        quick.date.value = date; quick.title.value = r.value.trim(); quick.requestSubmit();
      });
    }
  }

  // ---- Attendance calendar of one user
  var pc = document.getElementById('progCal');
  if (pc && window.HB_CAL) {
    new FullCalendar.Calendar(pc, {
      initialView: 'dayGridMonth', initialDate: HB_CAL.initial, firstDay: 1, height: 'auto', fixedWeekCount: false, headerToolbar: false,
      dayMaxEvents: 4, events: HB_CAL.events, eventDisplay: 'block', showNonCurrentDates: false,
      dateClick: function (i) { if (window.HBRoute) HBRoute.show(i.dateStr); },
      eventClick: function (i) { if (window.HBRoute && i.event.startStr) HBRoute.show(i.event.startStr.slice(0, 10)); }
    }).render();
  }
})();
