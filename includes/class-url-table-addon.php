<?php

namespace Ultimate410Addon;

// WP_List_Table class'ını yükle
if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

use TinyWeb\Ultimate410\UrlTable;

class UrlTableAddon extends UrlTable
{
    /**
     * @var \TinyWeb\Ultimate410\CustomTable
     */
    private $custom_table;

    /**
     * Constructor
     */
    public function __construct(\TinyWeb\Ultimate410\CustomTable $custom_table, $args = [])
    {
        $this->custom_table = $custom_table;
        parent::__construct($custom_table, $args);
    }

    /**
     * Sütunları tanımla (Post ID sütunu ekle)
     */
    public function get_columns()
    {
        $columns = parent::get_columns();

        // Post ID ve Tags sütunlarını Actions'tan önce ekle
        $new_columns = [];
        foreach ($columns as $key => $value) {
            if ($key === 'actions') {
                $new_columns['post_id'] = __('Post ID', 'ultimate-410-addon');
                $new_columns['tags'] = __('Tags', 'ultimate-410-addon');
            }
            $new_columns[$key] = $value;
        }

        return $new_columns;
    }

    /**
     * Default column handler
     */
    public function column_default($item, $column_name)
    {
        if ($column_name === 'post_id') {
            return $this->column_post_id($item);
        }

        if ($column_name === 'tags') {
            return $this->column_tags($item);
        }

        return parent::column_default($item, $column_name);
    }

    /**
     * Display metodunu override et - search box ve tag filter ekle
     */
    public function display()
    {
        ?>
        <form method="get" style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; margin-bottom: 10px;">
            <input type="hidden" name="page" value="<?php echo esc_attr($_REQUEST['page']); ?>" />
            <?php if (isset($_REQUEST['tab'])) : ?>
                <input type="hidden" name="tab" value="<?php echo esc_attr($_REQUEST['tab']); ?>" />
            <?php endif; ?>

            <?php $this->tag_filter(); ?>

            <?php $this->search_box(__('Search', 'ultimate-410-addon'), 'ultimate-410'); ?>
        </form>
        <?php
        parent::display();

        // Tag ekleme formu
        $this->bulk_tag_form();
    }

    /**
     * Tag filter dropdown
     */
    private function tag_filter()
    {
        $tags = get_tags(array('hide_empty' => false));
        $selected_tag = isset($_REQUEST['filter_tag']) ? sanitize_text_field($_REQUEST['filter_tag']) : '';

        if (empty($tags)) {
            return;
        }

        ?>
        <div style="display: flex; align-items: center; gap: 5px;">
            <select name="filter_tag" id="filter_tag" style="height: 32px;">
                <option value=""><?php _e('All Tags', 'ultimate-410-addon'); ?></option>
                <?php foreach ($tags as $tag) : ?>
                    <option value="<?php echo esc_attr($tag->slug); ?>" <?php selected($selected_tag, $tag->slug); ?>>
                        <?php echo esc_html($tag->name); ?> (<?php echo $tag->count; ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="button" style="height: 32px;"><?php _e('Filter', 'ultimate-410-addon'); ?></button>
        </div>
        <?php
    }

    /**
     * Bulk tag ekleme formu
     */
    private function bulk_tag_form()
    {
        if (!$this->has_items()) {
            return;
        }

        ?>
        <div style="margin-top: 20px; padding: 15px; background: #f0f0f1; border-radius: 5px;">
            <h3><?php _e('Add Tags to Selected URLs', 'ultimate-410-addon'); ?></h3>
            <p><?php _e('Select URLs above and enter tag name to add tags to their posts.', 'ultimate-410-addon'); ?></p>
            <form method="post" id="ultimate-410-bulk-tag-form" style="display: flex; gap: 10px; align-items: center;">
                <?php wp_nonce_field('ultimate_410_add_tags', 'ultimate_410_tags_nonce'); ?>
                <input type="text" name="tag_name" id="tag_name" placeholder="<?php esc_attr_e('Enter tag name...', 'ultimate-410-addon'); ?>" style="width: 300px;" required />
                <button type="submit" class="button button-primary"><?php _e('Add Tags', 'ultimate-410-addon'); ?></button>
                <span id="tag-result" style="margin-left: 10px;"></span>
            </form>
        </div>
        <script>
        jQuery(document).ready(function($) {
            $('#ultimate-410-bulk-tag-form').on('submit', function(e) {
                e.preventDefault();

                var selectedRules = [];
                $('input[name="delete_ultimate_410_rules[]"]:checked').each(function() {
                    selectedRules.push($(this).val());
                });

                if (selectedRules.length === 0) {
                    alert('<?php esc_js(_e('Please select at least one URL', 'ultimate-410-addon')); ?>');
                    return;
                }

                var tagName = $('#tag_name').val();
                var $result = $('#tag-result');

                $result.html('<span style="color: #999;">Processing...</span>');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'ultimate_410_add_tags',
                        nonce: $('input[name="ultimate_410_tags_nonce"]').val(),
                        rule_ids: selectedRules,
                        tag_name: tagName
                    },
                    success: function(response) {
                        if (response.success) {
                            $result.html('<span style="color: green;">✓ ' + response.data.message + '</span>');
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            $result.html('<span style="color: red;">✗ ' + response.data.message + '</span>');
                        }
                    },
                    error: function() {
                        $result.html('<span style="color: red;">✗ Error occurred</span>');
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Search box göster
     */
    public function search_box($text = '', $input_id = 'search')
    {
        if (empty($_REQUEST['s']) && !$this->has_items()) {
            return;
        }

        $input_id = $input_id . '-search-input';

        if (!empty($_REQUEST['orderby'])) {
            echo '<input type="hidden" name="orderby" value="' . esc_attr($_REQUEST['orderby']) . '" />';
        }
        if (!empty($_REQUEST['order'])) {
            echo '<input type="hidden" name="order" value="' . esc_attr($_REQUEST['order']) . '" />';
        }
        ?>
        <div class="search-box" style="display: flex; align-items: center; gap: 5px; margin: 0;">
            <label class="screen-reader-text" for="<?php echo esc_attr($input_id); ?>"><?php echo $text; ?>:</label>
            <input type="search" id="<?php echo esc_attr($input_id); ?>" name="s" value="<?php _admin_search_query(); ?>" placeholder="<?php esc_attr_e('Search URL...', 'ultimate-410-addon'); ?>" style="margin: 0;" />
            <?php submit_button($text, '', '', false, array('id' => 'search-submit')); ?>
        </div>
        <?php
    }

    /**
     * prepare_items metodunu override et - search ve tag filter ekle
     */
    public function prepare_items()
    {
        $columns = $this->get_columns();
        $this->_column_headers = [$columns, [], []];

        $perPage = 100;
        $paged = (int)(array_key_exists('paged', $_GET) ? $_GET['paged'] : 0);

        // Search query'yi al
        $search = isset($_REQUEST['s']) ? trim($_REQUEST['s']) : '';

        // Tag filter'ı al
        $filter_tag = isset($_REQUEST['filter_tag']) ? sanitize_text_field($_REQUEST['filter_tag']) : '';

        if (!empty($filter_tag)) {
            // Tag'e göre filtrele
            $rules = $this->filter_by_tag($filter_tag, 100, $paged * $perPage);
        } elseif (!empty($search)) {
            // Search ile filtrelenmiş sonuçları al
            $rules = $this->search_rules($search, 100, $paged * $perPage);
        } else {
            // Normal sonuçları al
            $rules = $this->custom_table->getAllRulesDisplay(100, $paged * $perPage);
        }

        $this->set_pagination_args([
            'total_items' => $rules['total'],
            'per_page'    => $perPage,
        ]);

        $this->items = $rules['rules'];
    }

    /**
     * Tag'e göre filtrele
     */
    private function filter_by_tag($tag_slug, $limit = 100, $offset = 0)
    {
        global $wpdb;
        $table_name = $this->custom_table->getTableName();

        // Önce tag'e sahip post'ları al
        $tag = get_term_by('slug', $tag_slug, 'post_tag');
        if (!$tag) {
            return ['total' => 0, 'rules' => []];
        }

        $posts_with_tag = get_posts(array(
            'tag' => $tag_slug,
            'posts_per_page' => -1,
            'fields' => 'ids',
            'post_status' => 'any'
        ));

        if (empty($posts_with_tag)) {
            return ['total' => 0, 'rules' => []];
        }

        // Tüm 410 URL'leri al
        $all_rules = $wpdb->get_results("SELECT * FROM {$table_name}");
        $matching_rules = [];

        foreach ($all_rules as $rule) {
            if ($rule->regex) {
                continue;
            }

            $url = rawurldecode($rule->request);
            $post_id = $this->get_post_id_from_url($url);

            if ($post_id && in_array($post_id, $posts_with_tag)) {
                $matching_rules[] = $rule;
            }
        }

        return [
            'total' => count($matching_rules),
            'rules' => array_slice($matching_rules, $offset, $limit)
        ];
    }

    /**
     * Search fonksiyonu - URL/slug'a göre arama
     */
    private function search_rules($search, $limit = 100, $offset = 0)
    {
        global $wpdb;
        $table_name = $this->custom_table->getTableName();

        // URL'e göre ara
        $where = $wpdb->prepare("WHERE request LIKE %s", '%' . $wpdb->esc_like($search) . '%');
        $limitString = sprintf('LIMIT %d, %d', $offset, $limit);

        return [
            'total' => $wpdb->get_var("SELECT COUNT(*) FROM {$table_name} {$where}"),
            'rules' => $wpdb->get_results("SELECT * FROM {$table_name} {$where} {$limitString}")
        ];
    }

    /**
     * Post ID sütunu için içerik oluştur
     */
    public function column_post_id($rule)
    {
        // Regex ise, post ID bulamayız
        if ($rule->regex) {
            return '<span style="color: #999;">-</span>';
        }

        // URL'den post ID'sini bul
        $url = rawurldecode($rule->request);
        $post_id = $this->get_post_id_from_url($url);

        if ($post_id) {
            // Edit linkini oluştur
            $edit_link = get_edit_post_link($post_id);
            $post_title = get_the_title($post_id);
            $post_type = get_post_type($post_id);

            return sprintf(
                '<a href="%s" title="%s" target="_blank" style="text-decoration: none;">
                    <strong>#%d</strong>
                    <span class="dashicons dashicons-edit" style="font-size: 14px; vertical-align: middle;"></span>
                </a>
                <div style="font-size: 11px; color: #666;">%s</div>',
                esc_url($edit_link),
                esc_attr(sprintf(__('Edit: %s', 'ultimate-410-addon'), $post_title)),
                $post_id,
                esc_html($post_type)
            );
        }

        return '<span style="color: #999;">' . __('Not Found', 'ultimate-410-addon') . '</span>';
    }

    /**
     * Tags sütunu için içerik oluştur
     */
    public function column_tags($rule)
    {
        // Regex ise, post ID bulamayız
        if ($rule->regex) {
            return '<span style="color: #999;">-</span>';
        }

        // URL'den post ID'sini bul
        $url = rawurldecode($rule->request);
        $post_id = $this->get_post_id_from_url($url);

        if (!$post_id) {
            return '<span style="color: #999;">-</span>';
        }

        // Post'un etiketlerini al
        $tags = get_the_tags($post_id);

        if (empty($tags) || is_wp_error($tags)) {
            return '<span style="color: #999;">' . __('No tags', 'ultimate-410-addon') . '</span>';
        }

        // Etiketleri göster
        $tag_links = array_map(function($tag) {
            return sprintf(
                '<a href="%s" style="display: inline-block; background: #f0f0f1; padding: 2px 8px; margin: 2px; border-radius: 3px; text-decoration: none; font-size: 11px;">%s</a>',
                admin_url('edit.php?tag=' . $tag->slug),
                esc_html($tag->name)
            );
        }, $tags);

        return implode(' ', $tag_links);
    }

    /**
     * URL'den post ID'sini bul
     *
     * @param string $url URL path
     * @return int|false Post ID veya false
     */
    private function get_post_id_from_url($url)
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
}