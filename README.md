# Nested Tags for Flarum

Adds a third level (configurable, default `3`) to the [flarum/tags](https://github.com/flarum/tags) hierarchy.

flarum/tags stores the hierarchy as a self-referencing `parent_id`, so the database already supports any depth. The two-level limit lives in a few places in its code. This extension changes those places **only through Flarum extenders and frontend `extend`/`override`**. It never edits flarum/tags.

## What it changes

| Area | flarum/tags behaviour | This extension |
|---|---|---|
| `POST /api/tags/order` | Saves parent → children only | Replaces the route with a controller that saves the nested tree recursively |
| Tag and discussion visibility | SQL checks the tag and its direct parent | Adds visibility scopes that also check the remaining ancestors |
| Discussion tagging | Parent tags not required on the backend | Requires the full ancestor chain when tagging |
| API includes | `tags.parent` | Also includes `tags.parent.parent` |
| Admin Tags page | Two-level drag and drop | Nested drag and drop down to the maximum depth |
| Forum sidebar, tag picker, tags page | Two levels | Shows and sorts the whole branch |

## Development

The extension is developed inside a Flarum skeleton and installed from a Composer `path` repository:

```jsonc
// The skeleton's composer.json
"repositories": [{ "type": "path", "url": "packages/*" }],
"require": { "kirilov/flarum-nested-tags": "*@dev" }
```

```sh
composer update kirilov/flarum-nested-tags
php flarum extension:enable kirilov-nested-tags
```

Frontend:

```sh
cd js
npm install
npm run dev     # or: npm run build
```

Build the JS before you enable the extension. `extend.php` points at `js/dist/forum.js` and `js/dist/admin.js`.

Tests run in Docker (PHP 8.3, MariaDB 11.4 on tmpfs). Nothing is needed on the host besides Docker:

```sh
docker/run-tests.sh                      # all integration tests
docker/run-tests.sh --filter Visibility  # arguments go to PHPUnit
```

## Backend behaviour

- **Maximum depth**: the setting `kirilov-nested-tags.max_depth` (default 3, allowed 2 to 5). The order endpoint and the tag `parent` field refuse anything deeper.
- **Permissions**: a tag, and every discussion with that tag, is hidden when *any* ancestor doesn't grant the permission. flarum/tags alone checks the tag and its parent only. `BaselineTest` documents that gap, so a flarum/tags update that closes it shows up as a failing test.
- **Discussion tags**: a tag at level 3 or below needs all its ancestors on the discussion. Level 1 and 2 tags behave exactly as in flarum/tags. Level 3+ tags count as secondary tags, as level 2 tags already do.
- **Tag `parent` via the API**: flarum/tags makes `parent` writable only when the request has a top-level `attributes.isPrimary`. Its admin page never sends that, but such a request is still validated for depth and cycles.
- **Known gap (inherited)**: flarum/tags' `DiscussionPolicy` checks only the discussion's own restricted tags. With the full ancestor chain required on new discussions, that covers ancestors too. Discussions tagged before this extension, with a deep tag but not its ancestors, still rely on the visibility scopes alone.

## License

MIT
