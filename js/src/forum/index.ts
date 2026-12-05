import app from 'flarum/forum/app';

import addNestedTagList from './addNestedTagList';
import addNestedTagLabels from './addNestedTagLabels';
import addTagChainToComposer from './addTagChainToComposer';
import addTagHeroBreadcrumb from './addTagHeroBreadcrumb';
import extendTagSelectionModal from '../common/extendTagSelectionModal';

app.initializers.add('kirilov-nested-tags', () => {
  extendTagSelectionModal();
  addNestedTagList();
  addNestedTagLabels();
  addTagChainToComposer();
  addTagHeroBreadcrumb();
});
