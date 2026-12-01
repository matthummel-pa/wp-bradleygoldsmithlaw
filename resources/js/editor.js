import domReady from '@wordpress/dom-ready';
import { addFilter } from '@wordpress/hooks';
import { getBlockType, unregisterBlockType } from '@wordpress/blocks';

import '../blocks/index.js';
import './attorney-panel.js';

/**
 * Sections must be real blocks, so the Custom HTML block is taken out of the inserter.
 * Core blocks can register before or after this script runs, so both cases are handled:
 * the filter hides it when it registers later, and domReady removes it when it already has.
 */
addFilter('blocks.registerBlockType', 'bgl/hide-custom-html', (settings, name) =>
  name === 'core/html'
    ? { ...settings, supports: { ...settings.supports, inserter: false } }
    : settings
);

domReady(() => {
  if (getBlockType('core/html')) {
    unregisterBlockType('core/html');
  }
});
