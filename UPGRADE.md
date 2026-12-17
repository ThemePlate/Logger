# Upgrade guide

## From 2.x to 3.0

> Draft: this section is incomplete until v3.0.0 is tagged.

### Requirements

- PHP 8.2 or later.
- WordPress 6.5 or later.
- For maintainers only (require-dev): `themeplate/tester` `^3`.

### Behaviour changes

#### Only the `'wp'` marker is removed from a log context

- Affects: code that logs a context array through a channel from `Logger::channel()`.
- If not migrated: nothing fails. Before v2.4.0, a channel with context turned on dropped
  the entry at integer key `0` of a context that has no `'wp'` marker, and a `'wp'` value
  under a string key, such as `'platform' => 'wp'`, counted as the marker: it was removed,
  and the `doing_cron`, `doing_ajax` and `is_admin` extra fields were added. Now such a
  context is logged unchanged, and on a channel with context turned off a `'wp'` value
  under a string key no longer adds the extra fields.
- Migrate: to add the extra fields on a channel with context turned off, pass `'wp'`
  positionally or as the `'wp'` key. Either way the marker is removed from the logged
  context.

  ```php
  // 2.x before v2.4.0
  $logger->channel( 'api' )->info( 'READY!', array( 'platform' => 'wp' ) );
  // 3.0
  $logger->channel( 'api' )->info( 'READY!', array( 'wp' ) );
  ```

- Also in: v2.4.0
