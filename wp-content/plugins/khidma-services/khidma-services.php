<?php
/**
 * Plugin Name: Khidma Services
 * Description: Service catalog, private service-request bridge, and WhatsApp handoff for Elementor Pro Forms.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Khidma
 * Text Domain: khidma-services
 */

if (!defined('ABSPATH')) { exit; }

final class Khidma_Services {
    const VERSION = '1.0.0';
    const OPTION = 'khidma_services_options';
    const CPT = 'khidma_service';
    const TAX = 'khidma_service_category';

    public static function boot() {
        add_action('init', [__CLASS__, 'register_content_types']);
        add_action('add_meta_boxes', [__CLASS__, 'add_meta_boxes']);
        add_action('save_post_' . self::CPT, [__CLASS__, 'save_service_meta']);
        add_action('admin_menu', [__CLASS__, 'settings_menu']);
        add_action('admin_init', [__CLASS__, 'register_settings']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
        add_shortcode('khidma_services', [__CLASS__, 'services_shortcode']);
        add_filter('body_class', [__CLASS__, 'body_class']);
    }

    public static function activate() {
        self::register_content_types();
        self::create_starter_pages();
        flush_rewrite_rules();
        if (!get_option(self::OPTION)) {
            add_option(self::OPTION, ['whatsapp_number' => '', 'request_url' => '']);
        }
    }

    public static function deactivate() { flush_rewrite_rules(); }

    private static function create_starter_pages() {
        $pages = [
            'home' => ['title' => 'الرئيسية', 'template' => ''],
            'about' => ['title' => 'من نحن', 'template' => 'template-about.php'],
            'contact' => ['title' => 'تواصل معنا', 'template' => 'template-contact.php'],
            'request-service' => ['title' => 'طلب خدمة', 'template' => 'template-request.php'],
        ];
        $created = [];
        foreach ($pages as $slug => $page) {
            $existing = get_page_by_path($slug);
            if ($existing) { $created[$slug] = $existing->ID; continue; }
            $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $page['title'], 'post_name' => $slug, 'post_content' => '']);
            if (!is_wp_error($id) && $id) {
                $created[$slug] = $id;
                if ($page['template']) update_post_meta($id, '_wp_page_template', $page['template']);
            }
        }
        if (!get_option('page_on_front') && !empty($created['home'])) {
            update_option('show_on_front', 'page');
            update_option('page_on_front', $created['home']);
        }
    }

    public static function register_content_types() {
        register_post_type(self::CPT, [
            'labels' => [
                'name' => __('الخدمات', 'khidma-services'),
                'singular_name' => __('خدمة', 'khidma-services'),
                'add_new_item' => __('إضافة خدمة جديدة', 'khidma-services'),
                'edit_item' => __('تعديل الخدمة', 'khidma-services'),
                'all_items' => __('كل الخدمات', 'khidma-services'),
                'view_item' => __('عرض الخدمة', 'khidma-services'),
                'search_items' => __('البحث في الخدمات', 'khidma-services'),
                'menu_name' => __('الخدمات', 'khidma-services'),
            ],
            'public' => true,
            'show_in_rest' => true,
            'has_archive' => 'services',
            'rewrite' => ['slug' => 'services', 'with_front' => false],
            'menu_icon' => 'dashicons-screenoptions',
            'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions'],
        ]);
        register_taxonomy(self::TAX, [self::CPT], [
            'labels' => ['name' => __('تصنيفات الخدمات', 'khidma-services'), 'singular_name' => __('تصنيف الخدمة', 'khidma-services'), 'add_new_item' => __('إضافة تصنيف', 'khidma-services')],
            'public' => true,
            'show_in_rest' => true,
            'hierarchical' => true,
            'rewrite' => ['slug' => 'service-category'],
        ]);
    }

    public static function add_meta_boxes() {
        add_meta_box('khidma-service-details', __('بيانات الخدمة', 'khidma-services'), [__CLASS__, 'render_meta_box'], self::CPT, 'normal', 'high');
    }

    public static function render_meta_box($post) {
        wp_nonce_field('khidma_save_service', 'khidma_service_nonce');
        $summary = get_post_meta($post->ID, '_khidma_summary', true);
        $price = get_post_meta($post->ID, '_khidma_price', true);
        $currency = get_post_meta($post->ID, '_khidma_currency', true) ?: 'دج';
        ?>
        <p><label for="khidma_summary"><strong><?php esc_html_e('وصف مختصر', 'khidma-services'); ?></strong></label><br>
        <textarea id="khidma_summary" name="khidma_summary" rows="3" class="widefat" maxlength="320"><?php echo esc_textarea($summary); ?></textarea>
        <span class="description"><?php esc_html_e('يظهر في بطاقات الخدمات (حتى 320 حرفاً). الوصف التفصيلي يُكتب في محرر المحتوى أعلاه.', 'khidma-services'); ?></span></p>
        <div style="display:flex;gap:16px;max-width:520px">
            <p style="flex:1"><label for="khidma_price"><strong><?php esc_html_e('السعر (اختياري)', 'khidma-services'); ?></strong></label><br><input id="khidma_price" name="khidma_price" type="text" class="widefat" value="<?php echo esc_attr($price); ?>" placeholder="مثال: يبدأ من 15,000"></p>
            <p style="width:110px"><label for="khidma_currency"><strong><?php esc_html_e('العملة', 'khidma-services'); ?></strong></label><br><input id="khidma_currency" name="khidma_currency" type="text" class="widefat" value="<?php echo esc_attr($currency); ?>"></p>
        </div>
        <?php
    }

    public static function save_service_meta($post_id) {
        if (!isset($_POST['khidma_service_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['khidma_service_nonce'])), 'khidma_save_service')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;
        $summary = isset($_POST['khidma_summary']) ? sanitize_textarea_field(wp_unslash($_POST['khidma_summary'])) : '';
        $price = isset($_POST['khidma_price']) ? sanitize_text_field(wp_unslash($_POST['khidma_price'])) : '';
        $currency = isset($_POST['khidma_currency']) ? sanitize_text_field(wp_unslash($_POST['khidma_currency'])) : 'دج';
        update_post_meta($post_id, '_khidma_summary', $summary);
        update_post_meta($post_id, '_khidma_price', $price);
        update_post_meta($post_id, '_khidma_currency', $currency);
    }

    public static function settings_menu() {
        add_options_page(__('إعدادات خدمات خِدمة', 'khidma-services'), __('خدمات خِدمة', 'khidma-services'), 'manage_options', 'khidma-services', [__CLASS__, 'settings_page']);
    }

    public static function register_settings() {
        register_setting('khidma_services_group', self::OPTION, ['sanitize_callback' => [__CLASS__, 'sanitize_options']]);
        add_settings_section('khidma_whatsapp_section', __('الربط مع WhatsApp ونموذج الطلب', 'khidma-services'), function () {
            echo '<p>' . esc_html__('يُستخدم رقم النشاط لزر واتساب الذي يظهر بعد نجاح Elementor Pro Form. تُجمع بيانات الطلب أولاً في Submissions ثم يستطيع العميل متابعة الإرسال بنفسه.', 'khidma-services') . '</p>';
        }, 'khidma-services');
        add_settings_field('whatsapp_number', __('رقم WhatsApp', 'khidma-services'), [__CLASS__, 'number_field'], 'khidma-services', 'khidma_whatsapp_section');
        add_settings_field('request_url', __('رابط صفحة طلب الخدمة', 'khidma-services'), [__CLASS__, 'request_url_field'], 'khidma-services', 'khidma_whatsapp_section');
    }

    public static function sanitize_options($input) {
        $input = is_array($input) ? $input : [];
        $number = isset($input['whatsapp_number']) ? preg_replace('/[^0-9]/', '', $input['whatsapp_number']) : '';
        $url = isset($input['request_url']) ? esc_url_raw($input['request_url']) : '';
        return ['whatsapp_number' => $number, 'request_url' => $url];
    }

    public static function number_field() {
        $options = get_option(self::OPTION, []);
        printf('<input class="regular-text" type="tel" name="%1$s[whatsapp_number]" value="%2$s" placeholder="213XXXXXXXXX" dir="ltr"><p class="description">%3$s</p>', esc_attr(self::OPTION), esc_attr($options['whatsapp_number'] ?? ''), esc_html__('اكتب رمز الدولة ثم الرقم دون + أو مسافات، مثال الجزائر: 213…', 'khidma-services'));
    }

    public static function request_url_field() {
        $options = get_option(self::OPTION, []);
        printf('<input class="regular-text" type="url" name="%1$s[request_url]" value="%2$s" placeholder="https://example.com/request-service/" dir="ltr"><p class="description">%3$s</p>', esc_attr(self::OPTION), esc_attr($options['request_url'] ?? ''), esc_html__('تُضاف إلى الرابط قيمة الخدمة لتعبئة حقل الخدمة تلقائياً. اتركه فارغاً لاستخدام /request-service/.', 'khidma-services'));
    }

    public static function settings_page() {
        if (!current_user_can('manage_options')) return;
        ?>
        <div class="wrap"><h1><?php esc_html_e('إعدادات خدمات خِدمة', 'khidma-services'); ?></h1>
        <form action="options.php" method="post"><?php settings_fields('khidma_services_group'); do_settings_sections('khidma-services'); submit_button(); ?></form>
        <hr><p><?php esc_html_e('في Elementor Pro، أنشئ نموذجاً باسم Khidma Request. اجعل معرفات الحقول: name, phone, email, service, message, budget, attachment. فعّل Collect Submissions، وأضف حقلي الخدمة والرسالة والهاتف كحقول مطلوبة. راجع README للتفاصيل.', 'khidma-services'); ?></p></div>
        <?php
    }

    public static function enqueue_assets() {
        if (is_admin()) return;
        wp_enqueue_style('khidma-services', plugin_dir_url(__FILE__) . 'assets/services.css', [], self::VERSION);
        wp_enqueue_script('khidma-request-bridge', plugin_dir_url(__FILE__) . 'assets/request-bridge.js', ['jquery'], self::VERSION, true);
        $options = get_option(self::OPTION, []);
        $service_map = [];
        $service_posts = get_posts(['post_type' => self::CPT, 'post_status' => 'publish', 'numberposts' => 200]);
        foreach ($service_posts as $service_post) $service_map[$service_post->post_name] = get_the_title($service_post);
        wp_localize_script('khidma-request-bridge', 'KhidmaRequest', [
            'number' => $options['whatsapp_number'] ?? '',
            'services' => $service_map,
            'labels' => [
                'continue' => __('متابعة الطلب عبر WhatsApp', 'khidma-services'),
                'note' => __('تم حفظ طلبك بنجاح. يمكنك الآن إرسال تفاصيله إلى فريقنا عبر WhatsApp.', 'khidma-services'),
                'missing' => __('لم يُضف رقم WhatsApp بعد. تم حفظ طلبك، وسنتواصل معك قريباً.', 'khidma-services'),
                'name' => __('الاسم', 'khidma-services'), 'phone' => __('الهاتف', 'khidma-services'), 'email' => __('البريد الإلكتروني', 'khidma-services'),
                'service' => __('الخدمة', 'khidma-services'), 'message' => __('تفاصيل الطلب', 'khidma-services'), 'budget' => __('الميزانية', 'khidma-services'),
            ],
        ]);
    }

    public static function body_class($classes) {
        if (is_post_type_archive(self::CPT) || is_singular(self::CPT) || is_tax(self::TAX)) $classes[] = 'khidma-services-page';
        return $classes;
    }

    public static function services_shortcode($atts) {
        $atts = shortcode_atts(['limit' => 6, 'category' => '', 'title' => ''], $atts, 'khidma_services');
        $args = ['post_type' => self::CPT, 'posts_per_page' => max(1, min(24, absint($atts['limit']))), 'post_status' => 'publish'];
        if ($atts['category']) $args['tax_query'] = [['taxonomy' => self::TAX, 'field' => 'slug', 'terms' => sanitize_title($atts['category'])]];
        $query = new WP_Query($args);
        ob_start();
        if ($atts['title']) echo '<h2 class="kh-services-shortcode-title">' . esc_html($atts['title']) . '</h2>';
        echo '<div class="kh-service-grid">';
        while ($query->have_posts()) { $query->the_post(); self::render_service_card(get_the_ID()); }
        echo '</div>';
        wp_reset_postdata();
        return ob_get_clean();
    }

    public static function render_service_card($post_id) {
        $summary = get_post_meta($post_id, '_khidma_summary', true) ?: get_the_excerpt($post_id);
        $price = get_post_meta($post_id, '_khidma_price', true);
        $currency = get_post_meta($post_id, '_khidma_currency', true) ?: 'دج';
        $image = get_the_post_thumbnail($post_id, 'large', ['class' => 'kh-service-card__image', 'loading' => 'lazy']);
        $terms = get_the_terms($post_id, self::TAX);
        $request_url = self::request_url(get_post_field('post_name', $post_id));
        ?>
        <article class="kh-service-card">
            <a class="kh-service-card__media" href="<?php echo esc_url(get_permalink($post_id)); ?>" aria-label="<?php echo esc_attr(get_the_title($post_id)); ?>"><?php echo $image ?: '<span class="kh-service-card__placeholder" aria-hidden="true">✳</span>'; ?></a>
            <div class="kh-service-card__body">
                <?php if ($terms && !is_wp_error($terms)) : ?><p class="kh-service-card__category"><?php echo esc_html($terms[0]->name); ?></p><?php endif; ?>
                <h3><a href="<?php echo esc_url(get_permalink($post_id)); ?>"><?php echo esc_html(get_the_title($post_id)); ?></a></h3>
                <p class="kh-service-card__summary"><?php echo esc_html(wp_trim_words($summary, 24)); ?></p>
                <div class="kh-service-card__bottom"><span class="kh-service-card__price"><?php echo $price !== '' ? esc_html($price . ' ' . $currency) : esc_html__('حسب الطلب', 'khidma-services'); ?></span><a class="kh-text-link" href="<?php echo esc_url($request_url); ?>"><?php esc_html_e('اطلب الخدمة', 'khidma-services'); ?> <span aria-hidden="true">←</span></a></div>
            </div>
        </article>
        <?php
    }

    public static function request_url($slug = '') {
        $options = get_option(self::OPTION, []);
        $base = !empty($options['request_url']) ? $options['request_url'] : home_url('/request-service/');
        return add_query_arg('service', rawurlencode($slug), $base);
    }
}

Khidma_Services::boot();
register_activation_hook(__FILE__, ['Khidma_Services', 'activate']);
register_deactivation_hook(__FILE__, ['Khidma_Services', 'deactivate']);
