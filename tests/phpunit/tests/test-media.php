<?php

class Media_Test extends PLL_UnitTestCase {

	/**
	 * @param WP_UnitTest_Factory $factory
	 */
	public static function wpSetUpBeforeClass( WP_UnitTest_Factory $factory ) {
		parent::wpSetUpBeforeClass( $factory );

		self::create_language( 'en_US' );
		self::create_language( 'fr_FR' );
	}

	public function set_up() {
		parent::set_up();

		$options = self::create_options(
			array(
				'default_lang'  => 'en',
				'media_support' => true,
			)
		);

		$model                          = new PLL_Admin_Model( $options );
		$links_model                    = new PLL_Links_Default( $model );
		$this->pll_admin                = new PLL_Admin( $links_model );
		$this->pll_admin->filters_media = new PLL_Admin_Filters_Media( $this->pll_admin );
		$this->pll_admin->posts         = new PLL_CRUD_Posts( $this->pll_admin );
		$this->pll_admin->links         = new PLL_Admin_Links( $this->pll_admin );
		$this->pll_admin->sync          = new PLL_Admin_Sync( $this->pll_admin );

		$GLOBALS['polylang'] = $this->pll_admin; // FIXME We use PLL() in create_media_translation().
		self::require_api();
	}

	public function tear_down() {
		$this->remove_added_uploads();

		update_option( 'uploads_use_yearmonth_folders', 1 ); // Restore the default value.
		wp_upload_dir( null, true, true ); // We need to refresh the cache to make the option change effective.

		parent::tear_down();
	}

	public function test_upload() {
		$this->pll_admin->pref_lang = self::$model->get_language( 'fr' );

		$filename = __DIR__ . '/../data/image.jpg';
		$fr = self::factory()->attachment->create_upload_object( $filename );
		$this->assertEquals( $this->pll_admin->pref_lang->slug, self::$model->post->get_language( $fr )->slug );

		// cleanup
		wp_delete_attachment( $fr );
	}

	/**
	 * @ticket #2065
	 * @see https://github.com/polylang/polylang/issues/2065
	 *
	 * @testWith ["plupload_default_params"]
	 *           ["upload_post_params"]
	 *
	 * @param string $filter Filter of the upload parameters.
	 */
	public function test_upload_through_rest_api_from_media_library( $filter ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->pll_admin->pref_lang = self::$model->get_language( 'fr' );

		// Since WP 7.2, the media screens send their upload parameters in the body of a REST request (see `routeBatch()` in media-upload-pipeline.js).
		$params = apply_filters(
			$filter,
			array(
				'action'  => 'upload-attachment',
				'post_id' => 0,
			)
		);
		unset( $params['action'], $params['post_id'] );

		// The REST request is handled by a REST instance, not by the admin one.
		remove_action( 'add_attachment', array( $this->pll_admin->posts, 'set_default_language' ) );
		new PLL_Context_Rest( array( 'options' => array( 'media_support' => true ) ) );

		$request = new WP_REST_Request( 'POST', '/wp/v2/media' );
		$request->set_header( 'Content-Type', 'image/jpeg' );
		$request->set_header( 'Content-Disposition', 'attachment; filename=image.jpg' );
		$request->set_body( file_get_contents( __DIR__ . '/../data/image.jpg' ) );
		$request->set_body_params( $params );
		$response = $GLOBALS['wp_rest_server']->dispatch( $request );

		$this->assertSame( 201, $response->get_status() );
		$this->assertSame( 'fr', self::$model->post->get_language( $response->get_data()['id'] )->slug );
	}

	/**
	 * @ticket #2065
	 * @see https://github.com/polylang/polylang/issues/2065
	 */
	public function test_no_language_in_upload_params_of_media_attached_to_a_post() {
		$this->pll_admin->pref_lang = self::$model->get_language( 'fr' );

		$params = apply_filters( 'upload_post_params', array( 'post_id' => 12 ) );

		$this->assertArrayNotHasKey( 'lang', $params );
	}

	/**
	 * @ticket #2065
	 * @see https://github.com/polylang/polylang/issues/2065
	 *
	 * @testWith ["post.php"]
	 *           ["post-new.php"]
	 *           ["site-editor.php"]
	 *
	 * @param string $pagenow Current admin page.
	 */
	public function test_no_language_in_upload_params_where_the_language_filter_is_hidden( $pagenow ) {
		$GLOBALS['pagenow'] = $pagenow;

		$filters_media = new PLL_Admin_Filters_Media( $this->pll_admin );

		$this->assertFalse( has_filter( 'plupload_default_params', array( $filters_media, 'add_language_to_upload_params' ) ) );
		$this->assertFalse( has_filter( 'upload_post_params', array( $filters_media, 'add_language_to_upload_params' ) ) );
	}

	public function test_media_translation_and_delete_attachment() {
		$this->pll_admin->pref_lang = self::$model->get_language( 'en' );

		$filename = __DIR__ . '/../data/image.jpg';
		$en = self::factory()->attachment->create_upload_object( $filename );
		$fr = $this->pll_admin->model->post->create_media_translation( $en, 'fr' );

		$this->assertEquals( 'fr', self::$model->post->get_language( $fr )->slug );
		$this->assertEquals( self::$model->post->get_translation( $en, 'fr' ), $fr );

		$data = wp_get_attachment_metadata( $en );
		$uploads_dir = wp_upload_dir();
		$filename = $uploads_dir['basedir'] . '/' . $data['file'];

		// deleting a translation does not delete the file
		wp_delete_attachment( $en );
		$this->assertFileExists( $filename );

		// deleting all translations deletes the file
		wp_delete_attachment( $fr );
		$this->assertFileDoesNotExist( $filename );
	}

	public function test_create_media_translation_with_slashes() {
		$slash_2 = '\\\\';
		$en = self::factory()->attachment->create(
			array(
				'post_title'   => $slash_2,
				'post_content' => $slash_2,
				'post_excerpt' => $slash_2,
			)
		);
		add_post_meta( $en, '_wp_attachment_image_alt', $slash_2 );
		self::$model->post->set_language( $en, 'en' );

		$fr = $this->pll_admin->model->post->create_media_translation( $en, 'fr' );
		$post = get_post( $fr );
		$this->assertEquals( wp_unslash( $slash_2 ), $post->post_title );
		$this->assertEquals( wp_unslash( $slash_2 ), $post->post_content );
		$this->assertEquals( wp_unslash( $slash_2 ), $post->post_excerpt );
		$this->assertEquals( wp_unslash( $slash_2 ), get_post_meta( $fr, '_wp_attachment_image_alt', true ) );
	}

	public function test_delete_edited_image() {
		require_once ABSPATH . 'wp-admin/includes/image-edit.php';

		$this->pll_admin->pref_lang = self::$model->get_language( 'en' );

		$filter = self::set_upload_dir_time( '2026/04' );
		add_filter( 'upload_dir', $filter );

		$filename = __DIR__ . '/../data/big-image.jpg';
		$en = self::factory()->attachment->create_upload_object( $filename );
		$fr = $this->pll_admin->model->post->create_media_translation( $en, 'fr' );

		// Scale image.
		$_REQUEST = array(
			'do'      => 'scale',
			'fwidth'  => '2300',
			'fheight' => '1725',
		);

		wp_save_image( $en );
		$uploads_dir = wp_upload_dir();
		$filenames   = glob( "{$uploads_dir['path']}/big-image*" );
		remove_filter( 'upload_dir', $filter );
		$this->assertNotEmpty( $filenames );

		wp_delete_attachment( $en );
		foreach ( $filenames as $filename ) {
			$this->assertFileExists( $filename, 'Deleting a translation must not delete the files' );
		}

		wp_delete_attachment( $fr );
		foreach ( $filenames as $filename ) {
			$this->assertFileDoesNotExist( $filename, 'Deleting all translations must delete the files.' );
		}
	}

	public function test_delete_image_with_shared_filename() {
		$this->pll_admin->pref_lang = self::$model->get_language( 'en' );

		$filename = __DIR__ . '/../data/big-image.jpg';

		// Upload an image a long time ago.
		$filter = self::set_upload_dir_time( '2016/04' );
		add_filter( 'upload_dir', $filter );
		self::factory()->attachment->create_upload_object( $filename );
		remove_filter( 'upload_dir', $filter );

		// And a new one with the same name.
		$en = self::factory()->attachment->create_upload_object( $filename );
		$fr = $this->pll_admin->model->post->create_media_translation( $en, 'fr' );

		$uploads_dir = wp_upload_dir();
		$filenames   = glob( "{$uploads_dir['path']}/big-image*" );
		$this->assertNotEmpty( $filenames );

		wp_delete_attachment( $en );
		foreach ( $filenames as $filename ) {
			$this->assertFileExists( $filename, 'Deleting a translation must not delete the files' );
		}

		wp_delete_attachment( $fr );
		foreach ( $filenames as $filename ) {
			$this->assertFileDoesNotExist( $filename, 'Deleting all translations must delete the files.' );
		}
	}

	public function test_delete_image_without_subdir() {
		update_option( 'uploads_use_yearmonth_folders', 0 );
		wp_upload_dir( null, true, true ); // We need to refresh the cache to make the option change effective.

		$this->pll_admin->pref_lang = self::$model->get_language( 'en' );

		$filename = __DIR__ . '/../data/big-image.jpg';

		$en = self::factory()->attachment->create_upload_object( $filename );
		$fr = $this->pll_admin->model->post->create_media_translation( $en, 'fr' );

		$uploads_dir = wp_upload_dir();
		$filenames   = glob( "{$uploads_dir['path']}/big-image*" );
		$this->assertNotEmpty( $filenames );

		wp_delete_attachment( $en );
		foreach ( $filenames as $filename ) {
			$this->assertFileExists( $filename, 'Deleting a translation must not delete the files' );
		}

		wp_delete_attachment( $fr );
		foreach ( $filenames as $filename ) {
			$this->assertFileDoesNotExist( $filename, 'Deleting all translations must delete the files.' );
		}
	}

	public function test_delete_non_image_media() {
		$this->pll_admin->pref_lang = self::$model->get_language( 'en' );

		$filename = __DIR__ . '/../data/sample.txt';

		$en = self::factory()->attachment->create_upload_object( $filename );
		$fr = $this->pll_admin->model->post->create_media_translation( $en, 'fr' );

		$uploads_dir = wp_upload_dir();
		$filename    = "{$uploads_dir['path']}/sample.txt";

		wp_delete_attachment( $en );
		$this->assertFileExists( $filename, 'Deleting a translation must not delete the files' );

		wp_delete_attachment( $fr );
		$this->assertFileDoesNotExist( $filename, 'Deleting all translations must delete the files.' );
	}

	public function test_media_translation_request_denies_unreadable_attachment() {
		$author = self::factory()->user->create( array( 'role' => 'author' ) );
		wp_set_current_user( $author );
		$this->pll_admin->links = new PLL_Admin_Links( $this->pll_admin );

		$private_parent = self::factory()->post->create(
			array(
				'post_status' => 'private',
				'post_author' => 1,
			)
		);
		$attachment = self::factory()->attachment->create(
			array(
				'post_parent' => $private_parent,
				'post_author' => 1,
			)
		);
		self::$model->post->set_language( $attachment, 'en' );

		$_GET = array(
			'action'     => 'translate_media',
			'from_media' => $attachment,
			'new_lang'   => 'fr',
			'_wpnonce'   => wp_create_nonce( 'translate_media' ),
		);
		$_REQUEST = $_GET;

		$this->assertEmpty( $this->pll_admin->links->get_data_from_new_media_translation_request() );
	}

	public function test_media_translation_request_allows_own_attachment() {
		$author = self::factory()->user->create( array( 'role' => 'author' ) );
		wp_set_current_user( $author );
		$this->pll_admin->links = new PLL_Admin_Links( $this->pll_admin );

		$attachment = self::factory()->attachment->create(
			array(
				'post_author' => $author,
				'post_status' => 'inherit',
			)
		);
		self::$model->post->set_language( $attachment, 'en' );

		$_GET = array(
			'action'     => 'translate_media',
			'from_media' => $attachment,
			'new_lang'   => 'fr',
			'_wpnonce'   => wp_create_nonce( 'translate_media' ),
		);
		$_REQUEST = $_GET;

		$data = $this->pll_admin->links->get_data_from_new_media_translation_request();

		$this->assertSame( $attachment, $data['from_post']->ID );
		$this->assertSame( 'fr', $data['new_lang']->slug );
	}

	public function test_media_translation_request_rejects_non_attachment() {
		wp_set_current_user( 1 );

		$from = self::factory()->post->create();
		self::$model->post->set_language( $from, 'en' );

		$_GET = array(
			'action'     => 'translate_media',
			'from_media' => $from,
			'new_lang'   => 'fr',
			'_wpnonce'   => wp_create_nonce( 'translate_media' ),
		);
		$_REQUEST = $_GET;

		$this->assertEmpty( $this->pll_admin->links->get_data_from_new_media_translation_request() );
	}

	protected static function set_upload_dir_time( $time ) {
		return static function ( $upload ) use ( $time ) {
			$time = '/' . trim( $time, '/' );

			$upload['path']   = $upload['basedir'] . $time;
			$upload['url']    = $upload['baseurl'] . $time;
			$upload['subdir'] = $time;
			return $upload;
		};
	}
}
