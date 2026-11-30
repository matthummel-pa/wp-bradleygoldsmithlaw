/**
 * Editor registration for the theme's blocks.
 *
 * The server registers each block from its block.json (app/blocks.php), so only the
 * edit and save functions are added here. Rendering happens in Blade.
 */
import { __ } from '@wordpress/i18n';
import { registerBlockType } from '@wordpress/blocks';
import { createElement as el } from '@wordpress/element';
import { InnerBlocks } from '@wordpress/block-editor';

import { containerEdit, fieldsEdit } from './lib/edits.js';
import HeroEdit from './hero/edit.js';
import DoorsEdit from './doors/edit.js';
import DoorEdit from './door/edit.js';
import SectionEdit from './section/edit.js';

/** Blocks with inner blocks save only those; the wrapper comes from Blade. */
const saveInner = () => el(InnerBlocks.Content);
const saveNothing = () => null;

const three = (name) => [[name], [name], [name]];

const blocks = {
  'bgl/hero': { edit: HeroEdit, save: saveInner },
  'bgl/doors': { edit: DoorsEdit, save: saveInner },
  'bgl/door': { edit: DoorEdit, save: saveNothing },
  'bgl/section': { edit: SectionEdit, save: saveInner },
  'bgl/facts': {
    edit: containerEdit({
      className: 'bgl-facts',
      tagName: 'ul',
      template: three('bgl/fact'),
      allowedBlocks: ['bgl/fact'],
      orientation: 'horizontal',
    }),
    save: saveInner,
  },
  'bgl/fact': {
    edit: fieldsEdit({
      className: 'bgl-fact',
      tagName: 'li',
      hasIcon: true,
      fields: [
        ['title', 'strong', __('Short fact', 'sage')],
        ['text', 'span', __('A few supporting words', 'sage')],
      ],
    }),
    save: saveNothing,
  },
  'bgl/steps': {
    edit: containerEdit({
      className: 'bgl-steps',
      tagName: 'ol',
      template: three('bgl/step'),
      allowedBlocks: ['bgl/step'],
      orientation: 'horizontal',
    }),
    save: saveInner,
  },
  'bgl/step': {
    edit: fieldsEdit({
      className: 'bgl-step',
      tagName: 'li',
      hasIcon: true,
      fields: [
        ['title', 'h3', __('What happens in this step', 'sage')],
        ['text', 'p', __('One or two plain sentences.', 'sage')],
      ],
    }),
    save: saveNothing,
  },
  'bgl/cards': {
    edit: containerEdit({
      className: 'bgl-cards',
      template: three('bgl/card'),
      allowedBlocks: ['bgl/card'],
      orientation: 'horizontal',
    }),
    save: saveInner,
  },
  'bgl/card': {
    edit: fieldsEdit({
      className: 'bgl-card',
      hasIcon: true,
      hasUrl: true,
      fields: [
        ['label', 'span', __('Practice name', 'sage')],
        ['title', 'span', __('The visitor’s situation, in their words', 'sage')],
        ['text', 'span', __('One short line', 'sage')],
        ['linkText', 'span', __('Learn more', 'sage')],
      ],
    }),
    save: saveNothing,
  },
};

Object.entries(blocks).forEach(([name, settings]) => registerBlockType(name, settings));
