// Shop page filters.
// Everything works without JavaScript (the "Show Products" button sends
// the form). This file only makes it quicker to use.

document.addEventListener('DOMContentLoaded', function () {

    var autoSelects = document.querySelectorAll('.js-auto-submit');

    autoSelects.forEach(function (select) {
        select.addEventListener('change', function () {
            select.form.requestSubmit();
        });
    });

    var filterForms = document.querySelectorAll('#shop-filters, .shop-sort');

    filterForms.forEach(function (form) {
        form.addEventListener('submit', function () {
            form.querySelectorAll('input, select').forEach(function (field) {
                if (field.value === '' || (field.name === 'sort' && field.value === 'newest')) {
                    field.disabled = true;
                }
            });
        });
    });

    var filterBox = document.querySelector('.filter-box');

    if (filterBox && window.matchMedia('(max-width: 800px)').matches) {
        filterBox.open = false;
    }
});
