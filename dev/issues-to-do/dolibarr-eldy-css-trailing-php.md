Title: eldy: `style.css.php` ends with `$db->close()` PHP code printed as plain text in the CSS

### Bug

In `develop`, the last lines of `htdocs/theme/eldy/style.css.php` are:

```php
?>                                  // line 10787, last closing tag


if (is_object($db)) {
	$db->close();
}
```

The block is after the last `?>`, so PHP does not run it:
- the stylesheet served for eldy ends with this PHP source as plain text (browsers ignore it as invalid CSS, but it is sent to every client);
- the database connection opened by `main.inc.php` is not closed by the stylesheet any more.

This came with commit cfd3ff82703be5e64f80c6476973732fe4ae24b4 ("Standardize CSS. Mains css is styles.css.php", 2026-10-08), which merged `global.inc.php` into `style.css.php`. In 24.0.4, the block was inside PHP, right after `require __DIR__.'/global.inc.php';`. The md theme is fine (`htdocs/theme/md/style.css.php:10028-10030` are inside PHP).

### Dolibarr Version

develop (25.0.0-beta, b388828dc674620d0f037671917414c6551ab6c4). Not in 24.0.4.

### Environment PHP

8.5

### Environment Database

MariaDB 12.3

### Steps to reproduce the behavior and expected behavior

1. Use the eldy theme.
2. `curl -s https://<your-dolibarr>/theme/eldy/style.css.php | tail -c 200`

**Actual:** the output ends with
```
if (is_object($db)) {
	$db->close();
}
```

**Expected:** the output ends with the last CSS rule, and the connection is closed, as with md.

Suggested fix: wrap the block in PHP tags, e.g. replace it with

```php
<?php
if (is_object($db)) {
	$db->close();
}
```

### Attached files

_None_
