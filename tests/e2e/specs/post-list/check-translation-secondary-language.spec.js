// @ts-check
// Working on https://github.com/polylang/polylang-pro/issues/3034
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { createLanguage, deleteAllLanguages } from '@wpsyntex/e2e-test-utils';

test.describe( 'Check Post language on Block Editor', { tag: [ '@pre-release' ] }, () => {
	let englishPost;
	/**
	 * Before all tests:
	 *     - Create en_US and fr_FR languages.
	 *     - Create an English post.
	 */
	test.beforeAll( async ( { requestUtils } ) => {
		await createLanguage( requestUtils, 'en_US' );
		await createLanguage( requestUtils, 'fr_FR' );

		englishPost = await requestUtils.createPost( {
			title: 'An English Post',
			status: 'publish',
			lang: 'en',
		} );
	} );

	/**
	 * Reset after all tests.
	 */
	test.afterAll( async ( { requestUtils } ) => {
		await deleteAllLanguages( requestUtils );
		await requestUtils.deleteAllPosts();
	} );

	/**
	 * Tests that the block editor opens for the FR translation when clicking the "+" sign.
	 *
	 * Prerequisite:
	 * - 2 languages (EN, FR).
	 * - 1 English post.
	 *
	 * Steps:
	 * - Edit your English post.
	 * - Click on the "+" sign in the Polylang metabox ("Add a translation in Français").
	 *
	 * Expected behaviour:
	 * - The block editor opens with the language set to Français.
	 * - The title field is visible and can be edited.
	 */
	test( 'The block editor opens for the FR translation', async ( { admin, editor, page } ) => {
		await admin.visitAdminPage( 'post.php', `post=${ englishPost.id }&action=edit` );

		// Trigger navigation and wait for it to settle.
		await page.getByRole( 'link', { name: 'Add a translation in Français' } ).click();

		await page.waitForURL(
			/\/wp-admin\/post-new\.php\?post_type=post&from_post=\d+&new_lang=fr&_wpnonce=\w+/
		);
		expect( new URL( page.url() ).searchParams.get( 'from_post' ) ).toBe(
			String( englishPost.id )
		);

		// Verify that the language of this new post is indeed FR: FR should be selected in the pll_post_lang_choice field of the language metabox
		await expect( page.getByRole( 'combobox', { name: 'Language' } ) ).toHaveValue( 'fr' );

		await page
			.locator( 'iframe[name="editor-canvas"]' )
			.contentFrame()
			.getByRole( 'textbox', { name: 'Add title' } )
			.fill( 'My FR Post' );

		await page.evaluate( async () => {
			await window.wp.data.dispatch( 'core/editor' ).savePost();
		} );

		await expect(
			page.getByTestId( 'snackbar' ).filter( { hasText: 'Draft saved.' } )
		).toBeVisible();

		// The French post is correctly linked to the English post
		await expect( page.getByRole( 'textbox', { name: 'Translation' } ) ).toHaveValue(
			'An English Post'
		);

		const frenchPost = await page.evaluate( () => {
			return window.wp.data.select( 'core/editor' ).getCurrentPost();
		} );

		// Slug in document settings (not getCurrentPost().slug on drafts).
		// WP 7.2+: label "Slug" and value are separate nodes; a11y tree concatenates them.
		await editor.openDocumentSettingsSidebar();
		await expect( page.getByRole( 'button', { name: 'Edit Slug' } ) ).toBeVisible();
		await expect( page.getByRole( 'tabpanel', { name: 'Post' } ) ).toContainText( 'my-fr-post' );

		// No content is “orphaned” after the translation is created. The English and French posts are properly linked via the translation.
		await admin.visitAdminPage( 'edit.php' );

		// No duplicate created: one FR edit link on the EN row, pointing at the saved translation.
		const englishRow = page.getByRole( 'row', { name: /An English Post/ } );
		const frEdit = englishRow.getByRole( 'link', {
			name: 'Edit the translation in Français',
		} );
		await expect( frEdit ).toHaveCount( 1 );
		await expect( frEdit ).toHaveAttribute(
			'href',
			expect.stringContaining( `post=${ frenchPost.id }&action=edit` )
		);
	} );
} );

test.describe( 'Check Post language on Classic Editor', { tag: [ '@pre-release' ] }, () => {
	let englishPost;
	/**
	 * Before all tests:
	 *     - Create en_US and fr_FR languages.
	 *     - Create an English post.
	 */
	test.beforeAll( async ( { requestUtils } ) => {
		await requestUtils.activatePlugin( 'force-classic-editor' );
		await createLanguage( requestUtils, 'en_US' );
		await createLanguage( requestUtils, 'fr_FR' );

		englishPost = await requestUtils.createPost( {
			title: 'An English Post',
			status: 'publish',
			lang: 'en',
		} );
	} );

	/**
	 * Reset after all tests.
	 */
	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deactivatePlugin( 'force-classic-editor' );
		await deleteAllLanguages( requestUtils );
		await requestUtils.deleteAllPosts();
	} );

	/**
	 * Tests that the classic editor opens for the FR translation when clicking the "+" sign.
	 *
	 * Prerequisite:
	 * - 2 languages (EN, FR).
	 * - 1 English post.
	 *
	 * Steps:
	 * - Edit your English post.
	 * - Click on the "+" sign in the Polylang metabox ("Add a translation in Français").
	 *
	 * Expected behaviour:
	 * - The block editor opens with the language set to Français.
	 * - The title field is visible and can be edited.
	 */
	test( 'The classic editor opens for the FR translation', async ( { admin, page } ) => {
		await admin.visitAdminPage( 'post.php', `post=${ englishPost.id }&action=edit` );

		// Trigger navigation and wait for it to settle.
		await page.getByRole( 'link', { name: 'Add a translation in Français' } ).click();

		await page.waitForURL(
			/\/wp-admin\/post-new\.php\?post_type=post&from_post=\d+&new_lang=fr&_wpnonce=\w+/
		);
		expect( new URL( page.url() ).searchParams.get( 'from_post' ) ).toBe(
			String( englishPost.id )
		);

		// Verify that the language of this new post is indeed FR: FR should be selected in the pll_post_lang_choice field of the language metabox
		await expect( page.getByRole( 'combobox', { name: 'Language' } ) ).toHaveValue( 'fr' );

		const titleField = page.getByRole( 'textbox', { name: 'Add title' } );
		await titleField.fill( 'My FR Post' );
		await titleField.blur();

		const publishButton = page.getByRole( 'button', { name: 'Publish', exact: true } );
		await expect( publishButton ).toBeEnabled();
		// Classic editor keeps nudging the publish box (autosave / permalink UI) — avoid endless “stable” waits.
		await Promise.all( [
			page.waitForURL( /\/wp-admin\/post\.php\?post=\d+&action=edit.*/ ),
			publishButton.click( { force: true } ),
		] );

		const frenchPostId = Number( new URL( page.url() ).searchParams.get( 'post' ) );
		// The French post is correctly linked to the English post
		await expect( page.getByRole( 'textbox', { name: 'Translation' } ) ).toHaveValue(
			'An English Post'
		);

		// Slug appears twice in the classic permalink UI; either match is fine.
		await expect( page.getByText( 'my-fr-post', { exact: true } ).first() ).toBeVisible();

		// No content is “orphaned” after the translation is created. The English and French posts are properly linked via the translation.
		await admin.visitAdminPage( 'edit.php' );
		await expect(
			page.getByRole( 'link', {
				name: 'Edit the translation in Français',
			} )
		).toBeVisible();

		// No duplicate created
		const href = await page
			.getByRole( 'link', {
				name: ' Edit the translation in Français',
			} )
			.getAttribute( 'href' );
		expect( href ).toContain( `/wp-admin/post.php?post=${ frenchPostId }&action=edit` );
	} );
} );
