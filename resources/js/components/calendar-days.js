// FullCalendar ends all-day ranges at the beginning of the first excluded day.
// Expand read-only ranges for display only. Keep editable events intact for drag and resize.
export function calendarDays(events, range) {
  const first = range.startStr.slice(0, 10);
  const afterLast = range.endStr.slice(0, 10);

  return events.flatMap((event) => {
    if (!event.allDay || !event.end || event.end <= event.start || event.extendedProps?.editable !== false) {
      return [event];
    }

    const start = event.start < first ? first : event.start;
    const end = event.end > afterLast ? afterLast : event.end;
    const days = [];
    // Date-only strings are UTC. Advancing UTC days avoids local timezone shifts.
    const date = new Date(start);
    const until = Date.parse(end);
    for (; date < until; date.setUTCDate(date.getUTCDate() + 1)) {
      const day = date.toISOString().slice(0, 10);
      days.push({ ...event, id: `${event.id}:${day}`, start: day, end: null, editable: false });
    }
    return days;
  });
}
