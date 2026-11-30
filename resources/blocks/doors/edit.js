import { createElement as el } from '@wordpress/element';
import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';

const TEMPLATE = [
  ['bgl/door', { variant: 'primary' }],
  ['bgl/door', { variant: 'light' }],
];

/**
 * Editor view for the row of pathway doors.
 *
 * @return {Element} Editor element.
 */
export default function Edit() {
  const blockProps = useBlockProps({ className: 'bgl-doors' });
  const innerProps = useInnerBlocksProps(blockProps, {
    template: TEMPLATE,
    allowedBlocks: ['bgl/door'],
    orientation: 'horizontal',
  });

  return el('div', innerProps);
}
