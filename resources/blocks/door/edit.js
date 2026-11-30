import { __ } from '@wordpress/i18n';
import { createElement as el, Fragment } from '@wordpress/element';
import { InspectorControls, RichText, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, TextControl, ToggleControl } from '@wordpress/components';

/** Text fields shown on the card, in reading order. */
const FIELDS = [
  ['title', __('Who is this for? e.g. My child needs help at school', 'sage')],
  ['text', __('What it covers, in a few words', 'sage')],
  ['label', __('Practice name', 'sage')],
  ['note', __('Office and phone number', 'sage')],
];

/**
 * Editor view for one pathway door.
 *
 * @param {Object}   props               Block props.
 * @param {Object}   props.attributes    Saved attributes.
 * @param {Function} props.setAttributes Attribute setter.
 * @return {Element} Editor element.
 */
export default function Edit({ attributes, setAttributes }) {
  const { url, variant } = attributes;
  const blockProps = useBlockProps({ className: `bgl-door bgl-door--${variant}` });

  return el(
    Fragment,
    null,
    el(
      InspectorControls,
      null,
      el(
        PanelBody,
        { title: __('Link', 'sage') },
        el(TextControl, {
          label: __('Page this door opens', 'sage'),
          type: 'url',
          value: url,
          placeholder: '/practice-areas/special-education/',
          onChange: (value) => setAttributes({ url: value }),
          __nextHasNoMarginBottom: true,
          __next40pxDefaultSize: true,
        }),
        el(ToggleControl, {
          label: __('Light style', 'sage'),
          checked: variant === 'light',
          onChange: (value) => setAttributes({ variant: value ? 'light' : 'primary' }),
          __nextHasNoMarginBottom: true,
        })
      )
    ),
    el(
      'div',
      blockProps,
      FIELDS.map(([key, placeholder]) =>
        el(RichText, {
          key,
          tagName: 'span',
          className: `bgl-door__${key}`,
          value: attributes[key],
          placeholder,
          allowedFormats: [],
          onChange: (value) => setAttributes({ [key]: value }),
        })
      )
    )
  );
}
