// ---------- Court Booking ----------
var slotForm = document.getElementById('slotForm');
if (slotForm) {
    var slots = Array.from(slotForm.querySelectorAll('.slot-pill.open'));
    var summary = document.getElementById('slotSummary');
    var bookBtn = document.getElementById('bookBtn');
    var rate = parseFloat(summary.dataset.rate);
    var selected = [];

    function formatTime(t) {
        var h = parseInt(t.substring(0, 2), 10);
        var ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        return h + ':00 ' + ampm;
    }

    function refresh() {
        slots.forEach(function (s) {
            s.classList.toggle('selected', selected.includes(s));
        });

        if (selected.length === 0) {
            summary.textContent = 'Select an open time. Select the next hours to book longer.';
            if (bookBtn) bookBtn.disabled = true;
            return;
        }

        selected.sort(function (a, b) {
            return a.dataset.start.localeCompare(b.dataset.start);
        });
        var start = selected[0].dataset.start;
        var end = selected[selected.length - 1].dataset.end;
        var total = rate * selected.length;

        document.getElementById('startInput').value = start;
        document.getElementById('endInput').value = end;
        summary.innerHTML = '<strong>' + formatTime(start) + ' - ' + formatTime(end) + '</strong> (' +
            selected.length + ' hr) &middot; Total <strong>&#8369;' +
            total.toLocaleString('en-PH', { minimumFractionDigits: 2 }) + '</strong>';
        if (bookBtn) bookBtn.disabled = false;
    }

    slots.forEach(function (slot) {
        slot.addEventListener('click', function () {
            if (selected.includes(slot)) {
                selected = [];
            } else if (selected.length === 0) {
                selected = [slot];
            } else {
                var first = selected[0].dataset.start;
                var last = selected[selected.length - 1].dataset.end;
                if (slot.dataset.end === first || slot.dataset.start === last) {
                    selected.push(slot);
                } else {
                    selected = [slot];
                }
            }
            refresh();
        });
    });
}

// ---------- Open Play Total ----------
var slotCount = document.getElementById('slotCount');
if (slotCount) {
    slotCount.addEventListener('input', function () {
        var n = Math.max(1, parseInt(slotCount.value, 10) || 1);
        var total = n * parseFloat(slotCount.dataset.price);
        document.getElementById('slotTotal').textContent =
            '₱' + total.toLocaleString('en-PH', { minimumFractionDigits: 2 });
    });
}

// ---------- Avatar Preview ----------
var avatarInput = document.getElementById('avatarInput');
if (avatarInput) {
    avatarInput.addEventListener('change', function () {
        if (avatarInput.files[0]) {
            document.getElementById('avatarPreview').src = URL.createObjectURL(avatarInput.files[0]);
        }
    });
}
