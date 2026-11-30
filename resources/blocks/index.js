/**
 * Editor registration for the theme's blocks.
 *
 * The server registers each block from its block.json (app/blocks.php), so only the
 * edit and save functions are added here. Rendering happens in Blade.
 */
import { registerBlockType } from '@wordpress/blocks';
import { createElement as el } from '@wordpress/element';
import { InnerBlocks } from '@wordpress/block-editor';

import hero from './hero/block.json';
import HeroEdit from './hero/edit.js';
import doors from './doors/block.json';
import DoorsEdit from './doors/edit.js';
import door from './door/block.json';
import DoorEdit from './door/edit.js';

/** Blocks with inner blocks save only those; the wrapper comes from Blade. */
const saveInner = () => el(InnerBlocks.Content);

registerBlockType(hero.name, { edit: HeroEdit, save: saveInner });
registerBlockType(doors.name, { edit: DoorsEdit, save: saveInner });
registerBlockType(door.name, { edit: DoorEdit, save: () => null });
