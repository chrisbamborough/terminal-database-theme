<?php
/** Template Name: Research Garden */
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php wp_head(); ?>
</head>
<body <?php body_class('research-garden-page'); ?>>
<?php wp_body_open(); ?>
<div class="terminal-container">
  <div class="page-header"><?php include get_stylesheet_directory() . '/studio-header.php'; ?></div>
  <main class="page-content" id="research-garden-content">
    <?php while (have_posts()) : the_post(); the_content(); endwhile; ?>
    <?php
      $garden_content = get_post_field('post_content', get_queried_object_id());
      if (shortcode_exists('research_os_garden')) {
          if (!has_shortcode($garden_content, 'research_os_garden')) { echo do_shortcode('[research_os_garden]'); }
      } else {
          echo '<section class="td-garden"><h1>Research Garden</h1><p>The garden feature did not load. Check the active theme files and PHP error log.</p></section>';
      }
    ?>
  </main>
</div>
<?php wp_footer(); ?>
</body>
</html>
