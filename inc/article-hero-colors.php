<?php
/**
 * Couleurs du hero des articles, choisies article par article.
 *
 * Deux champs ACF (fond, texte) proposent les couleurs de la palette theme.json.
 * Au rendu du gabarit single, ils remplacent les couleurs du hero
 * (.article-hero-baskground et les blocks date, titre et catégories).
 * Sans choix, le hero garde les couleurs du gabarit.
 *
 * @package psyberri
 * @since 1.5.0
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Palette du thème, slug => array( name, color ), sans « transparent ».
 *
 * @since 1.5.0
 *
 * @return array<string, array{name: string, color: string}>
 */
function psyberri_get_hero_palette()
{
	$palette = wp_get_global_settings(array('color', 'palette', 'theme'));
	$choices = array();

	if (!is_array($palette)) {
		return $choices;
	}

	foreach ($palette as $color) {
		if (empty($color['slug']) || 'transparent' === $color['slug']) {
			continue;
		}
		$slug           = (string) $color['slug'];
		$choices[$slug] = array(
			'name'  => isset($color['name']) ? (string) $color['name'] : $slug,
			'color' => isset($color['color']) ? (string) sanitize_hex_color($color['color']) : '',
		);
	}

	return $choices;
}

/**
 * Enregistre le groupe de champs ACF « Couleurs de l'en-tête ».
 *
 * @since 1.5.0
 *
 * @return void
 */
function psyberri_register_article_hero_fields()
{
	if (!function_exists('acf_add_local_field_group')) {
		return;
	}

	$select = array(
		'type'              => 'radio',
		'choices'           => array(),
		'default_value'     => '',
		'allow_null'        => 0,
		'other_choice'      => 0,
		'save_other_choice' => 0,
		'layout'            => 'horizontal',
		'return_format'     => 'value',
		'wrapper'           => array('class' => 'psyberri-swatches'),
	);

	acf_add_local_field_group(
		array(
			'key'      => 'group_psyberri_article_hero',
			'title'    => __("Couleurs de l'en-tête", 'psyberri'),
			'fields'   => array(
				array_merge(
					$select,
					array(
						'key'          => 'field_psyberri_hero_bg',
						'name'         => 'psyberri_hero_bg',
						'label'        => __('Couleur de fond', 'psyberri'),
						'instructions' => __('Vide : couleur par défaut du gabarit.', 'psyberri'),
					)
				),
				array_merge(
					$select,
					array(
						'key'          => 'field_psyberri_hero_text',
						'name'         => 'psyberri_hero_text',
						'label'        => __('Couleur du texte', 'psyberri'),
						'instructions' => __('Date, titre et catégories. Vérifier le contraste avec le fond.', 'psyberri'),
					)
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'post',
					),
				),
			),
			'position' => 'side',
			'style'    => 'default',
			'active'   => true,
		)
	);
}
add_action('acf/include_fields', 'psyberri_register_article_hero_fields');

/**
 * Remplit les choix des champs avec des pastilles de la palette du thème.
 *
 * Le nom de la couleur reste lisible par les lecteurs d'écran et en infobulle.
 *
 * @since 1.5.0
 *
 * @param array $field Champ ACF.
 * @return array
 */
function psyberri_load_article_hero_choices($field)
{
	$default = __('Couleur par défaut du gabarit', 'psyberri');
	$choices = array(
		'' => sprintf(
			'<span class="psyberri-swatch psyberri-swatch--default" title="%1$s" aria-hidden="true"></span><span class="screen-reader-text">%1$s</span>',
			esc_attr($default)
		),
	);

	foreach (psyberri_get_hero_palette() as $slug => $color) {
		$choices[$slug] = sprintf(
			'<span class="psyberri-swatch" style="background-color:%1$s" title="%2$s" aria-hidden="true"></span><span class="screen-reader-text">%2$s</span>',
			esc_attr($color['color']),
			esc_attr($color['name'])
		);
	}

	$field['choices'] = $choices;
	return $field;
}
add_filter('acf/load_field/key=field_psyberri_hero_bg', 'psyberri_load_article_hero_choices');
add_filter('acf/load_field/key=field_psyberri_hero_text', 'psyberri_load_article_hero_choices');

/**
 * Style des pastilles dans l'édition des articles.
 *
 * Feuille d'admin minime, ajoutée en ligne à celle d'ACF.
 *
 * @since 1.5.0
 *
 * @return void
 */
function psyberri_article_hero_swatches_styles()
{
	$css = '
.psyberri-swatches ul.acf-radio-list{display:flex;flex-wrap:wrap;gap:6px;padding:0}
.psyberri-swatches ul.acf-radio-list li{margin:0!important;padding:0}
.psyberri-swatches ul.acf-radio-list label{position:relative;display:block;margin:0;cursor:pointer}
.psyberri-swatches ul.acf-radio-list input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
.psyberri-swatch{display:block;width:28px;height:28px;border-radius:50%;box-shadow:inset 0 0 0 1px rgba(0,0,0,.2)}
.psyberri-swatch--default{background:linear-gradient(to top right,#fff calc(50% - 1px),#cc1818 calc(50% - 1px),#cc1818 calc(50% + 1px),#fff calc(50% + 1px))}
.psyberri-swatches label.selected .psyberri-swatch{outline:2px solid #1e1e1e;outline-offset:2px}
.psyberri-swatches input:focus-visible+.psyberri-swatch{outline:2px solid var(--wp-admin-theme-color,#3858e9);outline-offset:2px}
';

	wp_add_inline_style('acf-input', $css);
}
add_action('acf/input/admin_enqueue_scripts', 'psyberri_article_hero_swatches_styles');

/**
 * Slug de couleur choisi pour un article, validé contre la palette.
 *
 * @since 1.5.0
 *
 * @param int    $post_id ID de l'article.
 * @param string $name    Nom du champ (psyberri_hero_bg ou psyberri_hero_text).
 * @return string Slug, ou chaîne vide si aucun choix valide.
 */
function psyberri_get_article_hero_color($post_id, $name)
{
	if (!$post_id) {
		return '';
	}

	$value = function_exists('get_field') ? get_field($name, $post_id) : get_post_meta($post_id, $name, true);

	if (!is_string($value) || '' === $value) {
		return '';
	}

	return array_key_exists($value, psyberri_get_hero_palette()) ? sanitize_html_class($value) : '';
}

/**
 * ID de l'article affiché, si la page est un article seul.
 *
 * @since 1.5.0
 *
 * @return int
 */
function psyberri_get_hero_post_id()
{
	if (is_admin() || !is_singular('post')) {
		return 0;
	}

	return (int) get_queried_object_id();
}

/**
 * Applique la couleur de fond choisie au group .article-hero-baskground.
 *
 * Le group est un block statique : sa classe de couleur est dans le HTML
 * enregistré, on la remplace donc dans le rendu.
 *
 * @since 1.5.0
 *
 * @param string $block_content HTML du block.
 * @return string
 */
function psyberri_render_article_hero_background($block_content)
{
	if (!is_string($block_content) || !str_contains($block_content, 'article-hero-baskground')) {
		return $block_content;
	}

	$slug = psyberri_get_article_hero_color(psyberri_get_hero_post_id(), 'psyberri_hero_bg');
	if ('' === $slug) {
		return $block_content;
	}

	$processor = new WP_HTML_Tag_Processor($block_content);
	if (!$processor->next_tag() || !$processor->has_class('article-hero-baskground')) {
		return $block_content;
	}

	foreach (preg_split('/\s+/', (string) $processor->get_attribute('class'), -1, PREG_SPLIT_NO_EMPTY) as $class_name) {
		if (1 === preg_match('/^has-[a-z0-9-]+-background-color$/', $class_name)) {
			$processor->remove_class($class_name);
		}
	}

	$processor->add_class('has-' . $slug . '-background-color');
	$processor->add_class('has-background');

	return $processor->get_updated_html();
}
add_filter('render_block_core/group', 'psyberri_render_article_hero_background');

/**
 * Applique la couleur de texte choisie aux blocks date, titre et catégories du hero.
 *
 * Priorité 5 : avant wp_render_elements_support_styles (10), qui génère
 * la couleur des liens à partir des attributs.
 *
 * @since 1.5.0
 *
 * @param array $parsed_block Block analysé.
 * @return array
 */
function psyberri_filter_article_hero_text($parsed_block)
{
	$blocks = array('core/post-date', 'core/post-title', 'core/post-terms');
	if (empty($parsed_block['blockName']) || !in_array($parsed_block['blockName'], $blocks, true)) {
		return $parsed_block;
	}

	$class_name = ' ' . (string) ($parsed_block['attrs']['className'] ?? '') . ' ';
	if (
		!str_contains($class_name, ' article-date ')
		&& !str_contains($class_name, ' article-titre ')
		&& !str_contains($class_name, ' article-categories ')
	) {
		return $parsed_block;
	}

	$slug = psyberri_get_article_hero_color(psyberri_get_hero_post_id(), 'psyberri_hero_text');
	if ('' === $slug) {
		return $parsed_block;
	}

	$parsed_block['attrs']['textColor'] = $slug;
	unset($parsed_block['attrs']['style']['color']['text']);
	$parsed_block['attrs']['style']['elements']['link']['color']['text'] = 'var:preset|color|' . $slug;

	return $parsed_block;
}
add_filter('render_block_data', 'psyberri_filter_article_hero_text', 5);
