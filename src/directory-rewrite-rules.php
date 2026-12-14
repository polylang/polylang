<?php
/**
 * @package Polylang
 */

use WP_Syntex\Polylang\Options\Options;

/**
 * Applies modifications to rewrite rules when the language is determined by the directory slug in URL.
 *
 * @since 4.0
 */
class PLL_Directory_Rewrite_Rules {
	/**
	 * @var string[]
	 */
	private array $rules;

	/**
	 * @var PLL_Model
	 */
	private PLL_Model $model;

	/**
	 * @var Options
	 */
	private Options $options;

	/**
	 * @var string[]
	 */
	private array $always_rewrite;

	/**
	 * @var string
	 */
	private string $filter;

	/**
	 * @var string
	 */
	private string $slugs_pattern;
	/**
	 * Constructor.
	 *
	 * @since 4.0
	 *
	 * @param string[]  $rules          Rewrite rules.
	 * @param PLL_Model $model          Instance of `PLL_Model`.
	 * @param string[]  $always_rewrite The name of the rewrite rules to always modify.
	 */
	public function __construct( array $rules, PLL_Model $model, array $always_rewrite ) {
		$this->rules          = $rules;
		$this->model          = $model;
		$this->options        = $model->options;
		$this->always_rewrite = $always_rewrite;
		$this->filter         = str_replace( '_rewrite_rules', '', (string) current_filter() );
		$this->slugs_pattern  = $this->get_language_slugs_pattern();
	}

	/**
	 * Returns the rules modified by the instance.
	 *
	 * @since 4.0
	 *
	 * @return string[]
	 *
	 * @phpstan-return array<string, string>
	 */
	public function get(): array {
		global $wp_rewrite;

		$new_rules = array();

		foreach ( $this->rules as $key => $rule ) {
			if ( ! is_string( $rule ) || ! is_string( $key ) ) {
				// Protection against a bug in Sendinblue for WooCommerce. See: https://wordpress.org/support/topic/bug-introduced-in-rewrite-rules/
				continue;
			}

			// Special case for translated post types and taxonomies to allow canonical redirection.
			if ( $this->should_add_rules_for_canonical_redirections() ) {
				if ( ! empty( $this->slugs_pattern ) && $this->should_modify_rewrite_rule( $key, $rule ) ) {
					$new_rules = $this->add_language_rule( $new_rules, $key, $rule );
				}
			}
			// Rewrite rules filtered by language, depending on the current filter.
			elseif ( $this->should_add_rules_from_filter() ) {
				if ( $this->should_modify_rewrite_rule( $key, $rule ) ) {
					$new_rules = $this->add_language_rule( $new_rules, $key, $rule );
					$new_rules = $this->add_default_language_rule( $new_rules, $key, $rule );
					// Return here, no unmodified rule.
					continue;
				}
			} else {
				$archive_post_type = $this->get_post_type_from_archive_rule( $rule );

				// Rewrite rules filtered by language, depending on the current post type.
				if ( ! empty( $archive_post_type ) && $this->should_modify_rewrite_rule( $key, $rule, $archive_post_type ) ) {
					$new_rules = $this->add_language_rule( $new_rules, $key, $rule );
					$new_rules = $this->add_default_language_rule( $new_rules, $key, $rule );
					// Return here, no unmodified rule.
					continue;
				}
			}

			// Unmodified rule.
			$new_rules[ $key ] = $rule;
		}

		// The home rewrite rule.
		if ( 'root' == $this->filter && ! empty( $this->slugs_pattern ) ) {
			$new_rules[ $this->slugs_pattern . '?$' ] = $wp_rewrite->index . '?lang=$matches[1]';
		}

		return $new_rules;
	}

	/**
	 * Returns the pattern that matches the language slugs.
	 *
	 * @since 4.0
	 *
	 * @return string
	 */
	private function get_language_slugs_pattern(): string {
		global $wp_rewrite;

		$languages = $this->model->languages->get_list( array( 'fields' => 'slug' ) );

		if ( $this->options->get( 'hide_default' ) ) {
			$languages = array_diff( $languages, array( $this->options->get( 'default_lang' ) ) );
		}

		if ( empty( $languages ) ) {
			return '';
		}

		$pattern = $wp_rewrite->root;

		if ( ! $this->options->get( 'rewrite' ) ) {
			$pattern .= 'language/';
		}

		return $pattern . '(' . implode( '|', $languages ) . ')/';
	}

	/**
	 * Tells if Polylang should add rewrite rules for translated post types and taxonomies to allow canonical redirection.
	 *
	 * @since 4.0
	 *
	 * @return bool
	 */
	private function should_add_rules_for_canonical_redirections(): bool {
		return $this->options->get( 'force_lang' ) && in_array( $this->filter, array_merge( $this->model->get_translated_post_types(), $this->model->get_translated_taxonomies() ) );
	}

	/**
	 * Tells if Polylang should add rewrite rules, depending on the current filter.
	 *
	 * @since 4.0
	 *
	 * @return bool
	 */
	private function should_add_rules_from_filter(): bool {
		if ( 'rewrite_rules_array' !== $this->filter && $this->options->get( 'force_lang' ) ) {
			return true;
		}

		if ( in_array( $this->filter, $this->always_rewrite, true ) ) {
			return true;
		}

		if ( in_array( $this->filter, $this->model->get_filtered_taxonomies(), true ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Returns the post type from the given rule if the rule corresponds to a custom post type archive page.
	 *
	 * @since 4.0
	 *
	 * @param string $rule Rule.
	 * @return string|false The post type or false if the rule does not correspond to a CPT archive.
	 */
	private function get_post_type_from_archive_rule( string $rule ) {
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

		return $matches[1];
	}

	/**
	 * Tells if Polylang is allowed to modify the rewrite rule.
	 *
	 * @since 4.0
	 *
	 * @param string       $key               Array key of the rule.
	 * @param string       $rule              Rule.
	 * @param string|false $archive_post_type Optional. Custom post post type archive name or false if it is not a CPT
	 *                                        archive. Default is `false`.
	 * @return bool
	 */
	private function should_modify_rewrite_rule( string $key, string $rule, $archive_post_type = false ): bool {
		/**
		 * Filters the rewrite rules to modify.
		 *
		 * @since 1.9.1
		 *
		 * @param bool         $modify            Whether to modify or not the rule, defaults to true.
		 * @param array        $rule              Original rewrite rule.
		 * @param string       $filter            Current set of rules being modified.
		 * @param string|false $archive_post_type Custom post post type archive name or false if it is not a CPT archive.
		 */
		return (bool) apply_filters( 'pll_modify_rewrite_rule', true, array( $key => $rule ), $this->filter, $archive_post_type );
	}

	/**
	 * Adds language rule to the given array of rules.
	 *
	 * @since 4.0
	 *
	 * @param string[] $rules Array of rules.
	 * @param string   $key       Array key of the rule.
	 * @param string   $rule      Rule.
	 * @return string[]
	 */
	private function add_language_rule( array $rules, string $key, string $rule ): array {
		global $wp_rewrite;

		if ( empty( $this->slugs_pattern ) ) {
			return $rules;
		}

		$new_key = $this->slugs_pattern . str_replace( $wp_rewrite->root, '', ltrim( $key, '^' ) );
		$rules[ $new_key ] = str_replace(
			array( '[8]', '[7]', '[6]', '[5]', '[4]', '[3]', '[2]', '[1]', '?' ),
			array( '[9]', '[8]', '[7]', '[6]', '[5]', '[4]', '[3]', '[2]', '?lang=$matches[1]&' ),
			$rule
		);

		return $rules;
	}

	/**
	 * Adds the language rule for the default language.
	 *
	 * @since 4.0
	 *
	 * @param string[] $rules Array of rules.
	 * @param string   $key   Array key of the rule.
	 * @param string   $rule  Rule.
	 * @return string[]
	 */
	private function add_default_language_rule( array $rules, string $key, string $rule ): array {
		if ( ! $this->options->get( 'hide_default' ) ) {
			return $rules;
		}

		$rules[ $key ] = str_replace(
			'?',
			sprintf( '?lang=%s&', $this->options->get( 'default_lang' ) ),
			$rule
		);

		return $rules;
	}
}
