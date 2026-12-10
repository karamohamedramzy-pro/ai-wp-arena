<?php get_header(); ?>
<main id="main-content" class="page-content"><div class="container page-content-inner"><?php while (have_posts()) : the_post(); ?><header class="page-hero"><div class="container"><span class="eyebrow"><?php echo esc_html(get_bloginfo('name')); ?></span><h1><?php the_title(); ?></h1></div></header><div class="page-body"><?php the_content(); ?></div><?php endwhile; ?></div></main>
<?php get_footer(); ?>
