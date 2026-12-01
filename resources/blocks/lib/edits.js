/**
 * Shared editor components, so each block only declares what is different about it.
 */
import { __ } from '@wordpress/i18n';
import { createElement as el, Fragment } from '@wordpress/element';
import {
  InspectorControls,
  RichText,
  useBlockProps,
  useInnerBlocksProps,
} from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl } from '@wordpress/components';

import ServerSideRender from '@wordpress/server-side-render';

import icons from '../icons.json';

const ICON_OPTIONS = Object.keys(icons).map((name) => ({ label: name, value: name }));

/**
 * Draw one of the theme's line icons.
 *
 * @param {string} name Icon key from icons.json.
 * @return {Element} Decorative icon element.
 */
export function iconElement(name) {
  return el(
    'span',
    { className: 'bgl-icon', 'aria-hidden': 'true' },
    el(
      'svg',
      {
        viewBox: '0 0 24 24',
        fill: 'none',
        stroke: 'currentColor',
        strokeWidth: 1.8,
        strokeLinecap: 'round',
        strokeLinejoin: 'round',
      },
      el('path', { d: icons[name] || icons.check })
    )
  );
}

/**
 * Edit component for a block that only wraps other blocks.
 *
 * @param {Object}   config               Settings.
 * @param {string}   config.className     Wrapper class.
 * @param {string}   [config.tagName]     Wrapper element.
 * @param {Array}    [config.template]    Starting inner blocks.
 * @param {string[]} [config.allowedBlocks] Allowed inner blocks.
 * @param {string}   [config.orientation] Inner block orientation.
 * @return {Function} Edit component.
 */
export function containerEdit({ className, tagName = 'div', template, allowedBlocks, orientation }) {
  return function Edit() {
    const blockProps = useBlockProps({ className });
    const innerProps = useInnerBlocksProps(blockProps, { template, allowedBlocks, orientation });

    return el(tagName, innerProps);
  };
}

/**
 * Edit component for a block made of plain text fields typed in place.
 *
 * @param {Object}  config            Settings.
 * @param {string}  config.className  Wrapper class; fields get `${className}__${key}`.
 * @param {string}  [config.tagName]  Wrapper element.
 * @param {Array}   config.fields     List of [attribute, tag, placeholder].
 * @param {boolean} [config.hasIcon]  Show the icon picker.
 * @param {boolean} [config.hasUrl]   Show the link field.
 * @return {Function} Edit component.
 */
export function fieldsEdit({ className, tagName = 'div', fields, hasIcon = false, hasUrl = false, settings = [] }) {
  return function Edit({ attributes, setAttributes }) {
    const blockProps = useBlockProps({ className });

    const controls =
      hasIcon || hasUrl || settings.length
        ? el(
            InspectorControls,
            null,
            el(
              PanelBody,
              { title: __('Settings', 'sage') },
              hasUrl
                ? el(TextControl, {
                    label: __('Page this links to', 'sage'),
                    type: 'url',
                    value: attributes.url,
                    onChange: (value) => setAttributes({ url: value }),
                    __nextHasNoMarginBottom: true,
                    __next40pxDefaultSize: true,
                  })
                : null,
              settings.map(([key, label, help]) =>
                el(TextControl, {
                  key,
                  label,
                  help,
                  value: attributes[key],
                  onChange: (value) => setAttributes({ [key]: value }),
                  __nextHasNoMarginBottom: true,
                  __next40pxDefaultSize: true,
                })
              ),
              hasIcon
                ? el(SelectControl, {
                    label: __('Icon', 'sage'),
                    value: attributes.icon,
                    options: ICON_OPTIONS,
                    onChange: (value) => setAttributes({ icon: value }),
                    __nextHasNoMarginBottom: true,
                    __next40pxDefaultSize: true,
                  })
                : null
            )
          )
        : null;

    return el(
      Fragment,
      null,
      controls,
      el(
        tagName,
        blockProps,
        hasIcon ? iconElement(attributes.icon) : null,
        fields.map(([key, tag, placeholder]) =>
          el(RichText, {
            key,
            tagName: tag,
            className: `${className}__${key}`,
            value: attributes[key],
            placeholder,
            allowedFormats: [],
            onChange: (value) => setAttributes({ [key]: value }),
          })
        )
      )
    );
  };
}

/**
 * Edit component for a block rendered by the server (attorneys, articles, the form).
 * It shows the same markup the front end gets.
 *
 * @param {string} block      Block name.
 * @param {string} className  Wrapper class.
 * @param {Array}  [controls] Optional sidebar text settings as [attribute, label].
 * @return {Function} Edit component.
 */
export function serverEdit(block, className, controls = []) {
  return function Edit({ attributes, setAttributes }) {
    // The preview is not clickable, so links and popups cannot take the editor away from the page.
    const blockProps = useBlockProps({ className: `${className}-preview` });

    return el(
      Fragment,
      null,
      controls.length
        ? el(
            InspectorControls,
            null,
            el(
              PanelBody,
              { title: __('Settings', 'sage') },
              controls.map(([key, label]) =>
                el(TextControl, {
                  key,
                  label,
                  value: attributes[key],
                  onChange: (value) => setAttributes({ [key]: value }),
                  __nextHasNoMarginBottom: true,
                  __next40pxDefaultSize: true,
                })
              )
            )
          )
        : null,
      // Only the inner preview is inert, so a click still selects the block itself.
      el('div', blockProps, el('div', { inert: 'true' }, el(ServerSideRender, { block, attributes })))
    );
  };
}
