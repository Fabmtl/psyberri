<?php

/**
 * Functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package psyberri
 * @since 1.0.0
 */

/**
 * Enqueue the CSS files.
 *
 * @since 1.0.0
 *
 * @return void
 */
function psyberri_styles()
{
	wp_enqueue_style(
		'psyberri-style',
		get_stylesheet_uri(),
		[],
		wp_get_theme()->get('Version')
	);
	wp_enqueue_style(
		'psyberri-theme',
		get_theme_file_uri('assets/build/css/app.css'),
		[],
		wp_get_theme()->get('Version')
	);
	// GSAP, ScrollTrigger et Lenis retirés : aucune animation ne les utilise (voir app.js).
	// Pour les réactiver, les héberger localement à une version fixe dans assets/, avec 'strategy' => 'defer'.
	$app_js = get_theme_file_path('assets/build/js/app-min.js');
	wp_enqueue_script(
		'psyberri-app',
		get_theme_file_uri('assets/build/js/app-min.js'),
		[],
		file_exists($app_js) ? (string) filemtime($app_js) : wp_get_theme()->get('Version'),
		[
			'in_footer' => true,
			'strategy'  => 'defer',
		]
	);

}
add_action('wp_enqueue_scripts', 'psyberri_styles');

// require_once get_theme_file_path('inc/publications-listing.php');

// Verrou temporaire des connexions pendant les travaux (seul l'utilisateur 6 passe).
require_once get_theme_file_path('inc/login-lock.php');

// Mega menu Ollie : directive watch incompatible avec WP 7.2 (voir le fichier).
require_once get_theme_file_path('inc/ollie-mega-menu-compat.php');

// Couleurs du hero des articles, choisies dans l'édition de chaque article (champs ACF).
require_once get_theme_file_path('inc/article-hero-colors.php');

function psyberri_register_custom_icons()
{
	wp_enqueue_script(
		'psyberri-custom-icons',
		get_theme_file_uri('/assets/build/js/register-custom-icons-min.js'),
		array('wp-i18n', 'wp-hooks', 'wp-dom'),
		wp_get_theme()->get('Version'),
		true // Very important, otherwise the filter is called too early.
	);
}
add_action('enqueue_block_editor_assets', 'psyberri_register_custom_icons');

function psyberri_register_block_pattern_category()
{

	register_block_pattern_category(
		'psyberri-patterns',
		array(
			'label' => __('Clinique Psyberri', 'psyberri'),
			'description' => __('Section Clinique Psyberri', 'psyberri'),
		)
	);
}
add_action('init', 'psyberri_register_block_pattern_category');

// Blocks CSS
function psyberri_setup()
{
    /*
     * Load additional block styles.
     * See details on how to add more styles in the readme.txt.
     */
    $theme_version = wp_get_theme()->get('Version');
    $styled_blocks = ['group', 'navigation', 'button', 'columns', 'list'];
    foreach ($styled_blocks as $block_name) {
        $args = array(
            'handle' => "psyberri-$block_name",
            'src'  => get_theme_file_uri("assets/build/css/$block_name.css"),
            'path' => get_theme_file_path("assets/build/css/$block_name.css"),
            'ver' => $theme_version
        );
        // Replace the "core" prefix if you are styling blocks from plugins.
        wp_enqueue_block_style("core/$block_name", $args);
    }

}

/**
 * FAQ stylesheet for Ultimate FAQ and details accordions.
 *
 * @since 1.0.0
 *
 * @return void
 */
function psyberri_faq_styles()
{
	wp_enqueue_style(
		'psyberri-faq',
		get_theme_file_uri('assets/build/css/faq.css'),
		array(),
		wp_get_theme()->get('Version')
	);
}
add_action('enqueue_block_assets', 'psyberri_faq_styles');
add_action('after_setup_theme', 'psyberri_setup');

/**
 * Convert a block spacing value to a CSS length.
 *
 * @since 1.0.0
 *
 * @param mixed $value Preset slug, CSS length, or axial gap value.
 * @return string
 */
function psyberri_spacing_value_to_css($value)
{
	if (is_array($value)) {
		$value = $value['left'] ?? $value['top'] ?? '';
	}

	if (!is_string($value) || '' === $value) {
		return '';
	}

	if (str_contains($value, 'var:preset|spacing|')) {
		$slug = _wp_to_kebab_case(substr($value, strrpos($value, '|') + 1));
		return 'var(--wp--preset--spacing--' . $slug . ')';
	}

	if (preg_match('/^var\(--wp--preset--spacing--[a-z0-9-]+\)$/', $value)) {
		return $value;
	}

	$sanitized = wp_sanitize_block_gap_value($value);
	if (!is_string($sanitized) || '' === $sanitized) {
		return '';
	}

	return '0' === $sanitized ? '0px' : $sanitized;
}

/**
 * Expose the columns block horizontal gap as --filet-gap for the Filet style.
 *
 * @since 1.0.0
 *
 * @param string $block_content Rendered block HTML.
 * @param array  $block         Parsed block.
 * @return string
 */
function psyberri_render_columns_filet_gap($block_content, $block)
{
	if (!is_string($block_content) || '' === $block_content) {
		return $block_content;
	}

	$processor = new WP_HTML_Tag_Processor($block_content);
	if (!$processor->next_tag()) {
		return $block_content;
	}

	$class_name = (string) $processor->get_attribute('class');
	if (false === strpos(' ' . $class_name . ' ', ' is-style-filet ')) {
		return $block_content;
	}

	$gap_css = psyberri_spacing_value_to_css($block['attrs']['style']['spacing']['blockGap'] ?? '');
	if ('' === $gap_css) {
		return $block_content;
	}

	$style = (string) $processor->get_attribute('style');
	$style = trim($style);
	$style = preg_replace('/--filet-gap\s*:[^;]*;?/', '', $style);
	$style = trim($style);
	if ('' !== $style && !str_ends_with($style, ';')) {
		$style .= ';';
	}

	$processor->set_attribute('style', $style . '--filet-gap:' . $gap_css . ';');

	return $processor->get_updated_html();
}
add_filter('render_block_core/columns', 'psyberri_render_columns_filet_gap', 10, 2);

/**
 * Resolve the header image ID used on Equipe single pages.
 *
 * Uses ACF field "image" when available, otherwise falls back to a shared image.
 *
 * @param int $post_id Current post ID.
 * @return int
 */
function psyberri_get_equipe_header_image_id($post_id)
{
	$default_image_id = 55593;
	$acf_image_id = 0;

	if (function_exists('get_field')) {
		$acf_value = get_field('image', $post_id, false);
		$acf_image_id = is_numeric($acf_value) ? (int) $acf_value : 0;
	}

	if ($acf_image_id > 0) {
		return $acf_image_id;
	}

	return $default_image_id;
}

/**
 * Inject a dynamic image into the Equipe header cover block.
 *
 * @param array $parsed_block Parsed block data.
 * @return array
 */
function psyberri_filter_equipe_header_cover($parsed_block)
{
	if (!is_singular('equipe')) {
		return $parsed_block;
	}

	if (empty($parsed_block['blockName']) || 'core/cover' !== $parsed_block['blockName']) {
		return $parsed_block;
	}

	$class_name = isset($parsed_block['attrs']['className']) ? (string) $parsed_block['attrs']['className'] : '';
	if (false === strpos(' ' . $class_name . ' ', ' equipe-header-cover ')) {
		return $parsed_block;
	}

	$post_id = get_queried_object_id();
	if (!$post_id) {
		return $parsed_block;
	}

	$image_id = psyberri_get_equipe_header_image_id($post_id);
	$image_url = wp_get_attachment_image_url($image_id, 'full');

	if (!$image_url) {
		return $parsed_block;
	}

	$parsed_block['attrs']['useFeaturedImage'] = false;
	$parsed_block['attrs']['id'] = $image_id;
	$parsed_block['attrs']['url'] = $image_url;

	return $parsed_block;
}
add_filter('render_block_data', 'psyberri_filter_equipe_header_cover', 10, 1);

/**
 * Whether the current request is past page 1 of a post listing.
 *
 * Custom Query Loops paginate with ?query-{id}-page=2, which does not
 * set the core paged state.
 *
 * @since 1.5.0
 *
 * @return bool
 */
function psyberri_blog_listing_is_paged()
{
	if (is_paged()) {
		return true;
	}

	// Public pagination flag, read only.
	$params = wp_unslash($_GET);
	if (!is_array($params)) {
		return false;
	}

	foreach ($params as $key => $value) {
		if (!is_string($key) || 1 !== preg_match('/^query(?:-\d+)?-page$/', $key)) {
			continue;
		}

		if (absint($value) > 1) {
			return true;
		}
	}

	return false;
}

/**
 * Add the theme class to the body on every front-end page.
 *
 * Adds psyberri-blog-paged from page 2 of a blog Query Loop
 * (for example /?query-0-page=2).
 *
 * @since 1.0.0
 *
 * @param array $classes Body classes.
 * @return array
 */
function psyberri_body_class($classes)
{
	if ( is_singular() ) {
		$title = get_the_title( get_queried_object_id() );
		if ( $title ) {
			$classes[] = 'page-title-' . strtolower( sanitize_html_class( $title ) );
		}
	}
	$classes[] = 'psyberri';

	if (!is_admin() && psyberri_blog_listing_is_paged()) {
		$classes[] = 'psyberri-blog-paged';
	}

	return $classes;
}
add_filter('body_class', 'psyberri_body_class');

/**
 * Current URL without Query Loop pagination arguments.
 *
 * Page 1 of a custom Query Loop is linked to ?cst by core (ticket 53868).
 *
 * @since 1.5.0
 *
 * @return string
 */
function psyberri_query_loop_page_one_url()
{
	$remove = array('cst');

	foreach (array_keys(wp_unslash($_GET)) as $key) {
		if (is_string($key) && 1 === preg_match('/^query(?:-\d+)?-page$/', $key)) {
			$remove[] = $key;
		}
	}

	return remove_query_arg($remove);
}

/**
 * Point the page-1 number of a custom Query Loop at its real permalink.
 *
 * @since 1.5.0
 *
 * @param string $block_content Rendered pagination numbers.
 * @return string
 */
function psyberri_fix_query_pagination_numbers($block_content)
{
	if (!is_string($block_content) || '' === $block_content || !str_contains($block_content, 'cst')) {
		return $block_content;
	}

	$page_one = psyberri_query_loop_page_one_url();
	$processor = new WP_HTML_Tag_Processor($block_content);

	while ($processor->next_tag('a')) {
		$href = $processor->get_attribute('href');
		if (!is_string($href) || !str_contains($href, 'cst')) {
			continue;
		}

		$parts = wp_parse_url(html_entity_decode($href));
		if (!is_array($parts)) {
			continue;
		}

		$query = array();
		if (!empty($parts['query']) && is_string($parts['query'])) {
			wp_parse_str($parts['query'], $query);
		}

		unset($query['cst']);

		$has_query_page = false;
		foreach (array_keys($query) as $key) {
			if (is_string($key) && 1 === preg_match('/^query(?:-\d+)?-page$/', $key)) {
				$has_query_page = true;
				break;
			}
		}

		if (!$has_query_page) {
			$processor->set_attribute('href', $page_one);
			continue;
		}

		$path = (isset($parts['path']) && is_string($parts['path'])) ? $parts['path'] : '';
		$rebuilt = $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);

		if (!empty($parts['scheme']) && !empty($parts['host'])) {
			$origin = $parts['scheme'] . '://' . $parts['host'];
			if (!empty($parts['port'])) {
				$origin .= ':' . $parts['port'];
			}
			$rebuilt = $origin . $rebuilt;
		}

		if (!empty($parts['fragment']) && is_string($parts['fragment'])) {
			$rebuilt .= '#' . $parts['fragment'];
		}

		$processor->set_attribute('href', $rebuilt);
	}

	return $processor->get_updated_html();
}
add_filter('render_block_core/query-pagination-numbers', 'psyberri_fix_query_pagination_numbers');