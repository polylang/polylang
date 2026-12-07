<?php
/**
 * @package Polylang
 */

use WP_Syntex\Polylang\Options\Options;

/**
 * Applies modifications to the given rules.
 *
 * @since 3.9.4
 */
class PLL_Links_Directory_Rules {
	/**
	 * @var PLL_Model
	 */
	private PLL_Model $model;

	/**
	 * @var Options
	 */
	private Options $options;

	/**
	 * @var string
	 */
	private string $filter;

	/**
	 * The name of the rewrite rules to always modify.
	 *
	 * @var string[]
	 */
	private array $always_rewrite;

	/**
	 * @var string
	 */
	private string $slugs_pattern;

	/**
	 * @var false|string
	 */
	private $archive_post_type = false;

	/**
	 * Constructor.
	 *
	 * @since 3.9.4
	 *
	 * @param PLL_Model $model          Instance of `PLL_Model`.
	 * @param string    $filter         Partial name of the current filter.
	 * @param string[]  $always_rewrite The name of the rewrite rules to always modify.
	 * @param string    $slugs_pattern  Pattern matching the language slugs.
	 */
	public function __construct( PLL_Model &$model, string $filter, array $always_rewrite, string $slugs_pattern ) {
		$this->model          = &$model;
		$this->options        = $model->options;
		$this->filter         = $filter;
		$this->always_rewrite = $always_rewrite;
		$this->slugs_pattern  = $slugs_pattern;
	}

	/**
	 * Maybe adds rules to the given list.
	 *
	 * @since 3.9.4
	 *
	 * @param string[] $new_rules Array of new rules.
	 * @param string   $key       Array key of the rule.
	 * @param string   $rule      Rule.
	 * @return string[]
	 */
	public function maybe_add_rules( array $new_rules, string $key, string $rule ): array {
		// Special case for translated post types and taxonomies to allow canonical redirection.
		if ( $this->should_add_rules_for_canonical_redirections() ) {
			if ( ! empty( $this->slugs_pattern ) && $this->should_modify_rewrite_rule( $key, $rule ) ) {
				$new_rules = $this->add_language_rule( $new_rules, $key, $rule );
			}
		}
		// Rewrite rules filtered by language.
		elseif ( $this->should_add_rules_by_language( $rule ) ) {
			if ( $this->should_modify_rewrite_rule( $key, $rule ) ) {
				if ( ! empty( $this->slugs_pattern ) ) {
					$new_rules = $this->add_language_rule( $new_rules, $key, $rule );
				}

				if ( $this->options->get( 'hide_default' ) ) {
					$new_rules[ $key ] = str_replace( '?', sprintf( '?lang=%s&', $this->options->get( 'default_lang' ) ), $rule );
				}

				// No unmodified rules.
				return $new_rules;
			}
		}

		$new_rules[ $key ] = $rule;
		return $new_rules;
	}

	/**
	 * Tells if Polylang should add rewrite rules for translated post types and taxonomies to allow canonical redirection.
	 *
	 * @since 3.9.4
	 *
	 * @return bool
	 */
	private function should_add_rules_for_canonical_redirections(): bool {
		return $this->options->get( 'force_lang' ) && in_array( $this->filter, array_merge( $this->model->get_translated_post_types(), $this->model->get_translated_taxonomies() ) );
	}

	/**
	 * Tells if Polylang should add rewrite rules to filter by language.
	 * This also sets the `$archive_post_type` property to the post type detected in the rule if it's an archive rule.
	 *
	 * @since 3.9.4
	 *
	 * @param string $rule Rewrite rule.
	 * @return bool
	 */
	private function should_add_rules_by_language( string $rule ): bool {
		if ( 'rewrite_rules_array' !== $this->filter && $this->options->get( 'force_lang' ) ) {
			return true;
		}

		if ( in_array( $this->filter, $this->always_rewrite, true ) ) {
			return true;
		}

		if ( in_array( $this->filter, $this->model->get_filtered_taxonomies(), true ) ) {
			return true;
		}

		return $this->is_custom_post_type_from_archive_rule( $rule );
	}

	/**
	 * Tells if the given rule corresponds to a custom post type archive page.
	 * This also sets the `$archive_post_type` property to the post type detected in the rule if it's an archive rule.
	 *
	 * @since 3.9.4
	 *
	 * @param string $rule Rewrite rule.
	 * @return bool
	 */
	private function is_custom_post_type_from_archive_rule( string $rule ): bool {
		/*
		 * `name=` means it's not an archive page.
		 * `random=1` means it's a "random" page, which has already been processed in the filter `random_rewrite_rules`.
		 */
		if ( function_exists( 'wp_is_random_content_redirect_enabled' ) && wp_is_random_content_redirect_enabled() ) { /** Backward compatibility with WP < 7.2. */
			$pattern = '/[\?&](name=|random=1)/';
		} else {
			$pattern = '/[\?&]name=/';
		}

		if ( preg_match( $pattern, $rule ) ) {
			return false;
		}

		$post_types = array_intersect( $this->model->get_translated_post_types(), get_post_types( array( '_builtin' => false ) ) );

		if ( empty( $post_types ) ) {
			return false;
		}

		/*
		 * Matches:
		 * - index.php?foo=1&post_type=book&bar=1
		 * - index.php?foo=1&post_type=book
		 * - index.php?post_type=book&bar=1
		 * - index.php?post_type=book
		 * Does not match (`book` is in the list, `book_foo` starts with `book` but is not in the list):
		 * - index.php?foo_post_type=book
		 * - index.php?post_type=book_foo
		 */
		$post_type_pattern = sprintf( '/[\?&]post_type=(%s)(&|$)/', implode( '|', $post_types ) );

		if ( ! preg_match( $post_type_pattern, $rule, $matches ) ) {
			return false;
		}

		$this->archive_post_type = $matches[1];
		return true;
	}

	/**
	 * Tells if Polylang is allowed to modify the rewrite rule.
	 *
	 * @since 3.9.4
	 *
	 * @param string $key  Array key of the rule.
	 * @param string $rule Rule.
	 * @return bool
	 */
	private function should_modify_rewrite_rule( string $key, string $rule ): bool {
		/**
		 * Filters the rewrite rules to modify.
		 *
		 * @since 1.9.1
		 *
		 * @param bool        $modify  Whether to modify or not the rule, defaults to true.
		 * @param array       $rule    Original rewrite rule.
		 * @param string      $filter  Current set of rules being modified.
		 * @param string|bool $archive Custom post post type archive name or false if it is not a cpt archive.
		 */
		return (bool) apply_filters( 'pll_modify_rewrite_rule', true, array( $key => $rule ), $this->filter, $this->archive_post_type );
	}

	/**
	 * Adds language rule to the given array of rules..
	 *
	 * @since 3.9.4
	 *
	 * @param array  $new_rules Array of rules.
	 * @param string $key       Array key of the rule.
	 * @param string $rule      Rule.
	 * @return array
	 */
	private function add_language_rule( array $new_rules, string $key, string $rule ): array {
		global $wp_rewrite;

		$new_key = $this->slugs_pattern . str_replace( $wp_rewrite->root, '', ltrim( $key, '^' ) );
		$new_rules[ $new_key ] = str_replace(
			array( '[8]', '[7]', '[6]', '[5]', '[4]', '[3]', '[2]', '[1]', '?' ),
			array( '[9]', '[8]', '[7]', '[6]', '[5]', '[4]', '[3]', '[2]', '?lang=$matches[1]&' ),
			$rule
		);
		return $new_rules;
	}
}
