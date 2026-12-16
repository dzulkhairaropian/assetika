import { test } from "node:test";
import assert from "node:assert/strict";
import { calendarDays } from "../../resources/js/components/calendar-days.js";

const range = { startStr: "2026-12-06T00:00:00+07:00", endStr: "2026-12-13T00:00:00+07:00" };
const repair = {
  id: "maint_1",
  start: "2026-12-05",
  end: "2026-12-10",
  allDay: true,
  extendedProps: { editable: false, date_display: "05 Dec 2026 -> 09 Dec 2026" },
};

test("one chip per visible date, including completion but excluding the next day", () => {
  const days = calendarDays([repair], range);
  assert.deepEqual(days.map(day => day.start), ["2026-12-06", "2026-12-07", "2026-12-08", "2026-12-09"]);
  assert.equal(new Set(days.map(day => day.id)).size, days.length);
  for (const day of days) {
    assert.equal(day.end, null);
    assert.equal(day.extendedProps.date_display, repair.extendedProps.date_display);
  }
  assert.equal(repair.end, "2026-12-10");
});

test("ranges spanning a full week stop at the view boundary", () => {
  const days = calendarDays([{ ...repair, end: "2027-01-01" }], range);
  assert.equal(days.length, 7);
  assert.equal(days.at(-1).start, "2026-12-12");
});

test("single dates and editable custom ranges keep their original identities and durations", () => {
  const single = { ...repair, end: null };
  const custom = { ...repair, id: "custom_1", extendedProps: { editable: true } };
  assert.deepEqual(calendarDays([single, custom], range), [single, custom]);
});
