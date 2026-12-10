<?php if (!defined('ABSPATH')) { exit; } ?>
<footer class="site-footer">
    <div class="footer-inner">
        <div><a class="footer-brand" href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html(get_bloginfo('name') ?: 'خِدمة'); ?></a><p class="footer-about"><?php esc_html_e('نحوّل أفكاركم إلى خدمات متقنة. فريقنا جاهز لمساعدتكم من أول استشارة حتى اكتمال المشروع.', 'khidma'); ?></p></div>
        <div><h2 class="footer-title"><?php esc_html_e('روابط سريعة', 'khidma'); ?></h2><?php wp_nav_menu(['theme_location' => 'footer', 'container' => false, 'menu_class' => 'footer-menu', 'fallback_cb' => function () { echo '<ul class="footer-menu"><li><a href="' . esc_url(home_url('/services/')) . '">الخدمات</a></li><li><a href="' . esc_url(home_url('/about/')) . '">من نحن</a></li><li><a href="' . esc_url(home_url('/contact/')) . '">تواصل معنا</a></li></ul>'; }]); ?></div>
        <div><h2 class="footer-title"><?php esc_html_e('لديك مشروع؟', 'khidma'); ?></h2><p class="footer-about"><?php esc_html_e('أرسل لنا تفاصيل طلبك وسنعود إليك لمناقشة الخطوة التالية.', 'khidma'); ?></p><a href="<?php echo esc_url(home_url('/request-service/')); ?>" class="button"><?php esc_html_e('ابدأ طلبك', 'khidma'); ?></a></div>
    </div>
    <div class="footer-bottom"><span>© <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name') ?: 'خِدمة'); ?>. <?php esc_html_e('جميع الحقوق محفوظة.', 'khidma'); ?></span><span><?php esc_html_e('خدمات متقنة. شراكة موثوقة.', 'khidma'); ?></span></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
