<script nonce="{{csp_nonce}}">
function startBuildCountdown(seconds) {
    var end = Date.now() + seconds * 1000;
    function pad(value) { return value < 10 ? '0' + value : '' + value; }
    function tick() {
        var label = document.getElementById('blc-time');
        if (!label) { return; }
        var left = Math.round((end - Date.now()) / 1000);
        if (left <= 0) {
            var cancel = document.getElementById('blc-cancel');
            if (cancel) { cancel.hidden = true; }
        }
        if (left < 0) {
            label.innerHTML = {{{done}}};
            window.setTimeout(function () { document.location.href = {{{page}}}; }, 2000);
            return;
        }
        label.textContent = Math.floor(left / 3600) + ':' + pad(Math.floor(left / 60) % 60) + ':' + pad(left % 60);
        window.setTimeout(tick, 1000);
    }
    tick();
}
</script>
