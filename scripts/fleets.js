/*
 * Fleet pages (templates/OpenGame/fleet*.tpl): distance, duration, fuel and free cargo of the
 * chosen ships, and the "max" buttons of the ship and resource fields.
 *
 * The pages call the functions put on window from data-click / data-keyup (scripts/actions.js)
 * and from their inline scripts; getStorageFaktor() is defined by the page. Each call reads the
 * form once (flight()) and computes every value from that reading.
 */
(() => {
	'use strict';

	const field = (name) => document.getElementsByName(name)[0];
	// Value of a field the page must have: a missing one fails as before.
	const value = (name) => field(name).value;

	// Ships of the form, ids 200-299 (the cargo counts them all, speed and fuel only 200-219).
	function fleetShips() {
		const ships = [];
		const seen = new Set();
		// One query instead of a lookup per id; the first field of a name wins, as with getElementsByName.
		for (const count of document.querySelectorAll('[name^="ship"]')) {
			const id = Number(/^ship(2\d\d)$/.exec(count.getAttribute('name'))?.[1]);
			if (id && !seen.has(id)) {
				seen.add(id);
				ships.push({
					id,
					count: count.value,
					speed: field(`speed${id}`)?.value,
					consumption: field(`consumption${id}`)?.value,
					capacity: field(`capacity${id}`)?.value,
				});
			}
		}
		// By id, as the former loop added them: same order of the sums, same rounding.
		return ships.sort((a, b) => a.id - b.id);
	}

	const engines = (ships) => ships.filter((ship) => ship.id < 220);

	function topSpeed(ships) {
		let slowest = 1000000000;
		for (const ship of engines(ships)) {
			if (ship.speed * 1 >= 1 && ship.count * 1 >= 1) {
				slowest = Math.min(slowest, ship.speed * 1);
			}
		}
		return slowest;
	}

	function flightDistance(from, to) {
		if (to[0] - from[0] !== 0) {
			return Math.abs(to[0] - from[0]) * 20000;
		}
		if (to[1] - from[1] !== 0) {
			return Math.abs(to[1] - from[1]) * 5 * 19 + 2700;
		}
		if (to[2] - from[2] !== 0) {
			return Math.abs(to[2] - from[2]) * 5 + 1000;
		}
		return 5;
	}

	const flightDuration = (dist, speed, top, speedfactor) => Math.round(((35000 / speed * Math.sqrt(dist * 10 / top) + 10) / speedfactor));

	// Fuel of the given ships, each at the speed that makes it arrive with the slowest one.
	function fuel(ships, dist, time, speedfactor) {
		let total = 0;
		for (const ship of ships) {
			const spd = 35000 / (time * speedfactor - 10) * Math.sqrt(dist * 10 / ship.speed);
			const basicConsumption = ship.consumption * ship.count;
			total += basicConsumption * dist / 35000 * ((spd / 10) + 1) * ((spd / 10) + 1);
		}
		return Math.floor(total) + 1;
	}

	// Everything the values below need, read once.
	function flight() {
		const ships = fleetShips();
		const speedfactor = value('speedfactor');
		const top = topSpeed(ships);
		const dist = distance();
		const time = flightDuration(dist, value('speed'), top, speedfactor);
		return { ships, speedfactor, top, dist, time, fuel: fuel(engines(ships), dist, time, speedfactor) };
	}

	// Free cargo: capacity minus the fuel; the probes carry nothing but their own fuel.
	function cargoLeft(current) {
		let cargo = 0;
		for (const ship of current.ships) {
			if (ship.count * 1 >= 1) {
				cargo += ship.count * ship.capacity;
			}
		}
		cargo = cargo * getStorageFaktor();
		cargo -= current.fuel;
		const probes = current.ships.find((ship) => ship.id === 210);
		if (probes) {
			const unused = probes.capacity * probes.count - fuel([probes], current.dist, current.time, current.speedfactor);
			cargo -= unused > 0 ? unused : 0;
		}
		return cargo;
	}

	function setText(id, text) {
		document.getElementById(id).textContent = text;
	}

	// <font color="..."> as the stylesheets of the skins expect it.
	function setColored(id, text, color) {
		const font = document.createElement('font');
		font.color = color;
		font.textContent = text;
		document.getElementById(id).replaceChildren(font);
	}

	function clock(seconds) {
		const pad = (part) => String(part).padStart(2, '0');
		const hours = Math.floor(seconds / 3600);
		const minutes = Math.floor((seconds - hours * 3600) / 60);
		return `${hours}:${pad(minutes)}:${pad(seconds - hours * 3600 - minutes * 60)} h`;
	}

	// Same format as Format::number(): dots between thousands (the decimals, if any, are kept).
	function tsdpkt(f) {
		const [whole, decimals] = String(Math.abs(f)).split('.');
		const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
		return (f < 0 ? '-' : '') + grouped + (decimals === undefined ? '' : `.${decimals}`);
	}

	function setTarget(galaxy, solarsystem, planet, planettype) {
		field('galaxy').value = galaxy;
		field('system').value = solarsystem;
		field('planet').value = planet;
		field('planettype').value = planettype;
	}

	function maxspeed() {
		return topSpeed(fleetShips());
	}

	function distance() {
		return flightDistance([value('thisgalaxy'), value('thissystem'), value('thisplanet')], [value('galaxy'), value('system'), value('planet')]);
	}

	function duration() {
		return flight().time;
	}

	function consumption() {
		return flight().fuel;
	}

	function storage() {
		return cargoLeft(flight());
	}

	function shortInfo() {
		// Ship choice pages (fleet.tpl, fleet_group.tpl): no target yet, nothing to show.
		if (document.getElementById('distance') === null || !field('speedfactor')) {
			return;
		}
		const current = flight();
		const stor = cargoLeft(current);
		const color = stor >= 0 ? 'lime' : 'red';
		setText('distance', tsdpkt(current.dist));
		setText('duration', clock(current.time));
		setText('maxspeed', tsdpkt(current.top));
		setColored('consumption', tsdpkt(current.fuel), color);
		setColored('storage', tsdpkt(stor), color);
	}

	// Amount typed in a field, 0 when it is not a number.
	function amount(name) {
		const number = parseInt(value(name), 10);
		return Number.isNaN(number) ? 0 : number;
	}

	function maxResource(id) {
		let thisresource = amount(`thisresource${id}`);
		const thisresourcechosen = amount(`resource${id}`);
		const current = flight();
		const storCap = cargoLeft(current);
		if (Number(id) === 3) {
			thisresource -= current.fuel;
		}
		const freeCapacity = Math.max(storCap - amount('resource1') - amount('resource2') - amount('resource3'), 0);
		const cargo = Math.min(freeCapacity + thisresourcechosen, thisresource);
		if (field(`resource${id}`)) {
			field(`resource${id}`).value = cargo;
		}
		showRemaining(storCap);
	}

	function maxResources() {
		const current = flight();
		const storCap = cargoLeft(current);
		let metalToTransport = value('thisresource1');
		let crystalToTransport = value('thisresource2');
		let deuteriumToTransport = value('thisresource3') - current.fuel;

		const freeCapacity = storCap - metalToTransport - crystalToTransport - deuteriumToTransport;
		if (freeCapacity < 0) {
			metalToTransport = Math.min(metalToTransport, storCap);
			crystalToTransport = Math.min(crystalToTransport, storCap - metalToTransport);
			deuteriumToTransport = Math.min(deuteriumToTransport, storCap - metalToTransport - crystalToTransport);
		}
		field('resource1').value = Math.max(metalToTransport, 0);
		field('resource2').value = Math.max(crystalToTransport, 0);
		field('resource3').value = Math.max(deuteriumToTransport, 0);
		showRemaining(storCap);
	}

	function maxShip(id) {
		if (field(id)) {
			field(id).value = value(`max${id}`);
		}
	}

	function maxShips() {
		for (let i = 200; i < 220; i++) {
			maxShip(`ship${i}`);
		}
	}

	function noShips() {
		for (let i = 200; i < 220; i++) {
			const ship = field(`ship${i}`);
			if (ship) {
				ship.value = 0;
			}
		}
	}

	// Cargo left once the chosen resources are loaded (negative amounts count as positive).
	function showRemaining(cargo) {
		const left = cargo - Math.abs(value('resource1')) - Math.abs(value('resource2')) - Math.abs(value('resource3'));
		setColored('remainingresources', left, left < 0 ? 'red' : 'lime');
		return left;
	}

	function calculateTransportCapacity() {
		return showRemaining(storage());
	}

	Object.assign(window, {
		// Called by the pages.
		shortInfo, calculateTransportCapacity, setTarget, maxShip, maxShips, noShips, maxResource, maxResources,
		// Values of the current form.
		maxspeed, distance, duration, consumption, storage, tsdpkt,
	});
})();
