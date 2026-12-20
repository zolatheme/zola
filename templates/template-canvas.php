<?php
/** Template Name: Zola Canvas (no header/footer)
 * Template Post Type: page
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body id="top" <?php body_class( 'zola-canvas' ); ?>>
<?php wp_body_open(); ?>
<main id="main-content" class="canvas-content">
	<?php while ( have_posts() ) : the_post(); zola_the_content_with_title(); endwhile; ?>
</main>
<?php wp_footer(); ?>
</body>
</html>

