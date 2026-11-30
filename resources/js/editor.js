import domReady from '@wordpress/dom-ready';
import { getBlockType, unregisterBlockType } from '@wordpress/blocks';

import '../blocks/index.js';

domReady(() => {
  // Sections must be real blocks, so raw markup cannot be pasted into a page.
  if (getBlockType('core/html')) {
    unregisterBlockType('core/html');
  }
});
