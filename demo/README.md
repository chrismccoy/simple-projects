# Simple Projects demo content

`demo-import.php` fills an empty WordPress site that has the Simple Projects theme active with a
complete set of demo content: 50 projects, the two site-level images, and every Customizer setting
the theme registers.

## Usage

```bash
# Full import: 50 projects, seed 1
wp eval-file wp-content/themes/simple-projects/demo/demo-import.php

# Import only the first 6 projects (one of every field state the templates render)
wp eval-file .../demo/demo-import.php count=6

# Delete the previous demo content and import again, repeatably
wp eval-file .../demo/demo-import.php reset seed=1

# Delete the demo content and stop
wp eval-file .../demo/demo-import.php purge

# Check the demo content without changing anything
wp eval-file .../demo/demo-import.php verify
```

## Arguments

| Argument | What it does |
| --- | --- |
| `reset` | Purge the existing demo content and its settings, then import again. |
| `purge` | Delete the demo content, restore the settings backup, and stop. |
| `count=N` | Import the first N projects (1–50). Images and settings are always created. |
| `seed=N` | Make every random choice repeatable. Defaults to `seed=1`, which is printed in the success line. |
| `verify` | Change nothing; check every demo project, its meta and every setting, and exit non-zero on the first failure. |
| `no-comments` | Accepted and ignored: this theme displays no comments, so the importer never creates any. |
