/** Sample content for the workstation picker shown on the landing page. */
export const SHOWCASE_LABS = [
    { id: 'software-engineering', name: 'Software Engineering Lab' },
    { id: 'open-access', name: 'Open Access Lab' },
    { id: 'data-centre', name: 'Data Centre Lab' },
];

export const SHOWCASE_SLOTS = [8, 10, 12, 14, 16].map((start) => ({ id: String(start), start, end: start + 2 }));

const DESK_IDS = Array.from({ length: 12 }, (_, index) => `A${String(index + 1).padStart(2, '0')}`);

/** Stable pseudo-random number in [0, 1) for a key, so the picker looks the same on every visit. */
function seededFraction(key) {
    let h = 2166136261;
    for (let i = 0; i < key.length; i++) {
        h ^= key.charCodeAt(i);
        h = Math.imul(h, 16777619);
    }
    h ^= h >>> 13;
    h = Math.imul(h, 0x5bd1e995);
    h ^= h >>> 15;
    return (h >>> 0) / 4294967296;
}

export function showcaseDesks(labId, day, slotId) {
    return DESK_IDS.map((id) => ({
        id,
        state: seededFraction(`${labId}:${day}:${slotId}:${id}`) < 0.32 ? 'taken' : 'free',
    }));
}

const pad = (n) => String(n).padStart(2, '0');
const dateKey = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const fromKey = (key) => {
    const [year, month, day] = key.split('-').map(Number);
    return new Date(year, month - 1, day);
};

export function upcomingWeekdays(count = 5) {
    const days = [];
    const date = new Date();
    while (days.length < count) {
        date.setDate(date.getDate() + 1);
        if (date.getDay() !== 0 && date.getDay() !== 6) days.push(dateKey(date));
    }
    return days;
}

const hourLabel = (hour) => `${hour % 12 === 0 ? 12 : hour % 12} ${hour < 12 ? 'am' : 'pm'}`;

export const slotLabel = (slot) => `${hourLabel(slot.start)} – ${hourLabel(slot.end)}`;

export const formatShortDay = (key) =>
    new Intl.DateTimeFormat('en-MY', { weekday: 'short', day: 'numeric', month: 'short' }).format(fromKey(key));
