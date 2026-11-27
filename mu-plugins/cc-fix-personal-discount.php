<?php
/**
 * Plugin Name: CC — Поиск и снятие персональной скидки 8%
 * Description: Находит цены распродажи, совпадающие с персональной скидкой, и убирает их; блокирует вывод зачёркнутых цен, если товар в БД не распродан.
 * Version: 1.0.0
 */

defined('ABSPATH') || exit;

add_action(
    'plugins_loaded',
    static function (): void {
        if (!class_exists('WooCommerce')) {
            return;
        }

        /*
         * 1. Экранный фильтр: если в базе товар НЕ распродан,
         *    но HTML цены содержит зачёркивание — рисуем
         *    обычную цену. Так гасится любой сторонний код
         *    (тема, сниппет), рисующий персональную скидку.
         */
        add_filter(
            'woocommerce_get_price_html',
            'cc_fpd_clean_price_html',
            999999,
            2
        );
    },
    20
);

function cc_fpd_clean_price_html(string $html, $product): string
{
    if (
        !$product instanceof WC_Product ||
        (is_admin() && !wp_doing_ajax()) ||
        '' === $html ||
        false === strpos($html, '<del')
    ) {
        return $html;
    }

    /*
     * Товар действительно распродан по данным базы —
     * это легитимная распродажа, не трогаем.
     */
    if ($product->is_on_sale()) {
        return $html;
    }

    if ($product->is_type('variable')) {
        $has_sale_variation = false;

        foreach ($product->get_children() as $variation_id) {
            $variation = wc_get_product($variation_id);

            if ($variation && $variation->is_on_sale()) {
                $has_sale_variation = true;
                break;
            }
        }

        if ($has_sale_variation) {
            return $html;
        }

        /*
         * Собираем диапазон регулярных цен вариаций.
         */
        $prices = $product->get_variation_prices(true);

        if (empty($prices['regular_price'])) {
            return $html;
        }

        $regulars = array_map('wc_format_decimal', array_map('floatval', $prices['regular_price']));

        $min = min($regulars);
        $max = max($regulars);

        if ($min === $max) {
            return wc_price(
                wc_get_price_to_display(
                    $product,
                    ['price' => $min]
                )
            );
        }

        return wc_format_price_range(
            wc_get_price_to_display($product, ['price' => $min]),
            wc_get_price_to_display($product, ['price' => $max])
        );
    }

    if ($product->is_type('grouped')) {
        return $html;
    }

    $regular = (float) $product->get_regular_price('edit');

    if ($regular <= 0) {
        return $html;
    }

    return wc_price(
        wc_get_price_to_display(
            $product,
            ['price' => $regular]
        )
    );
}

/*
 * 2. Инструменты → «Скидка 8%»: диагностика и очистка БД.
 */
add_action(
    'admin_menu',
    static function (): void {
        add_management_page(
            'Скидка 8%',
            'Скидка 8%',
            'manage_options',
            'cc-fix-personal-discount',
            'cc_fpd_render_page'
        );
    }
);

function cc_fpd_target_percent(): float
{
    $value = isset($_GET['cc_percent'])
        ? (float) str_replace(',', '.', wp_unslash($_GET['cc_percent']))
        : 8.0;

    return min(100, max(0, $value));
}

/**
 * Все товары и вариации, чья цена распродажи совпадает
 * с целевым процентом (допуск ±0,6 п.п.).
 */
function cc_fpd_matches(): array
{
    global $wpdb;

    $target = cc_fpd_target_percent();
    $result = [];

    $rows = $wpdb->get_results(
        "SELECT p.ID, p.post_title, p.post_type, p.post_parent,
                pmr.meta_value AS regular, pms.meta_value AS sale
         FROM {$wpdb->posts} AS p
         INNER JOIN {$wpdb->postmeta} AS pmr
                 ON pmr.post_id = p.ID AND pmr.meta_key = '_regular_price'
         INNER JOIN {$wpdb->postmeta} AS pms
                 ON pms.post_id = p.ID AND pms.meta_key = '_sale_price'
         WHERE p.post_type IN ('product', 'product_variation')
           AND p.post_status IN ('publish', 'private', 'draft', 'pending')
           AND pms.meta_value <> ''
           AND pms.meta_value > 0
           AND pmr.meta_value > 0"
    );

    foreach ((array) $rows as $row) {
        $regular = (float) $row->regular;
        $sale    = (float) $row->sale;

        if ($regular <= 0 || $sale <= 0 || $sale >= $regular) {
            continue;
        }

        $percent = (1 - $sale / $regular) * 100;

        if (abs($percent - $target) > 0.6) {
            continue;
        }

        $row->percent = $percent;
        $result[]     = $row;
    }

    return $result;
}

function cc_fpd_title($row): string
{
    $title = $row->post_title;

    if (
        $row->post_type === 'product_variation' &&
        $row->post_parent
    ) {
        $parent = get_the_title($row->post_parent);
        $attrs  = wc_get_product_variation_attributes($row->ID);

        $title = $parent . ' — ' . (
            $attrs
                ? wc_format_attributes($attrs)
                : 'вариация #' . $row->ID
        );
    }

    return (string) $title;
}

function cc_fpd_clear(array $ids): int
{
    $cleared = 0;

    foreach ($ids as $id) {
        $product = wc_get_product(absint($id));

        if (!$product instanceof WC_Product) {
            continue;
        }

        try {
            $regular = (float) $product->get_regular_price('edit');

            $product->set_sale_price('');
            $product->set_date_on_sale_from(null);
            $product->set_date_on_sale_to(null);

            if ($regular > 0) {
                $product->set_price($regular);
            }

            $product->save();

            wc_delete_product_transients($product->get_id());

            if ($product->is_type('variable')) {
                foreach ($product->get_children() as $child_id) {
                    wc_delete_product_transients($child_id);
                }
            }

            $cleared++;
        } catch (Throwable $e) {
            continue;
        }
    }

    if (class_exists('WC_Cache_Helper')) {
        WC_Cache_Helper::get_transient_version('product', true);
    }

    return $cleared;
}

function cc_fpd_render_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $notice  = '';
    $cleared = 0;

    if (
        isset($_POST['cc_fpd_clear'])
        && check_admin_referer('cc_fpd_clear_action')
    ) {
        $ids     = isset($_POST['cc_fpd_ids'])
            ? array_map('absint', (array) $_POST['cc_fpd_ids'])
            : [];
        $cleared = cc_fpd_clear($ids);
        $notice  = sprintf(
            'Очищены цены распродажи у товаров: %d шт.',
            $cleared
        );
    }

    $percent = cc_fpd_target_percent();
    $matches = cc_fpd_matches();
    ?>
    <div class="wrap">
        <h1>Поиск персональной скидки</h1>

        <?php if ($notice) : ?>
            <div class="notice notice-success is-dismissible">
                <p><?php echo esc_html($notice); ?></p>
            </div>
        <?php endif; ?>

        <p>
            Ниже — товары, у которых цена распродажи отличается
            от регулярной примерно на
            <strong><?php echo esc_html($percent); ?>%</strong>
            (допуск ±0,6 п.п.). Именно так выглядит «персональная
            скидка», записанная в базу: WooCommerce показывает её
            как обычную распродажу с зачёркнутой ценой.
        </p>

        <form method="get">
            <input type="hidden" name="page" value="cc-fix-personal-discount">
            <label>
                Проверить процент:
                <input type="number" name="cc_percent"
                    value="<?php echo esc_attr($percent); ?>"
                    step="0.5" min="0" max="100" style="width:90px">
            </label>
            <button class="button">Обновить</button>
        </form>

        <?php if (empty($matches)) : ?>
            <p style="margin-top:16px;padding:14px;background:#e9f7f0;border-radius:6px">
                Совпадений в базе нет — зачёркнутые цены рисует код
                темы или сниппета. Экранный фильтр этого плагина уже
                гасит такой вывод; чтобы убрать источник, пришлите
                <code>functions.php</code> темы.
            </p>
        <?php else : ?>
            <form method="post" style="margin-top:16px">
                <?php wp_nonce_field('cc_fpd_clear_action'); ?>

                <table class="widefat striped">
                    <thead>
                        <tr>
                            <td class="check-column">
                                <input type="checkbox"
                                    onclick="jQuery('input[name^=cc_fpd_ids]').prop('checked', this.checked)">
                            </td>
                            <th>Товар</th>
                            <th>ID</th>
                            <th>Регулярная</th>
                            <th>Распродажа</th>
                            <th>Скидка</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matches as $row) : ?>
                            <tr>
                                <th scope="row">
                                    <input type="checkbox"
                                        name="cc_fpd_ids[]"
                                        value="<?php echo esc_attr($row->ID); ?>">
                                </th>
                                <td><?php echo esc_html(cc_fpd_title($row)); ?></td>
                                <td><?php echo esc_html($row->ID); ?></td>
                                <td><?php echo esc_html($row->regular); ?></td>
                                <td><?php echo esc_html($row->sale); ?></td>
                                <td><?php echo esc_html(
                                    round($row->percent, 2)
                                ); ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <p style="margin-top:14px">
                    <button class="button button-primary"
                        name="cc_fpd_clear" value="1"
                        onclick="return confirm('Убрать цену распродажи у отмеченных товаров?')">
                        Убрать цены распродажи
                    </button>
                </p>
            </form>
        <?php endif; ?>
    </div>
    <?php
}
