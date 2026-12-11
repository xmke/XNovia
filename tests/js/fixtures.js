// Markup of the fleet pages (templates/OpenGame/fleet*.tpl) reduced to what scripts/fleets.js reads.
const SHIPS = [
    { id: 202, speed: 5000, consumption: 10, capacity: 5000, max: 30 },
    { id: 203, speed: 7500, consumption: 50, capacity: 25000, max: 8 },
    { id: 210, speed: 100000000, consumption: 1, capacity: 5, max: 40 },
];

const hidden = (name, value) => `<input type="hidden" name="${name}" value="${value}">`;
const ships = (counts, heavy = false) => SHIPS.map((s) => hidden(`consumption${s.id}`, heavy && s.id === 202 ? 4000 : s.consumption) + hidden(`speed${s.id}`, s.speed)
    + hidden(`capacity${s.id}`, s.capacity) + hidden(`maxship${s.id}`, s.max)
    + `<input name="ship${s.id}" value="${counts[s.id] ?? 0}">`).join('');
const origin = (o) => hidden('thisgalaxy', o[0]) + hidden('thissystem', o[1]) + hidden('thisplanet', o[2]) + hidden('thisplanettype', 1);
const target = (t) => `<input name="galaxy" value="${t[0]}"><input name="system" value="${t[1]}"><input name="planet" value="${t[2]}">`
    + `<select name="planettype"><option value="1">1</option><option value="2">2</option><option value="3">3</option></select>`;
const resources = (r) => hidden('thisresource1', r[0]) + hidden('thisresource2', r[1]) + hidden('thisresource3', r[2]);
const results = ['distance', 'duration', 'maxspeed', 'consumption', 'storage'].map((id) => `<span id="${id}"></span>`).join('');
export const STORAGE_FACTOR = 'window.getStorageFaktor = () => 1;';

// fleet.tpl / fleet_group.tpl: ship choice only.
export const shipChoice = (counts = {}) => `<form>${ships(counts)}<input name="galaxy" value="1"><input name="system" value="1"><input name="planet" value="1"></form>`;

// fleet_destination.tpl: target, speed and the computed values.
export const destination = ({ heavy = false, counts = { 202: 10, 210: 3 }, from = [1, 100, 5], to = [1, 100, 9], speed = 10, speedfactor = 1, res = [100000, 50000, 20000] } = {}) =>
    `<form>${ships(counts, heavy)}${origin(from)}${target(to)}${resources(res)}${hidden('speedfactor', speedfactor)}`
    + `<select name="speed">${[10, 9, 8, 7, 6, 5, 4, 3, 2, 1].map((v) => `<option value="${v}"${v === speed ? ' selected' : ''}>${v}</option>`).join('')}</select>`
    + `${results}</form>`;

// fleet_mission.tpl: resources to load.
export const mission = ({ counts = { 202: 10, 210: 3 }, from = [1, 100, 5], to = [1, 100, 9], speed = 10, res = [100000, 50000, 20000], extra = '' } = {}) =>
    `<form>${resources(res)}${hidden('consumption', 123)}${origin(from)}${target(to)}${hidden('speed', speed)}${hidden('speedfactor', 1)}${ships(counts)}`
    + `<input name="resource1" value="0"><input name="resource2" value="0"><input name="resource3" value="0">${extra}`
    + `<span id="remainingresources"></span></form>`;
