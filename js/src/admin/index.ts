import app from 'flarum/admin/app';

import nestedTagsPage from './nestedTagsPage';
import extendTagSelectionModal from '../common/extendTagSelectionModal';

app.initializers.add('kirilov-nested-tags', () => {
  extendTagSelectionModal();
  nestedTagsPage();

  app.registry.for('kirilov-nested-tags').registerSetting({
    setting: 'kirilov-nested-tags.max_depth',
    type: 'number',
    min: 2,
    max: 5,
    label: app.translator.trans('kirilov-nested-tags.admin.settings.max_depth_label'),
    help: app.translator.trans('kirilov-nested-tags.admin.settings.max_depth_help'),
  });
});
