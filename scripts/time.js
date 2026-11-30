// Live clock of the overview page. The sentence comes from the data-template
// attribute ("%s" is replaced by the date, then by the time).
function updateClock() {
    var clock = document.getElementById('clock');
    if (!clock) {
        return;
    }
    var now = new Date();
    var pad = function (value) { return (value < 10 ? '0' : '') + value; };
    var date = pad(now.getDate()) + '/' + pad(now.getMonth() + 1) + '/' + now.getFullYear();
    var time = pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
    var template = clock.getAttribute('data-template') || '%s %s';
    clock.textContent = template.replace('%s', date).replace('%s', time);
    setTimeout(updateClock, 1000);
}
window.addEventListener('load', updateClock);
