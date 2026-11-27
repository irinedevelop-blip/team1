<?php
/**
 * Plugin Name: CC — Restore Topbar Icons
 * Description: Возвращает иконки корзины (cc-topbar__cart) и мобильного меню (cc-mobile-menu), если тема на сервере не печатает их SVG. Не требует правок темы.
 * Version: 1.0.0
 */

defined('ABSPATH') || exit;

add_action(
    'wp_footer',
    static function (): void {
        if (is_admin()) {
            return;
        }
        ?>
        <script id="cc-restore-icons">
        (function () {
            var icons = {
                cart: '<svg class="cc-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M3 4h2l2.4 10.4a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L21 7H6"/></svg>',
                menu: '<svg class="cc-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>'
            };

            function inject(selector, svg) {
                var host = document.querySelector(selector);

                if (!host || host.querySelector('svg')) {
                    return;
                }

                host.insertAdjacentHTML('afterbegin', svg);
            }

            inject('.cc-topbar__cart', icons.cart);
            inject('.cc-mobile-menu', icons.menu);
        })();
        </script>
        <?php
    },
    99
);
