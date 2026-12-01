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

import { containerEdit, fieldsEdit, serverEdit } from './lib/edits.js';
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
  'bgl/copyright': { edit: serverEdit('bgl/copyright', 'bgl-copyright'), save: saveNothing },
  'bgl/toc': { edit: serverEdit('bgl/toc', 'bgl-toc'), save: saveNothing },
  'bgl/attorneys': { edit: serverEdit('bgl/attorneys', 'bgl-attorneys'), save: saveNothing },
  'bgl/google-reviews': { edit: serverEdit('bgl/google-reviews', 'bgl-greviews'), save: saveNothing },
  'bgl/locations': { edit: serverEdit('bgl/locations', 'bgl-locations'), save: saveNothing },
  'bgl/attorney-list': { edit: serverEdit('bgl/attorney-list', 'bgl-attorney-list'), save: saveNothing },
  'bgl/topics': {
    edit: serverEdit('bgl/topics', 'bgl-topics', [['parent', __('Parent category (its slug)', 'sage')]]),
    save: saveNothing,
  },
  'bgl/latest-posts': {
    edit: serverEdit('bgl/latest-posts', 'bgl-posts', [
      ['category', __('Only this category (its slug, optional)', 'sage')],
    ]),
    save: saveNothing,
  },
  'bgl/contact-form': {
    edit: serverEdit('bgl/contact-form', 'bgl-form', [
      ['submitLabel', __('Button label', 'sage')],
      ['note', __('Privacy note under the button', 'sage')],
    ]),
    save: saveNothing,
  },
  'bgl/testimonial': {
    edit: fieldsEdit({
      className: 'bgl-testimonial',
      tagName: 'figure',
      fields: [
        ['quote', 'blockquote', __('The client’s approved words, exactly as given', 'sage')],
        ['name', 'strong', __('Client name, e.g. Sue W.', 'sage')],
        ['context', 'span', __('Who they are, e.g. Parent', 'sage')],
      ],
    }),
    save: saveNothing,
  },
  'bgl/key-points': {
    edit: containerEdit({
      className: 'bgl-keypoints',
      template: [
        ['core/heading', { level: 2, content: __('Key points', 'sage') }],
        ['core/list'],
      ],
      allowedBlocks: ['core/heading', 'core/list', 'core/paragraph'],
    }),
    save: saveInner,
  },
  'bgl/panel': {
    edit: containerEdit({
      className: 'bgl-panel',
      template: [
        ['core/heading', { level: 2, placeholder: __('Closing invitation', 'sage') }],
        ['core/paragraph', { placeholder: __('Which office to call, in a sentence.', 'sage') }],
        ['core/buttons'],
        ['bgl/offices'],
      ],
    }),
    save: saveInner,
  },
  'bgl/offices': {
    edit: containerEdit({
      className: 'bgl-offices',
      template: [['bgl/office'], ['bgl/office']],
      allowedBlocks: ['bgl/office'],
      orientation: 'horizontal',
    }),
    save: saveInner,
  },
  'bgl/office': {
    edit: fieldsEdit({
      className: 'bgl-office',
      tagName: 'section',
      fields: [
        ['name', 'h3', __('Office name, e.g. Wyomissing', 'sage')],
        ['practice', 'span', __('What this office handles', 'sage')],
        ['address', 'address', __('Street address', 'sage')],
        ['phone', 'span', __('Phone number', 'sage')],
        ['fax', 'span', __('Fax number', 'sage')],
        ['hours', 'span', __('Opening hours', 'sage')],
      ],
      settings: [
        [
          'mapEmbed',
          __('Google Maps embed address', 'sage'),
          __('Optional. In Google Maps choose Share, then Embed a map, and paste only the address inside src="…". Used on the Contact page instead of a key.', 'sage'),
        ],
      ],
    }),
    save: saveNothing,
  },
};

Object.entries(blocks).forEach(([name, settings]) => registerBlockType(name, settings));
