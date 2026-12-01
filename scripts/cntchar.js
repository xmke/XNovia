/*
 * Character counter of the message forms: cntchar(max) keeps the "text" field of the
 * first form under max characters and shows its length in #cntChars.
 */
window.cntchar = (max) => {
    const field = document.forms[0]?.elements.namedItem('text');
    if (!(field instanceof HTMLTextAreaElement || field instanceof HTMLInputElement)) {
        return;
    }
    if (field.value.length > max) {
        field.value = field.value.slice(0, max);
    }
    const counter = document.getElementById('cntChars');
    if (counter !== null) {
        counter.textContent = String(field.value.length);
    }
};
