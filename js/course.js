document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('course_form');
    if (!form) {
        return;
    }
    var boxes = form.querySelectorAll('input.course_box:not(:disabled)');
    if (boxes.length == 0) {
        return;
    }
    var max = parseFloat(form.getAttribute('data-max'));
    var min = parseFloat(form.getAttribute('data-min'));
    var warning = document.getElementById('live_warning');
    var totalBox = document.getElementById('live_total');

    function update() {
        var total = 0;
        var slots = {};
        var messages = [];
        for (var i = 0; i < boxes.length; i++) {
            if (!boxes[i].checked) {
                continue;
            }
            var code = boxes[i].getAttribute('data-code');
            var key = boxes[i].getAttribute('data-day') + ' ' + boxes[i].getAttribute('data-slot');
            total += parseFloat(boxes[i].getAttribute('data-credits'));
            if (slots[key]) {
                messages.push('Time clash: ' + slots[key] + ' and ' + code + ' (' + key + ')');
            } else {
                slots[key] = code;
            }
        }
        totalBox.textContent = total.toFixed(1);
        if (total > max) {
            messages.push('Credits are more than the limit of ' + max);
        }
        if (total < min) {
            messages.push('Credits are less than the minimum of ' + min);
        }
        warning.textContent = messages.join(' | ');
        warning.style.display = messages.length > 0 ? 'block' : 'none';
    }

    for (var j = 0; j < boxes.length; j++) {
        boxes[j].addEventListener('change', update);
    }
    update();
});
