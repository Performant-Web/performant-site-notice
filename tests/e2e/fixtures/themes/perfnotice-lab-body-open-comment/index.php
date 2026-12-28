<?php
/**
 * Test-only lab theme template. It mentions wp_body_open() only in comments.
 *
 * @package PerfnoticeLab
 */

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php // wp_body_open(); ?>
<?php /* do_action( 'wp_body_open' ); */ ?>
<main>
<?php
while ( have_posts() ) :
	the_post();
	the_content();
endwhile;
?>
</main>
<?php wp_footer(); ?>
</body>
</html>
