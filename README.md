# Amr – CPT Comments Star Rating

Adds **star ratings to comments** on selected post types (chosen in the plugin
settings, default: the `member` post type).

- **Plugin slug:** `amr-comment-rating`
- **Text domain:** `amr-comment-rating`
- **Version:** 0.1.0
- **License:** GPL v2 or later

## Features

- 5-star rating selector inside the comment form for the selected post type.
- A rating is **required** before a comment can be submitted.
- The chosen rating is stored as comment meta `rating`.
- Filled star icons are rendered under each rated comment.
- `[member-rating]` shortcode outputs the **average rating** (stars) for the current
  singular post of the selected post type, or "No ratings yet" when there are no ratings.
- Admin settings page to pick the post type the rating system is applied to.

## Supported post types

The rated post types are stored in the `amr_comment_rating_post_types` option
(array of slugs) and are managed from **Settings → Comment Star Rating**
(`wp-admin/options-general.php?page=amr-comment-rating`).

The multi-select dropdown only lists **public post types with comments enabled**
(media attachments are excluded). Selecting none disables the rating system
completely. The list can be changed with the `amr_comment_rating_available_post_types`
filter.

Until the setting is saved, the plugin falls back to the legacy default `member`
so existing ratings keep working; a single value previously saved under
`amr_comment_rating_post_type` is migrated automatically.

## Usage

Place the shortcode on a singular template to show the average rating:

```
[member-rating]
```

## Requirements

- WordPress 6.2 or newer
- PHP 7.4 or newer

## Installation

1. Copy the `amr-comment-rating` folder into `wp-content/plugins/`.
2. Activate **Amr - CPT Comments Star Rating** from the WordPress **Plugins** screen.

## License

GNU General Public License v2 or later.
