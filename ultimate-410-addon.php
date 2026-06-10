<?php
/**
 * Plugin Name: Ultimate 410 Addon
 * Description: Ultimate 410 eklentisine Post ID sütunu, etiket yönetimi ve arama özelliği ekler.
 * Version: 1.2.0
 * Author: Wolinka
 * Author URI: https://wolinka.com.tr
 * Plugin URI: https://github.com/wolinka/ultimate-410-addon
 * Text Domain: ultimate-410-addon
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Ultimate 410'un UrlTable'ını bizim UrlTableAddon ile değiştir
 */
if (is_admin()) {
    // Ana eklentinin current_screen hook'unu intercept et
    add_action('plugins_loaded', function() {
        global $wp_filter;

        // Ultimate 410'un current_screen hook'unu bul ve değiştir
        if (isset($wp_filter['current_screen'])) {
            foreach ($wp_filter['current_screen']->callbacks as $priority => &$callbacks) {
                foreach ($callbacks as $key => &$callback) {
                    if (!isset($callback['function'])) {
                        continue;
                    }

                    $func = $callback['function'];

                    // Anonymous function/closure mu kontrol et
                    if ($func instanceof \Closure) {
                        $reflection = new \ReflectionFunction($func);
                        $static_vars = $reflection->getStaticVariables();

                        // Ultimate 410'un hook'u mu?
                        if (isset($static_vars['page']) && $static_vars['page'] instanceof \TinyWeb\Ultimate410\OptionsPage) {
                            // Orijinal closure'ı değiştir
                            $original_page = $static_vars['page'];
                            $original_customTable = $static_vars['customTable'];

                            // Yeni closure oluştur
                            $callback['function'] = function($screen) use ($original_page, $original_customTable) {
                                if ($screen->base !== 'settings_page_' . $original_page->getId()) {
                                    return;
                                }

                                // WP_List_Table'ı yükle
                                if (!class_exists('WP_List_Table')) {
                                    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
                                }

                                // UrlTableAddon class'ını yükle
                                if (!class_exists('Ultimate410Addon\UrlTableAddon')) {
                                    require_once plugin_dir_path(__FILE__) . 'includes/class-url-table-addon.php';
                                }

                                // Bizim UrlTableAddon'ı kullan
                                $original_page->setTable(new \Ultimate410Addon\UrlTableAddon($original_customTable));
                            };

                            break 2;
                        }
                    }
                }
            }
        }
    }, 100); // Ultimate 410 yüklendikten sonra çalış

    /**
     * AJAX handler: Seçili URL'lerin post'larına tag ekle
     */
    add_action('wp_ajax_ultimate_410_add_tags', function() {
        // Nonce kontrolü
        check_ajax_referer('ultimate_410_add_tags', 'nonce');

        // Yetki kontrolü
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ultimate-410-addon')));
        }

        $rule_ids = isset($_POST['rule_ids']) ? array_map('intval', $_POST['rule_ids']) : array();
        $tag_name = isset($_POST['tag_name']) ? sanitize_text_field($_POST['tag_name']) : '';

        if (empty($rule_ids) || empty($tag_name)) {
            wp_send_json_error(array('message' => __('Invalid data', 'ultimate-410-addon')));
        }

        global $wpdb;
        $customTable = new \TinyWeb\Ultimate410\CustomTable();
        $table_name = $customTable->getTableName();

        $tagged_count = 0;
        $not_found_count = 0;

        foreach ($rule_ids as $rule_id) {
            // Rule'u al
            $rule = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_name} WHERE id = %d", $rule_id));

            if (!$rule || $rule->regex) {
                $not_found_count++;
                continue;
            }

            // Post ID'yi bul
            $url = rawurldecode($rule->request);
            $post_id = ultimate_410_addon_get_post_id($url);

            if ($post_id) {
                // Tag'i ekle
                wp_set_post_tags($post_id, $tag_name, true); // true = append (varolan taglara ekle)
                $tagged_count++;
            } else {
                $not_found_count++;
            }
        }

        $message = sprintf(
            __('%d post(s) tagged successfully.', 'ultimate-410-addon'),
            $tagged_count
        );

        if ($not_found_count > 0) {
            $message .= ' ' . sprintf(
                __('%d URL(s) could not be tagged (post not found or regex).', 'ultimate-410-addon'),
                $not_found_count
            );
        }

        wp_send_json_success(array('message' => $message, 'tagged' => $tagged_count));
    });
}

/**
 * Helper function: URL'den post ID bul
 */
function ultimate_410_addon_get_post_id($url)
{
    // Başındaki slash'ı temizle
    $url = ltrim($url, '/');

    // Boş ise anasayfa
    if (empty($url)) {
        return get_option('page_on_front');
    }

    // Tam URL oluştur
    $full_url = home_url('/' . $url);

    // url_to_postid fonksiyonunu kullan
    $post_id = url_to_postid($full_url);

    if ($post_id) {
        return $post_id;
    }

    // Alternatif: Query ile dene
    global $wpdb;

    // Post slug ile ara
    $post_id = $wpdb->get_var($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_status IN ('publish', 'draft', 'pending', 'private', 'trash') LIMIT 1",
        sanitize_title($url)
    ));

    if ($post_id) {
        return (int) $post_id;
    }

    // Son deneme: URL path'ini parse et
    $parts = explode('/', trim($url, '/'));
    if (!empty($parts)) {
        $slug = end($parts);
        $post_id = $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_status IN ('publish', 'draft', 'pending', 'private', 'trash') LIMIT 1",
            sanitize_title($slug)
        ));

        if ($post_id) {
            return (int) $post_id;
        }
    }

    return false;
}
