<?php

/**
 * Compatibilité Ollie Menu Designer (0.3.4) avec WordPress 7.2.
 *
 * Le bloc ollie/mega-menu calcule la largeur et la position du menu
 * (« pleine largeur », centrage…) via `data-wp-watch--layout`.
 * Depuis WP 7.2, l'API Interactivity ignore toute directive `watch`
 * portant un suffixe `--…` : le calcul ne se fait plus et le mega menu
 * ne s'ouvre plus sur toute la largeur de la page.
 *
 * On réécrit l'attribut avec la syntaxe d'ID unique (`---layout`),
 * prise en charge depuis WP 6.9. À retirer quand le plugin sera corrigé.
 *
 * @package psyberri
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Remplace data-wp-watch--layout par data-wp-watch---layout sur le bloc mega menu.
 *
 * @param string $block_content Rendu HTML du bloc.
 * @return string
 */
function psyberri_fix_ollie_mega_menu_watch_directive($block_content)
{
	if (!is_string($block_content) || false === strpos($block_content, 'data-wp-watch--layout')) {
		return $block_content;
	}

	$processor = new WP_HTML_Tag_Processor($block_content);
	while ($processor->next_tag()) {
		$value = $processor->get_attribute('data-wp-watch--layout');
		if (is_string($value)) {
			$processor->remove_attribute('data-wp-watch--layout');
			$processor->set_attribute('data-wp-watch---layout', $value);
		}
	}

	return $processor->get_updated_html();
}
add_filter('render_block_ollie/mega-menu', 'psyberri_fix_ollie_mega_menu_watch_directive');
