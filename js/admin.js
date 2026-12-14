
document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('[data-auto-submit]').forEach(function (field) {
        field.addEventListener('change', function () { field.form.submit(); });
    });

    const staffMenu = document.querySelector('.admin-nav-disclosure');
    if (staffMenu) {
        const narrowScreen = window.matchMedia('(max-width: 800px)');
        const updateStaffMenu = () => { staffMenu.open = !narrowScreen.matches; };
        updateStaffMenu();
        narrowScreen.addEventListener('change', updateStaffMenu);
    }


    var imageInput   = document.getElementById('product_image');
    var imagePreview = document.getElementById('image-preview');
    const libraryImage = document.getElementById('library_image');
    const libraryPreview = document.getElementById('library-image-preview');
    if (libraryImage && libraryPreview) {
        const showLibraryPreview = () => {
            const photo = libraryImage.selectedOptions[0]?.dataset.preview;
            libraryPreview.hidden = !photo;
            if (photo) libraryPreview.src = photo;
        };
        libraryImage.addEventListener('change', showLibraryPreview);
        showLibraryPreview();
    }

    if (imageInput && imagePreview) {
        imageInput.addEventListener('change', function () {
            var file = imageInput.files[0];
            if (!file) {
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                window.alert('This image is larger than 2 MB. Please choose a smaller one.');
                imageInput.value = '';
                return;
            }
            imagePreview.src = URL.createObjectURL(file);
            imagePreview.hidden = false;
        });
    }

    var serviceBox = document.getElementById('is_service');

    if (serviceBox) {
        var stockFields = document.querySelectorAll('.js-stock-fields');

        serviceBox.addEventListener('change', function () {
            stockFields.forEach(function (field) {
                field.hidden = serviceBox.checked;
            });
        });
    }

    var saleForm = document.getElementById('sale-form');

    if (saleForm) {
        var cedis = function (amount) {
            return 'GH₵ ' + amount.toLocaleString('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };

        var updateSaleTotal = function () {
            var total = 0;
            saleForm.querySelectorAll('.js-sale-line').forEach(function (row) {
                var product = row.querySelector('.js-product');
                var chosen  = product.options[product.selectedIndex];
                var qty     = parseInt(row.querySelector('.js-qty-sale').value, 10) || 0;
                var cell    = row.querySelector('.js-line-total');

                if (product.value === '0') {
                    cell.textContent = '-';
                    return;
                }
                var each = parseFloat(chosen.dataset.price) || 0;
                if (chosen.dataset.lenses === '1') {
                    row.querySelectorAll('.js-lens').forEach(function (lens) {
                        each += parseFloat(lens.options[lens.selectedIndex].dataset.price) || 0;
                    });
                }
                cell.textContent = cedis(each * qty);
                total += each * qty;
            });
            saleForm.querySelector('.js-sale-total').textContent = cedis(total);
        };

        saleForm.addEventListener('change', updateSaleTotal);
        saleForm.addEventListener('input', updateSaleTotal);
        updateSaleTotal();
    }

    var reasonSelect = document.getElementById('reason');
    var directionBox = document.querySelector('.js-direction');

    if (reasonSelect && directionBox) {
        reasonSelect.addEventListener('change', function () {
            var isAdjustment = reasonSelect.value === 'Adjustment';
            directionBox.hidden = !isAdjustment;

            if (!isAdjustment) {
                document.getElementById('direction').value = 'in';
            }
        });
    }
});
