// "Order with Prescription" form (views/prescription_order.php):
//  - shows only the boxes for the chosen way of giving the prescription
//  - adds up the frame and lens prices as the customer chooses
// This is only a preview. The real price is worked out again on the server.

document.addEventListener('DOMContentLoaded', function () {

    var form = document.getElementById('rx-form');
    if (!form) {
        return;
    }

    // ---------- Show the saved list or the upload box ----------
    var savedBox  = form.querySelector('.js-rx-saved');
    var uploadBox = form.querySelector('.js-rx-upload');

    function showChosenPrescriptionBox() {
        var chosen = form.querySelector('.js-rx-choice:checked');
        var value  = chosen ? chosen.value : '';
        if (savedBox) {
            savedBox.hidden = value !== 'saved';
        }
        uploadBox.hidden = value !== 'upload';
    }

    form.querySelectorAll('.js-rx-choice').forEach(function (radio) {
        radio.addEventListener('change', showChosenPrescriptionBox);
    });
    showChosenPrescriptionBox();

    // ---------- Price preview ----------
    var framePrice = parseFloat(form.dataset.framePrice) || 0;

    // Same format as money() in core.php: GH₵ 1,250.00
    function money(amount) {
        return 'GH₵ ' + amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function updatePrice() {
        var lens    = form.querySelector('input[name="lens_type_id"]:checked');
        var coating = form.querySelector('input[name="lens_coating_id"]:checked');

        if (!lens) {
            form.querySelector('.js-lens-price').textContent = 'Choose above';
            form.querySelector('.js-lens-name').textContent = '';
            form.querySelector('.js-total').textContent = money(framePrice);
            return;
        }

        var lensPrice = parseFloat(lens.dataset.price) || 0;
        var name = lens.dataset.name;
        if (coating && coating.value !== '0') {
            lensPrice += parseFloat(coating.dataset.price) || 0;
            name += ' + ' + coating.dataset.name;
        }

        form.querySelector('.js-lens-name').textContent = '(' + name + ')';
        form.querySelector('.js-lens-price').textContent = money(lensPrice);
        form.querySelector('.js-total').textContent = money(framePrice + lensPrice);
    }

    form.querySelectorAll('input[name="lens_type_id"], input[name="lens_coating_id"]').forEach(function (radio) {
        radio.addEventListener('change', updatePrice);
    });
    updatePrice();

    // ---------- Stop a double click adding the pair twice ----------
    form.addEventListener('submit', function () {
        form.querySelector('button[type="submit"]').disabled = true;
    });
});
