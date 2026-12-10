(function () {
    'use strict';
    var button = document.querySelector('.menu-toggle');
    var nav = document.querySelector('.primary-navigation');
    if (!button || !nav) return;
    button.addEventListener('click', function () {
        var open = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!open));
        nav.classList.toggle('is-open', !open);
    });
    nav.addEventListener('click', function (event) {
        if (event.target.closest('a')) {
            button.setAttribute('aria-expanded', 'false');
            nav.classList.remove('is-open');
        }
    });
})();
