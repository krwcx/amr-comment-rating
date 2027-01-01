# Amr – CPT Comments Star Rating

Adds **star ratings to comments** on selected post types (default: the `member` post type).

- **Plugin slug:** `amr-comment-rating`
- **Text domain:** `amr-comment-rating`
- **Version:** 0.0.1
- **License:** GPL v2 or later

## Features

- 5-star rating selector inside the comment form for supported post types.
- A rating is **required** before a comment can be submitted.
- The chosen rating is stored as comment meta `rating`.
- Filled star icons are rendered under each rated comment.
- `[member-rating]` shortcode outputs the **average rating** (stars) for the current
  singular post, or "No ratings yet" when there are no ratings.

## Supported post types

The rated post types are controlled by `$wpp_supported_post_types` in
`amr-comment-rating.php`:

```php
$wpp_supported_post_types = ['member'];
```

Add more post type slugs to that array to enable ratings on them.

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
