/**
 * Register language switcher block.
 */

/**
 * WordPress dependencies
 */
import { registerBlockType } from '@wordpress/blocks';

/**
 * Internal dependencies
 */
import { polylangPictogram } from '@wpsyntex/polylang-react-library';

import deprecated from './deprecated';
import { Edit } from './edit';
import metadata from '../../../../src/modules/Blocks/Language_Switcher/Standard/block.json';

registerBlockType( metadata.name, {
	icon: polylangPictogram,
	edit: Edit,
	deprecated,
} );
