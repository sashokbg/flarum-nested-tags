import app from 'flarum/forum/app';

import addNestedTagList from './addNestedTagList';

app.initializers.add('kirilov-nested-tags', () => {
  addNestedTagList();
});
