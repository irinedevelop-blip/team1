<?php
/**
 * Plugin Name: CC — Kill Personal Discount (overlay)
 * Description: Гасит персональную скидку ~8% поверх любых плагинов и темы: снимает скидочные фильтры CSSCable_B2B_Core, скрывает записи распродажи, совпадающие с целевым процентом, и чистит HTML цен. Инструменты → «Скидка ~8%» — поиск и очистка базы.
 * Version: 2.0.0
 */

defined('ABSPATH') || exit;

const CC_KPD_PERCENT   = 8.0; // целевой процент скидки
const CC_KPD_TOLERANCE = 0.6; // допуск ± процентных пунктов

function cc_kpd_frontend(): bool
{
    return !is_admin() || wp_doing_ajax();
}

function cc_kpd_is_target(float $regular, float $sale): bool
{
    if ($regular <= 0 || $sale <= 0 || $sale >= $regular) {
        return false;
    }

    $percent = (1 - $sale / $regular) * 100;

    return abs($percent - CC_KPD_PERCENT) <= CC_KPD_TOLERANCE;
}

/*
 * 1. Снимаем скидочные фильтры Core-плагина,
 *    даже если на сервере ещё старая версия файла.
 */
add_action('plugins_loaded', 'cc_kpd_remove_core_filters', 100);
add_action('init', 'cc_kpd_remove_core_filters', 5);
add_action('woocommerce_init', 'cc_kpd_remove_core_filters', 5);

function cc_kpd_remove_core_filters(): void
{
    if (!class_exists('CSSCable_B2B_Core')) {
        return;
    }

    $hooks = [
        'woocommerce_product_get_price',
        'woocommerce_product_variation_get_price',
        'woocommerce_variation_prices_price',
        'woocommerce_variation_prices_sale_price',
        'woocommerce_get_variation_prices_hash',
        'woocommerce_get_price_html',
    ];

    $methods = [
        'filter_product_price',
        'variation_prices_hash',
        'personal_price_html',
    ];

    foreach ($hooks as $hook) {
        foreach ($methods as $method) {
            foreach ([10, 20, 30] as $priority) {
                remove_filter(
                    $hook,
                    [CSSCable_B2B_Core::instance(), $method],
                    $priority
                );
            }
        }
    }

    /*
     * Контрольный проход: снимаем любые колбэки класса,
     * которые не попали в список выше.
     */
    global $wp_filter;

    foreach ($wp_filter as $hook => $storage) {
        foreach ($storage->callbacks as $priority => $callbacks) {
            foreach ($callbacks as $callback) {
                if (
                    empty($callback['function']) ||
                    !is_array($callback['function']) ||
                    !is_object($callback['function'][0]) ||
                    get_class($callback['function'][0]) !== 'CSSCable_B2B_Core'
                ) {
                    continue;
                }

                $method = $callback['function'][1];

                if (in_array($method, $methods, true)) {
                    remove_filter(
                        $hook,
                        $callback['function'],
                        $priority
                    );
                }
            }
        }
    }
}

/*
 * 2. Прячем записи распродажи, совпадающие с целевым процентом:
 *    цена HTML, корзина и расчёт «on sale» возвращаются к базе.
 */
add_filter(
    'woocommerce_product_get_sale_price',
    'cc_kpd_blank_sale',
    999999,
    2
);

add_filter(
    'woocommerce_product_variation_get_sale_price',
    'cc_kpd_blank_sale',
    999999,
    2
);

function cc_kpd_blank_sale($sale, $product)
{
    if (
        !cc_kpd_frontend() ||
        !$product instanceof WC_Product ||
        $sale === '' ||
        $sale === null
    ) {
        return $sale;
    }

    $regular = (float) $product->get_regular_price('edit');

    if (cc_kpd_is_target($regular, (float) $sale)) {
        return '';
    }

    return $sale;
}

add_filter(
    'woocommerce_variation_prices_sale_price',
    'cc_kpd_blank_variation_sale',
    999999,
    2
);

function cc_kpd_blank_variation_sale(array $sales, $product): array
{
    if (!cc_kpd_frontend()) {
        return $sales;
    }

    foreach ($sales as $variation_id => $sale) {
        if ($sale === '' || $sale === null) {
            continue;
        }

        $regular = (float) get_post_meta(
            $variation_id,
            '_regular_price',
            true
        );

        if (cc_kpd_is_target($regular, (float) $sale)) {
            unset($sales[$variation_id]);
        }
    }

    return $sales;
}

add_filter(
    'woocommerce_get_variation_prices_hash',
    'cc_kpd_variation_prices_hash',
    999999
);

function cc_kpd_variation_prices_hash(array $hash): array
{
    if (cc_kpd_frontend()) {
        $hash['cc_kpd_kill'] = CC_KPD_PERCENT;
    }

    return $hash;
}

add_filter(
    'woocommerce_product_is_on_sale',
    'cc_kpd_force_not_on_sale',
    999999,
    2
);

function cc_kpd_force_not_on_sale(bool $on_sale, $product): bool
{
    if (
        !cc_kpd_frontend() ||
        !$on_sale ||
        !$product instanceof WC_Product ||
        $product->is_type('variable')
    ) {
        return $on_sale;
    }

    $sale_raw = (float) get_post_meta(
        $product->get_id(),
        '_sale_price',
        true
    );

    $regular_raw = (float) get_post_meta(
        $product->get_id(),
        '_regular_price',
        true
    );

    if (cc_kpd_is_target($regular_raw, $sale_raw)) {
        return false;
    }

    return $on_sale;
}

add_filter(
    'woocommerce_product_get_price',
    'cc_kpd_restore_price',
    999999,
    2
);

add_filter(
    'woocommerce_product_variation_get_price',
    'cc_kpd_restore_price',
    999999,
    2
);

function cc_kpd_restore_price($price, $product)
{
    if (
        !cc_kpd_frontend() ||
        !$product instanceof WC_Product ||
        $price === '' ||
        $price === null
    ) {
        return $price;
    }

    $regular = (float) $product->get_regular_price('edit');

    if (cc_kpd_is_target($regular, (float) $price)) {
        return $regular > 0 ? $regular : $price;
    }

    return $price;
}

/*
 * 3. Финальная чистка HTML: если по данным базы распродажи нет,
 *    зачёркивания в цене быть не должно (след чужого кода).
 */
add_filter(
    'woocommerce_get_price_html',
    'cc_kpd_clean_price_html',
    999998,
    2
);

function cc_kpd_clean_price_html(string $html, $product): string
{
    if (
        !$product instanceof WC_Product ||
        !cc_kpd_frontend() ||
        '' === $html ||
        false === strpos($html, '<del')
    ) {
        return $html;
    }

    if ($product->is_on_sale()) {
        return $html;
    }

    if ($product->is_type('variable')) {
        $prices = $product->get_variation_prices(true);

        if (empty($prices['regular_price'])) {
            return $html;
        }

        $regulars = array_map(
            'floatval',
            $prices['regular_price']
        );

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
 * 4. Инструменты → «Скидка ~8%»: поиск в базе
 *    и очистка цен распродажи, совпадающих с процентом.
 */
add_action(
    'admin_menu',
    static function (): void {
        add_management_page(
            'Скидка ~8%',
            'Скидка ~8%',
            'manage_options',
            'cc-kill-personal-discount',
            'cc_kpd_render_page'
        );
    }
);

function cc_kpd_scan_percent(): float
{
    $value = isset($_GET['cc_percent'])
        ? (float) str_replace(',', '.', wp_unslash($_GET['cc_percent']))
        : CC_KPD_PERCENT;

    return min(100, max(0, $value));
}

function cc_kpd_matches(float $target): array
{
    global $wpdb;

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

        if (abs($percent - $target) > CC_KPD_TOLERANCE) {
            continue;
        }

        $row->percent = $percent;
        $result[]     = $row;
    }

    return $result;
}

function cc_kpd_row_title($row): string
{
    if (
        $row->post_type === 'product_variation' &&
        $row->post_parent
    ) {
        $attrs = wc_get_product_variation_attributes($row->ID);

        return get_the_title($row->post_parent) . ' — ' . (
            $attrs
                ? wc_format_attributes($attrs)
                : 'вариация #' . $row->ID
        );
    }

    return (string) $row->post_title;
}

function cc_kpd_clear(array $ids): int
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

function cc_kpd_render_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $notice = '';

    if (
        isset($_POST['cc_kpd_clear'])
        && check_admin_referer('cc_kpd_clear_action')
    ) {
        $ids = isset($_POST['cc_kpd_ids'])
            ? array_map('absint', (array) $_POST['cc_kpd_ids'])
            : [];

        $notice = sprintf(
            'Очищены цены распродажи у товаров: %d шт.',
            cc_kpd_clear($ids)
        );
    }

    $target  = cc_kpd_scan_percent();
    $matches = cc_kpd_matches($target);
    ?>
    <div class="wrap">
        <h1>Поиск персональной скидки</h1>

        <?php if ($notice) : ?>
            <div class="notice notice-success is-dismissible">
                <p><?php echo esc_html($notice); ?></p>
            </div>
        <?php endif; ?>

        <p>
            Товары, у которых цена распродажи отличается от регулярной
            примерно на
            <strong><?php echo esc_html($target); ?>%</strong>
            (допуск ±<?php echo esc_html(CC_KPD_TOLERANCE); ?> п.п.).
            Целевой процент задаётся константой CC_KPD_PERCENT в файле.
        </p>

        <form method="get">
            <input type="hidden" name="page"
                value="cc-kill-personal-discount">

            <label>
                Проверить процент:
                <input type="number" name="cc_percent"
                    value="<?php echo esc_attr($target); ?>"
                    step="0.5" min="0" max="100" style="width:90px">
            </label>

            <button class="button">Обновить</button>
        </form>

        <?php if (empty($matches)) : ?>
            <p style="margin-top:16px;padding:14px;background:#e9f7f0;border-radius:6px">
                Совпадений в базе нет — скидка рисуется кодом, а не
                записана в товары. Overlay-часть плагина уже гасит её
                на витрине.
            </p>
        <?php else : ?>
            <form method="post" style="margin-top:16px">
                <?php wp_nonce_field('cc_kpd_clear_action'); ?>

                <table class="widefat striped">
                    <thead>
                        <tr>
                            <td class="check-column">
                                <input type="checkbox"
                                    onclick="jQuery('input[name^=cc_kpd_ids]').prop('checked', this.checked)">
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
                                        name="cc_kpd_ids[]"
                                        value="<?php echo esc_attr($row->ID); ?>">
                                </th>
                                <td><?php echo esc_html(
                                    cc_kpd_row_title($row)
                                ); ?></td>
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
                        name="cc_kpd_clear" value="1"
                        onclick="return confirm('Убрать цену распродажи у отмеченных товаров?')">
                        Убрать цены распродажи
                    </button>
                </p>
            </form>
        <?php endif; ?>
    </div>
    <?php
}
