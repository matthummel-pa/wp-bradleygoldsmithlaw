/**
 * "Attorney details" panel in the editor sidebar for the Attorney content type.
 * Saves to post meta registered in app/attorneys.php.
 */
import { __ } from '@wordpress/i18n';
import { createElement as el } from '@wordpress/element';
import { registerPlugin } from '@wordpress/plugins';
import { PluginDocumentSettingPanel } from '@wordpress/editor';
import { useEntityProp } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { TextControl } from '@wordpress/components';

const FIELDS = [
  ['bgl_role', __('Practice', 'sage'), __('For example: Special education', 'sage')],
  ['bgl_office', __('Office', 'sage'), __('For example: Wyomissing', 'sage')],
  ['bgl_phone', __('Phone', 'sage'), __('For example: (610) 750-5565', 'sage')],
];

function AttorneyPanel() {
  const postType = useSelect((select) => select('core/editor').getCurrentPostType(), []);
  const [meta, setMeta] = useEntityProp('postType', 'attorney', 'meta');

  if (postType !== 'attorney') {
    return null;
  }

  return el(
    PluginDocumentSettingPanel,
    { name: 'bgl-attorney-details', title: __('Attorney details', 'sage') },
    FIELDS.map(([key, label, help]) =>
      el(TextControl, {
        key,
        label,
        help,
        value: meta?.[key] || '',
        onChange: (value) => setMeta({ ...meta, [key]: value }),
        __nextHasNoMarginBottom: true,
        __next40pxDefaultSize: true,
      })
    )
  );
}

registerPlugin('bgl-attorney-details', { render: AttorneyPanel });
