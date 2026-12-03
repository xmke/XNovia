<br>
<table width="{{queue_width}}" id="xn-yard-queue">
<tr>
	<td class="c" colspan="5">{{shipyard_queue}}</td>
</tr>
<tr>
	<th width="20">#</th>
	<th>{{queue_unit}}</th>
	<th width="70">{{queue_left}}</th>
	<th width="110">{{queue_next}}</th>
	<th width="110">{{queue_end}}</th>
</tr>
<tbody id="xn-yard-rows">
{{#each rows}}
<tr>
	<th>{{position}}</th>
	<td class="l">{{label}}</td>
	<th>{{left}}</th>
	<th>{{next}}</th>
	<th>{{end}}</th>
</tr>
{{/each}}
</tbody>
<tr>
	<td class="c" colspan="3">{{queue_total}}</td>
	<td class="c" id="xn-yard-total">{{total}}</td>
	<td class="c" id="xn-yard-total-end">{{total_end}}</td>
</tr>
</table>
<script nonce="{{csp_nonce}}">
(function () {
    // Orders (label, units left, seconds per unit) and start of the unit in progress.
    var items = {{{data}}};
    var start = Date.now() - {{elapsed}} * 1000;
    var body = document.getElementById('xn-yard-rows');
    var total = document.getElementById('xn-yard-total');
    var totalEnd = document.getElementById('xn-yard-total-end');
    if (!body) { return; }

    function pad(value) { return value < 10 ? '0' + value : '' + value; }
    // Same formats as Game\Format::duration() and ::number() and date('j/m H:i:s').
    function duration(seconds) {
        seconds = Math.max(0, Math.ceil(seconds));
        var days = Math.floor(seconds / 86400);
        return (days > 0 ? days + 'd ' : '') + pad(Math.floor(seconds / 3600) % 24) + 'h '
            + pad(Math.floor(seconds / 60) % 60) + 'm ' + pad(seconds % 60) + 's';
    }
    function number(value) { return String(value).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
    function at(seconds) {
        var date = new Date(Date.now() + Math.ceil(seconds) * 1000);
        return date.getDate() + '/' + pad(date.getMonth() + 1) + ' ' + pad(date.getHours()) + ':'
            + pad(date.getMinutes()) + ':' + pad(date.getSeconds());
    }
    function cell(tag, text, className) {
        var element = document.createElement(tag);
        element.textContent = text;
        if (className) { element.className = className; }
        return element;
    }

    function refresh() {
        var spent = (Date.now() - start) / 1000;
        var end = 0;
        var started = false;
        var rows = [];
        var built = {};
        items.forEach(function (item) {
            var all = item.qty * item.speed;
            if (!started && spent >= all) {
                spent -= all;
                built[item.id] = (built[item.id] || 0) + item.qty;
                return;
            }
            var left, next = null;
            if (!started) {
                var done = item.speed > 0 ? Math.floor(spent / item.speed) : item.qty;
                left = item.qty - done;
                next = item.speed - (spent - done * item.speed);
                built[item.id] = (built[item.id] || 0) + done;
                end += left * item.speed - (item.speed - next);
                started = true;
            } else {
                left = item.qty;
                end += all;
            }
            rows.push({ label: item.label, left: left, next: next, end: end });
        });

        // Units owned, higher on the page: the count at page load plus the units delivered since.
        document.querySelectorAll('[data-unit-count]').forEach(function (count) {
            var owned = Number(count.dataset.base) + (built[count.dataset.unitCount] || 0);
            count.textContent = ' (' + count.dataset.label + ': ' + number(owned) + ')';
            count.hidden = owned === 0;
        });

        body.textContent = '';
        rows.forEach(function (row, index) {
            var line = document.createElement('tr');
            line.append(cell('th', index + 1), cell('td', row.label, 'l'), cell('th', number(row.left)),
                cell('th', row.next === null ? '-' : duration(row.next)), cell('th', at(row.end)));
            body.append(line);
        });
        if (rows.length === 0) {
            // Everything is built: show it and reload the page for the new numbers.
            var done = document.createElement('tr');
            var text = cell('th', {{{completed_json}}});
            text.colSpan = 5;
            done.append(text);
            body.append(done);
            total.textContent = duration(0);
            totalEnd.textContent = '-';
            window.setTimeout(function () { window.location.reload(); }, 2000);
            return;
        }
        total.textContent = duration(end);
        totalEnd.textContent = at(end);
        window.setTimeout(refresh, 1000);
    }
    refresh();
})();
</script>
