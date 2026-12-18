(function() {

    if(window.winsoftHeroCarouselLoaded) return;

    window.winsoftHeroCarouselLoaded = true;

    function init() {

        document.querySelectorAll('[data-ws-hero]').forEach(carousel => {

            // Keep Page Builder editing and Draft Preview separate

            if(carousel.closest('.section-preview, #previewModalBody')) {
                return;
            }

            const count = Number(carousel.dataset.count);

            if(count < 2 || carousel.classList.contains('is-enhanced')) {
                return;
            }

            const track =
                carousel.querySelector('.ws-hero-track');

            const dots = Array.from(
                carousel.querySelectorAll('[data-hero-index]')
            );

            const toggle =
                carousel.querySelector('[data-hero-action="toggle"]');

            const interval = Math.max(
                3000,
                Math.min(
                    Number(carousel.dataset.interval) || 5000,
                    15000
                )
            );

            const motion =
                window.matchMedia('(prefers-reduced-motion: reduce)');

            let index = 0;
            let timer = null;
            let finishTimer = null;

            let moving = false;
            let hovering = false;
            let focused = false;

            let playing =
                carousel.dataset.autoplay === '1' &&
                !motion.matches;

            // Change slide position

            function position(i, instant = false) {

                track.classList.toggle(
                    'ws-no-transition',
                    instant
                );

                track.style.transform =
                    'translate3d(' + (-i * 100) + '%,0,0)';

                if(instant) {

                    void track.offsetWidth;

                    track.classList.remove('ws-no-transition');
                }
            }

            // Update pagination dots

            function updateDots() {

                dots.forEach((dot, i) => {

                    if(i === index) {

                        dot.setAttribute('aria-current', 'true');

                    } else {

                        dot.removeAttribute('aria-current');
                    }
                });
            }

            // Update autoplay button

            function updateToggle() {

                if(!toggle) return;

                toggle.setAttribute(
                    'aria-label',
                    playing ? 'Pause slideshow' : 'Play slideshow'
                );

                toggle.querySelector('span').textContent =
                    playing ? 'Ⅱ' : '▶';
            }

            // Schedule automatic playback

            function schedule() {

                clearTimeout(timer);

                if(
                    playing &&
                    !hovering &&
                    !focused &&
                    !document.hidden &&
                    !moving
                ) {
                    timer = setTimeout(
                        () => show(index + 1),
                        interval
                    );
                }
            }

            // Complete slide transition

            function finish() {

                if(!moving) return;

                clearTimeout(finishTimer);

                moving = false;

                position(index, true);

                schedule();
            }

            // Display selected slide

            function show(target) {

                if(moving) finish();

                clearTimeout(timer);

                const next = (target + count) % count;

                if(next === index) {

                    schedule();

                    return;
                }

                if(motion.matches || target < 0) {

                    index = next;

                    position(index, true);

                    updateDots();

                    schedule();

                    return;
                }

                const display =
                    target === count ? count : next;

                index = next;

                updateDots();

                moving = true;

                position(display);

                finishTimer = setTimeout(finish, 500);
            }

            // Initialize carousel

            carousel.classList.add('is-enhanced');

            position(0, true);

            updateDots();

            updateToggle();

            track.addEventListener('transitionend', event => {

                if(
                    event.target === track &&
                    event.propertyName === 'transform'
                ) {
                    finish();
                }
            });

            // Previous and next buttons

            carousel.querySelector('[data-hero-action="prev"]')
                .addEventListener('click', () => {

                    show(index - 1);
                });

            carousel.querySelector('[data-hero-action="next"]')
                .addEventListener('click', () => {

                    show(index + 1);
                });

            // Pagination navigation

            dots.forEach((dot, i) => {

                dot.addEventListener('click', () => {

                    show(i);
                });
            });

            // Pause and play

            if(toggle) {

                toggle.addEventListener('click', () => {

                    playing = !playing;

                    updateToggle();

                    schedule();
                });
            }

            // Pause when mouse enters carousel

            carousel.addEventListener('mouseenter', () => {

                hovering = true;

                schedule();
            });

            carousel.addEventListener('mouseleave', () => {

                hovering = false;

                schedule();
            });

            // Pause during keyboard interaction

            carousel.addEventListener('focusin', () => {

                focused = true;

                schedule();
            });

            carousel.addEventListener('focusout', event => {

                if(!carousel.contains(event.relatedTarget)) {

                    focused = false;

                    schedule();
                }
            });

            // Pause when browser tab is not active

            document.addEventListener(
                'visibilitychange',
                schedule
            );

            // Respect reduced-motion accessibility settings

            motion.addEventListener('change', event => {

                if(event.matches) {

                    playing = false;

                    updateToggle();

                    if(moving) finish();
                }

                schedule();
            });

            schedule();

        });
    }

    if(document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            init,
            {once: true}
        );

    } else {

        init();
    }

})();