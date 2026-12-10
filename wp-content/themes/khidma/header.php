<?php if (!defined('ABSPATH')) { exit; } ?>
<!doctype html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#main-content"><?php esc_html_e('تجاوز إلى المحتوى', 'khidma'); ?></a>
<header class="site-header">
    <div class="header-inner">
        <?php if (has_custom_logo()) : ?><div class="site-branding"><?php the_custom_logo(); ?></div><?php else : ?><a class="site-branding" href="<?php echo esc_url(home_url('/')); ?>"><span class="brand-mark">خ</span><span><?php echo esc_html(get_bloginfo('name') ?: 'خِدمة'); ?></span></a><?php endif; ?>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-menu" aria-label="<?php esc_attr_e('فتح القائمة', 'khidma'); ?>">☰</button>
        <nav id="primary-menu" class="primary-navigation" aria-label="<?php esc_attr_e('القائمة الرئيسية', 'khidma'); ?>">
            <?php wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'fallback_cb' => false, 'menu_id' => 'primary-menu-list']); ?>
        </nav>
        <a class="header-cta" href="<?php echo esc_url(home_url('/request-service/')); ?>"><?php esc_html_e('اطلب خدمة', 'khidma'); ?> <span aria-hidden="true">←</span></a>
    </div>
</header>
