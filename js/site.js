// Header menu: mobile menu button and dropdown menus.

document.addEventListener('DOMContentLoaded', function () {

    // ---------- Mobile menu button ----------
    var menuButton = document.querySelector('.menu-toggle');
    var nav = document.getElementById('main-nav');

    if (menuButton && nav) {
        menuButton.addEventListener('click', function () {
            var isOpen = nav.classList.toggle('open');
            menuButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            menuButton.querySelector('.material-symbols-outlined').textContent = isOpen ? 'close' : 'menu';
        });
    }

    // ---------- Dropdown menus ----------
    // On a computer they open when you hover, and also when you click.
    // On a phone you tap to open and close them.
    var dropdowns = document.querySelectorAll('.dropdown');

    function closeAll(except) {
        dropdowns.forEach(function (item) {
            if (item !== except) {
                item.classList.remove('open');
                item.querySelector('.dropdown-toggle').setAttribute('aria-expanded', 'false');
            }
        });
    }

    dropdowns.forEach(function (item) {
        var toggle = item.querySelector('.dropdown-toggle');

        toggle.addEventListener('click', function (event) {
            event.stopPropagation();
            closeAll(item);
            var isOpen = item.classList.toggle('open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    });

    // Clicking anywhere else closes the open dropdown
    document.addEventListener('click', function () {
        closeAll(null);
    });

    // ---------- Keyboard use of the dropdowns (accessibility) ----------
    //  Down arrow on a menu button : open it and go to the first link
    //  Up / Down arrows in a menu  : move between its links
    //  Escape                      : close it and go back to its button
    //  Tab out of a menu           : close it
    dropdowns.forEach(function (item) {
        var toggle = item.querySelector('.dropdown-toggle');
        var links  = function () { return Array.prototype.slice.call(item.querySelectorAll('.dropdown-menu a, .dropdown-menu button')); };

        toggle.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                event.stopPropagation(); // handled here; the menu's own arrow keys must not move on again
                closeAll(item);
                item.classList.add('open');
                toggle.setAttribute('aria-expanded', 'true');
                if (links()[0]) { links()[0].focus(); }
            }
        });

        item.addEventListener('keydown', function (event) {
            var list  = links();
            var index = list.indexOf(document.activeElement);
            if (event.key === 'ArrowDown' && index > -1) {
                event.preventDefault();
                list[(index + 1) % list.length].focus();
            } else if (event.key === 'ArrowUp' && index > -1) {
                event.preventDefault();
                list[(index - 1 + list.length) % list.length].focus();
            } else if (event.key === 'Escape') {
                item.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.focus();
            }
        });

        // Leaving the menu with Tab closes it
        item.addEventListener('focusout', function (event) {
            if (!item.contains(event.relatedTarget)) {
                item.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    });

    // The Escape key closes any open dropdown
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeAll(null);
        }
    });
});