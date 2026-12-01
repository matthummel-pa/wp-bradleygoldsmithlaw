import { __ } from '@wordpress/i18n';
import { createElement as el, Fragment } from '@wordpress/element';
import {
  InspectorControls,
  MediaUpload,
  MediaUploadCheck,
  useBlockProps,
  useInnerBlocksProps,
} from '@wordpress/block-editor';
import { Button, PanelBody, ToggleControl } from '@wordpress/components';

/** Blocks the hero starts with. The firm edits the text in place. */
const TEMPLATE = [
  ['core/heading', { level: 1, placeholder: __('Headline that speaks to the parent', 'sage') }],
  ['core/paragraph', { placeholder: __('One or two plain sentences about how the firm helps.', 'sage') }],
  ['bgl/doors'],
];

const ALLOWED = ['core/heading', 'core/paragraph', 'bgl/doors'];

/**
 * Editor view for the hero block.
 *
 * @param {Object}   props               Block props.
 * @param {Object}   props.attributes    Saved attributes.
 * @param {Function} props.setAttributes Attribute setter.
 * @return {Element} Editor element.
 */
export default function Edit({ attributes, setAttributes }) {
  const { imageId, imageUrl, animate, cutout } = attributes;

  const blockProps = useBlockProps({ className: 'bgl-hero' });
  const innerProps = useInnerBlocksProps(
    { className: 'bgl-hero__inner' },
    { template: TEMPLATE, allowedBlocks: ALLOWED }
  );

  const pickImage = (media) =>
    setAttributes({ imageId: media?.id, imageUrl: media?.sizes?.large?.url || media?.url || '' });

  const picker = (label) =>
    el(
      MediaUploadCheck,
      null,
      el(MediaUpload, {
        onSelect: pickImage,
        allowedTypes: ['image'],
        value: imageId,
        render: ({ open }) => el(Button, { variant: 'secondary', onClick: open }, label),
      })
    );

  const visual = el(
    'div',
    { className: 'bgl-hero__visual', 'data-paused': animate ? 'false' : 'true' },
    el('div', { className: 'bgl-hero__disc', 'aria-hidden': 'true' }),
    imageUrl
      ? el('img', { className: `bgl-hero__photo${cutout ? ' bgl-hero__photo--cutout' : ''}`, src: imageUrl, alt: '' })
      : el('div', { className: 'bgl-hero__placeholder' }, picker(__('Choose cut-out photo', 'sage')))
  );

  return el(
    Fragment,
    null,
    el(
      InspectorControls,
      null,
      el(
        PanelBody,
        { title: __('Photo and motion', 'sage') },
        el(
          'p',
          null,
          __('A photo is cropped to a circle. Set its alt text in the Media Library.', 'sage')
        ),
        picker(imageId ? __('Replace photo', 'sage') : __('Choose photo', 'sage')),
        imageId
          ? el(
              Button,
              {
                variant: 'link',
                isDestructive: true,
                onClick: () => setAttributes({ imageId: undefined, imageUrl: '' }),
              },
              __('Remove photo', 'sage')
            )
          : null,
        el(ToggleControl, {
          label: __('Cut-out photo', 'sage'),
          help: __('Turn on for a transparent PNG or WebP of a person, shown standing in the circle instead of cropped to it.', 'sage'),
          checked: cutout,
          onChange: (value) => setAttributes({ cutout: value }),
          __nextHasNoMarginBottom: true,
        }),
        el(ToggleControl, {
          label: __('Animate the rings', 'sage'),
          help: __('Visitors can pause it, and it stays still for people who prefer reduced motion.', 'sage'),
          checked: animate,
          onChange: (value) => setAttributes({ animate: value }),
          __nextHasNoMarginBottom: true,
        })
      )
    ),
    el('section', blockProps, el('div', innerProps, innerProps.children, visual))
  );
}
