import { __ } from '@wordpress/i18n';
import { createElement as el, Fragment } from '@wordpress/element';
import { InspectorControls, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';

const TEMPLATE = [
  ['core/heading', { level: 2, placeholder: __('Section heading', 'sage') }],
  ['core/paragraph', { placeholder: __('A sentence or two that sets up this section.', 'sage') }],
];

/**
 * Editor view for a full-width section band.
 *
 * @param {Object}   props               Block props.
 * @param {Object}   props.attributes    Saved attributes.
 * @param {Function} props.setAttributes Attribute setter.
 * @return {Element} Editor element.
 */
export default function Edit({ attributes, setAttributes }) {
  const { background } = attributes;
  const blockProps = useBlockProps({ className: `bgl-section bgl-section--${background}` });
  const innerProps = useInnerBlocksProps({ className: 'bgl-section__inner' }, { template: TEMPLATE });

  return el(
    Fragment,
    null,
    el(
      InspectorControls,
      null,
      el(
        PanelBody,
        { title: __('Background', 'sage') },
        el(SelectControl, {
          label: __('Band color', 'sage'),
          value: background,
          options: [
            { label: __('White', 'sage'), value: 'white' },
            { label: __('Pale blue', 'sage'), value: 'tint' },
            { label: __('Navy', 'sage'), value: 'navy' },
          ],
          onChange: (value) => setAttributes({ background: value }),
          __nextHasNoMarginBottom: true,
          __next40pxDefaultSize: true,
        })
      )
    ),
    el('section', blockProps, el('div', innerProps))
  );
}
