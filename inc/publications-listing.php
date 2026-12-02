<?php
/**
 * Publications listing: fancy page 1 + classic grid on /page/N/.
 *
 * Page 1 keeps the three Query Loop blocks. Native Query pagination is
 * replaced by a fake nav when more posts exist than page 1 shows.
 * /publications-de-la-clinique/page/2+ excludes page-1 posts and shows a grid.
 *
 * @package psyberri
 * @since 1.5
 */

declare(strict_types=1);

/** Page ID for "Publications de la clinique". */
const PSYBERRI_PUBLICATIONS_PAGE_ID = 2158;

/** Posts per page on the continued grid (page 2+). */
const PSYBERRI_PUBLICATIONS_PER_PAGE = 12;

/**
 * Query Loop configs used on page 1 (must stay in sync with the editor).
 *
 * @return list<array{per_page:int, offset:int}>
 */
function psyberri_publications_page1_queries(): array
{
	return [
		['per_page' => 1, 'offset' => 0],  // featured
		['per_page' => 4, 'offset' => 1],  // side list
		['per_page' => 4, 'offset' => 4],  // first grid
	];
}

/**
 * Register rewrite + query var for pretty /page/N/ URLs on the publications page.
 *
 * @return void
 */
function psyberri_publications_register_rewrites(): void
{
	$slug = get_post_field('post_name', PSYBERRI_PUBLICATIONS_PAGE_ID);
	if (!is_string($slug) || '' === $slug) {
		$slug = 'publications-de-la-clinique';
	}

	add_rewrite_rule(
		'^' . preg_quote($slug, '/') . '/page/([0-9]+)/?$',
		'index.php?pagename=' . $slug . '&psyberri_pub_page=$matches[1]',
		'top'
	);
}
add_action('init', 'psyberri_publications_register_rewrites');

/**
 * @param string[] $vars Public query vars.
 * @return string[]
 */
function psyberri_publications_query_vars(array $vars): array
{
	$vars[] = 'psyberri_pub_page';
	return $vars;
}
add_filter('query_vars', 'psyberri_publications_query_vars');

/**
 * Flush rewrites once after deploying this feature.
 *
 * @return void
 */
function psyberri_publications_maybe_flush_rewrites(): void
{
	$version = '2';
	if ($version === get_option('psyberri_publications_rewrite_v')) {
		return;
	}

	flush_rewrite_rules(false);
	update_option('psyberri_publications_rewrite_v', $version, false);
}
add_action('init', 'psyberri_publications_maybe_flush_rewrites', 20);

/**
 * Current publications list page number (1 = fancy layout).
 */
function psyberri_publications_current_page(): int
{
	$page = absint(get_query_var('psyberri_pub_page'));
	if ($page < 1) {
		$page = absint(get_query_var('paged'));
	}

	return max(1, $page);
}

/**
 * Whether the main query is the publications page on the front end.
 */
function psyberri_is_publications_page(): bool
{
	return !is_admin() && is_page(PSYBERRI_PUBLICATIONS_PAGE_ID);
}

/**
 * Shared WP_Query args for counting / listing (aligned with the page Query Loops).
 *
 * @return array<string, mixed>
 */
function psyberri_publications_query_args(): array
{
	return [
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
		'tax_query'           => [
			[
				'taxonomy'         => 'category',
				'field'            => 'name',
				'terms'            => ['Blog'],
				'include_children' => true,
				'operator'         => 'NOT IN',
			],
		],
	];
}

/**
 * Post IDs already rendered by the three page-1 Query Loops (unique).
 *
 * @return list<int>
 */
function psyberri_publications_page1_post_ids(): array
{
	$ids = [];

	foreach (psyberri_publications_page1_queries() as $config) {
		$query = new WP_Query(
			array_merge(
				psyberri_publications_query_args(),
				[
					'posts_per_page' => $config['per_page'],
					'offset'         => $config['offset'],
					'fields'         => 'ids',
					'no_found_rows'  => true,
				]
			)
		);

		foreach ($query->posts as $post_id) {
			$ids[] = (int) $post_id;
		}
	}

	return array_values(array_unique($ids));
}

/**
 * Total matching posts for the publications listing.
 */
function psyberri_publications_found_posts(): int
{
	$query = new WP_Query(
		array_merge(
			psyberri_publications_query_args(),
			[
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => false,
			]
		)
	);

	return (int) $query->found_posts;
}

/**
 * Total pages including the fancy first page.
 */
function psyberri_publications_total_pages(): int
{
	$found = psyberri_publications_found_posts();
	$shown_on_page1 = count(psyberri_publications_page1_post_ids());
	$remaining = max(0, $found - $shown_on_page1);

	if ($remaining < 1) {
		return 1;
	}

	return 1 + (int) ceil($remaining / PSYBERRI_PUBLICATIONS_PER_PAGE);
}

/**
 * Permalink for a publications list page.
 */
function psyberri_publications_page_url(int $page): string
{
	$base = get_permalink(PSYBERRI_PUBLICATIONS_PAGE_ID);
	if (!is_string($base) || '' === $base) {
		return home_url('/');
	}

	if ($page <= 1) {
		return $base;
	}

	return trailingslashit($base) . 'page/' . $page . '/';
}

/**
 * Avoid canonical redirects dropping /page/N/ on this static page.
 *
 * @param string|false $redirect_url  Redirect target.
 * @param string       $requested_url Requested URL.
 * @return string|false
 */
function psyberri_publications_redirect_canonical($redirect_url, string $requested_url)
{
	if (psyberri_is_publications_page() && psyberri_publications_current_page() > 1) {
		return false;
	}

	// /page/1/ → canonical page URL (avoids stale Query Loop page state).
	if (psyberri_is_publications_page() && 1 === absint(get_query_var('psyberri_pub_page'))) {
		return psyberri_publications_page_url(1);
	}

	// Legacy Query Loop URLs → pretty list URLs.
	if (psyberri_is_publications_page() && isset($_GET['query-15-page'])) {
		$legacy = absint(wp_unslash($_GET['query-15-page']));
		if ($legacy > 1) {
			return psyberri_publications_page_url($legacy);
		}
		if (1 === $legacy) {
			return psyberri_publications_page_url(1);
		}
	}

	return $redirect_url;
}
add_filter('redirect_canonical', 'psyberri_publications_redirect_canonical', 10, 2);

/**
 * Send /page/N/ past the last page (or /page/1/) back to the fancy page.
 *
 * @return void
 */
function psyberri_publications_redirect_out_of_range(): void
{
	if (!psyberri_is_publications_page()) {
		return;
	}

	$current = psyberri_publications_current_page();

	// Always normalize /page/1/ to the base permalink.
	if (1 === absint(get_query_var('psyberri_pub_page'))) {
		wp_safe_redirect(psyberri_publications_page_url(1), 301);
		exit;
	}

	if ($current < 2) {
		return;
	}

	$total = psyberri_publications_total_pages();
	if ($current > $total) {
		wp_safe_redirect(psyberri_publications_page_url(1), 302);
		exit;
	}
}
add_action('template_redirect', 'psyberri_publications_redirect_out_of_range');

/**
 * Body class for continued list views.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function psyberri_publications_body_class(array $classes): array
{
	if (psyberri_is_publications_page() && psyberri_publications_current_page() > 1) {
		$classes[] = 'psyberri-publications-liste';
	}

	return $classes;
}
add_filter('body_class', 'psyberri_publications_body_class');

/**
 * Strip the native Query pagination on the fancy first page.
 *
 * @param string $block_content Rendered HTML.
 * @param array  $block         Parsed block.
 * @return string
 */
function psyberri_publications_strip_native_pagination(string $block_content, array $block): string
{
	if (!psyberri_is_publications_page() || psyberri_publications_current_page() > 1) {
		return $block_content;
	}

	return '';
}
add_filter('render_block_core/query-pagination', 'psyberri_publications_strip_native_pagination', 10, 2);

/**
 * On /page/N/, replace page content with the grid-only listing + classic nav.
 *
 * @param string $block_content Rendered HTML.
 * @param array  $block         Parsed block.
 * @return string
 */
function psyberri_publications_replace_content_on_list_pages(string $block_content, array $block): string
{
	if (!psyberri_is_publications_page() || psyberri_publications_current_page() < 2) {
		return $block_content;
	}

	return psyberri_publications_render_grid_page(psyberri_publications_current_page());
}
add_filter('render_block_core/post-content', 'psyberri_publications_replace_content_on_list_pages', 10, 2);

/**
 * Append fake next/previous nav under the fancy first page when needed.
 *
 * @param string $block_content Rendered HTML.
 * @param array  $block         Parsed block.
 * @return string
 */
function psyberri_publications_append_fake_nav(string $block_content, array $block): string
{
	if (!psyberri_is_publications_page() || psyberri_publications_current_page() > 1) {
		return $block_content;
	}

	if (psyberri_publications_total_pages() < 2) {
		return $block_content;
	}

	return $block_content . psyberri_publications_render_nav(1);
}
add_filter('render_block_core/post-content', 'psyberri_publications_append_fake_nav', 20, 2);

/**
 * Apply exclude / offset for the continued-list Query Loop only.
 *
 * @param array<string, mixed> $query WP_Query args.
 * @param WP_Block             $block Block instance.
 * @return array<string, mixed>
 */
function psyberri_publications_query_loop_vars(array $query, WP_Block $block): array
{
	$attrs = $block->attributes ?? [];
	if (($attrs['queryId'] ?? null) !== 915) {
		return $query;
	}

	if (!psyberri_is_publications_page() || psyberri_publications_current_page() < 2) {
		return $query;
	}

	$page = psyberri_publications_current_page();
	$exclude = psyberri_publications_page1_post_ids();

	$query['post__not_in'] = array_values(
		array_unique(
			array_merge(
				array_map('intval', $query['post__not_in'] ?? []),
				$exclude
			)
		)
	);
	$query['offset'] = ($page - 2) * PSYBERRI_PUBLICATIONS_PER_PAGE;
	$query['posts_per_page'] = PSYBERRI_PUBLICATIONS_PER_PAGE;
	// Offset + pagination interaction: we manage offset ourselves.
	$query['no_found_rows'] = false;

	return $query;
}
add_filter('query_loop_block_query_vars', 'psyberri_publications_query_loop_vars', 10, 2);

/**
 * Render the continued grid for page >= 2.
 */
function psyberri_publications_render_grid_page(int $page): string
{
	$exclude = psyberri_publications_page1_post_ids();
	$offset = ($page - 2) * PSYBERRI_PUBLICATIONS_PER_PAGE;

	$query_attrs = wp_json_encode(
		[
			'queryId'   => 915,
			'query'     => [
				'perPage'            => PSYBERRI_PUBLICATIONS_PER_PAGE,
				'pages'              => 0,
				'offset'             => $offset,
				'postType'           => 'post',
				'order'              => 'desc',
				'orderBy'            => 'date',
				'author'             => '',
				'search'             => '',
				'exclude'            => $exclude,
				'sticky'             => 'exclude',
				'inherit'            => false,
				'tax_query'          => [
					'relation' => 'OR',
					'queries'  => [
						[
							'id'               => 'psyberri-publications-liste',
							'taxonomy'         => 'category',
							'terms'            => ['Blog'],
							'include_children' => true,
							'operator'         => 'NOT IN',
						],
					],
				],
				'excludeCurrent'     => null,
				'disable_pagination' => true,
			],
			'namespace' => 'advanced-query-loop',
			'className' => 'tw-col-span-full ',
			'layout'    => ['type' => 'default'],
		],
		JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
	);

	if (!is_string($query_attrs)) {
		return '';
	}

	$markup = <<<HTML
<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|40"}}},"backgroundColor":"blush-peche","layout":{"type":"constrained"}} -->
<div class="wp-block-group has-blush-peche-background-color has-background" style="padding-top:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40)"><!-- wp:query {$query_attrs} -->
<div class="wp-block-query tw-col-span-full"><!-- wp:post-template {"className":"blog-grid","style":{"spacing":{"blockGap":"2.5vw"}},"layout":{"type":"grid","columnCount":3}} -->
<!-- wp:group {"style":{"spacing":{"blockGap":"0.5em"}},"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","style":{"border":{"radius":"6px"}}} /-->

<!-- wp:group {"style":{"typography":{"textTransform":"uppercase"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group" style="text-transform:uppercase"><!-- wp:post-terms {"term":"category","style":{"spacing":{"padding":{"top":"4px","bottom":"4px","left":"4px","right":"4px"}},"elements":{"link":{"color":{"text":"var:preset|color|noir"}}}},"backgroundColor":"yellow","textColor":"noir","fontSize":"x-small"} /--></div>
<!-- /wp:group -->

<!-- wp:post-title {"level":3,"isLink":true,"style":{"typography":{"lineHeight":"1.19","fontStyle":"normal","fontWeight":"400"},"elements":{"link":{"color":{"text":"var:preset|color|bleu-fonce"}}}},"textColor":"bleu-fonce","fontSize":"medium-large"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template -->

<!-- wp:query-no-results {"align":"center"} -->
<!-- wp:paragraph -->
<p>Aucun article disponible.</p>
<!-- /wp:paragraph -->
<!-- /wp:query-no-results --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
HTML;

	return do_blocks($markup) . psyberri_publications_render_nav($page);
}

/**
 * Classic previous / numbers / next navigation.
 */
function psyberri_publications_render_nav(int $current): string
{
	$total = psyberri_publications_total_pages();
	if ($total < 2) {
		return '';
	}

	$base = trailingslashit(psyberri_publications_page_url(1));
	$links = paginate_links(
		[
			'base'      => $base . '%_%',
			'format'    => 'page/%#%/',
			'current'   => $current,
			'total'     => $total,
			'prev_text' => __('Articles précédents', 'psyberri'),
			'next_text' => __('Articles suivants', 'psyberri'),
			'type'      => 'array',
			'mid_size'  => 1,
			'end_size'  => 1,
		]
	);

	if (!is_array($links) || [] === $links) {
		return '';
	}

	$page1_url = esc_url(psyberri_publications_page_url(1));
	$normalized = [];
	foreach ($links as $link) {
		// Force page 1 to the canonical URL (never /page/1/).
		$link = preg_replace(
			'#href=(["\'])[^"\']*?/page/1/?\1#',
			'href=$1' . $page1_url . '$1',
			$link
		) ?? $link;
		$normalized[] = $link;
	}

	$html  = '<nav class="wp-block-query-pagination alignwide psyberri-publications-nav" aria-label="' . esc_attr__('Pagination des publications', 'psyberri') . '">';
	$html .= '<div class="wp-block-query-pagination-numbers" style="display:flex;flex-wrap:wrap;gap:0.75rem;justify-content:space-between;width:100%;">';
	$html .= implode('', $normalized);
	$html .= '</div></nav>';

	return $html;
}
