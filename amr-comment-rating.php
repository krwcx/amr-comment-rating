<?php
/*
 * Plugin Name: Amr - CPT Comments Star Rating
 * Description: Adds Star Ratings to selected Post Types comments.
 * Version: 0.1.0
 * Text Domain: amr-comment-rating
 * Domain Path: /languages
 * Author: krwcx
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.2
 * Requires PHP: 7.4
*/

/**
 * Load plugin translations on init (never earlier, to avoid the WordPress 6.7
 * "_load_textdomain_just_in_time was called incorrectly" notice).
 */
add_action( 'init', 'amr_comment_rating_load_textdomain' );
function amr_comment_rating_load_textdomain() {
    load_plugin_textdomain( 'amr-comment-rating', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

define( 'AMR_COMMENT_RATING_OPTION', 'amr_comment_rating_post_types' );

/**
 * Post types that currently have the star rating system enabled.
 *
 * Returns an empty array when ratings are disabled. When the option was never
 * saved, the legacy hardcoded default `member` post type is used, and a value
 * saved by the previous single-select version of the settings page
 * (`amr_comment_rating_post_type`) is migrated on the fly, so existing ratings
 * keep working after the update.
 *
 * @return string[] List of post type slugs.
 */
function amr_comment_rating_get_post_types() {
    $stored = get_option( AMR_COMMENT_RATING_OPTION, '__unset__' );

    if ( '__unset__' === $stored ) {
        $legacy = get_option( 'amr_comment_rating_post_type', '__unset__' );

        $stored = ( '__unset__' === $legacy ) ? array( 'member' ) : (array) $legacy;
    }

    $post_types = array();
    foreach ( (array) $stored as $post_type ) {
        if ( is_scalar( $post_type ) ) {
            $post_types[] = sanitize_key( (string) $post_type );
        }
    }

    // Ignore empty values and post types that no longer exist.
    $post_types = array_filter( $post_types );
    $post_types = array_filter( $post_types, 'post_type_exists' );

    return array_values( array_unique( $post_types ) );
}

/**
 * Whether the given post type has the star rating system enabled.
 *
 * @param string $post_type Post type slug to test.
 * @return bool
 */
function amr_comment_rating_is_supported_post_type( $post_type ) {
    return in_array( $post_type, amr_comment_rating_get_post_types(), true );
}

/**
 * Whether the rating UI/scripts should be loaded for the current request
 * (i.e. we are on a singular view of one of the selected post types).
 *
 * @return bool
 */
function amr_comment_rating_is_enabled_for_current_view() {
    $post_types = amr_comment_rating_get_post_types();

    return ! empty( $post_types ) && is_singular( $post_types );
}

// add js 

add_action( 'wp_enqueue_scripts', 'wpp_comment_rating_scripts' );
function wpp_comment_rating_scripts() {
    if ( amr_comment_rating_is_enabled_for_current_view() ) {
        wp_enqueue_script( 'wpp-comment-rating-script', plugins_url( '/', __FILE__ ) . 'assets/comment-rating.js', ['jquery'], '1.0', true );
    }
}

// Enqueue the plugin's styles.
add_action( 'wp_enqueue_scripts', 'wpp_comment_rating_styles' );
function wpp_comment_rating_styles() {
    if ( amr_comment_rating_is_enabled_for_current_view() ) {
        wp_register_style( 'wpp-comment-rating-styles', plugins_url( '/', __FILE__ ) . 'assets/style.css' );
        wp_enqueue_style( 'dashicons' );
        wp_enqueue_style( 'wpp-comment-rating-styles' );
    }
}

/**
 * Public post types that have comments enabled - the choices offered in the
 * settings page dropdown.
 *
 * @return array<string,string> Post type slug => label.
 */
function amr_comment_rating_get_available_post_types() {
    $choices = array();

    $post_types = get_post_types( array( 'public' => true ), 'objects' );

    foreach ( $post_types as $post_type ) {
        // Media attachments are public and support comments, but a star rating
        // does not make sense there.
        if ( 'attachment' === $post_type->name ) {
            continue;
        }

        if ( ! post_type_supports( $post_type->name, 'comments' ) ) {
            continue;
        }

        $choices[ $post_type->name ] = $post_type->labels->singular_name . ' (' . $post_type->name . ')';
    }

    /**
     * Filter the post types offered in the rating settings dropdown.
     *
     * @param array<string,string> $choices Post type slug => label.
     */
    return apply_filters( 'amr_comment_rating_available_post_types', $choices );
}

// Register the settings page.
add_action( 'admin_menu', 'amr_comment_rating_add_settings_page' );
function amr_comment_rating_add_settings_page() {
    add_options_page(
        __( 'Comment Star Rating', 'amr-comment-rating' ),
        __( 'Comment Star Rating', 'amr-comment-rating' ),
        'manage_options',
        'amr-comment-rating',
        'amr_comment_rating_render_settings_page'
    );
}

add_action( 'admin_init', 'amr_comment_rating_register_settings' );
function amr_comment_rating_register_settings() {
    register_setting(
        'amr_comment_rating_settings',
        AMR_COMMENT_RATING_OPTION,
        array(
            'type'              => 'array',
            'sanitize_callback' => 'amr_comment_rating_sanitize_post_types',
            'default'           => array(),
        )
    );

    add_settings_section(
        'amr_comment_rating_general',
        __( 'Star Rating Settings', 'amr-comment-rating' ),
        'amr_comment_rating_settings_section_intro',
        'amr-comment-rating'
    );

    add_settings_field(
        AMR_COMMENT_RATING_OPTION,
        __( 'Post types', 'amr-comment-rating' ),
        'amr_comment_rating_post_type_field',
        'amr-comment-rating',
        'amr_comment_rating_general'
    );
}

/**
 * Sanitize the selected post types: only comment enabled post types are allowed.
 *
 * @param mixed $value Submitted value.
 * @return string[]
 */
function amr_comment_rating_sanitize_post_types( $value ) {
    $available = amr_comment_rating_get_available_post_types();
    $selected  = array();
    $invalid   = array();

    foreach ( (array) $value as $post_type ) {
        $post_type = sanitize_key( (string) $post_type );

        if ( '' === $post_type ) {
            continue;
        }

        if ( ! isset( $available[ $post_type ] ) ) {
            $invalid[] = $post_type;
            continue;
        }

        $selected[] = $post_type;
    }

    if ( $invalid && function_exists( 'add_settings_error' ) ) {
        add_settings_error(
            AMR_COMMENT_RATING_OPTION,
            'amr_comment_rating_invalid_post_type',
            sprintf(
                /* translators: %s: comma separated list of post type slugs. */
                __( 'These post types do not support comments and were not saved: %s', 'amr-comment-rating' ),
                implode( ', ', $invalid )
            ),
            'error'
        );
    }

    return array_values( array_unique( $selected ) );
}

function amr_comment_rating_settings_section_intro() {
    echo '<p>' . esc_html__( 'Choose the post types that should use the comments star rating system.', 'amr-comment-rating' ) . '</p>';
}

function amr_comment_rating_post_type_field() {
    $current   = amr_comment_rating_get_post_types();
    $available = amr_comment_rating_get_available_post_types();

    // Keep the current values selectable even if they no longer support comments.
    foreach ( $current as $post_type ) {
        if ( ! isset( $available[ $post_type ] ) ) {
            $available = array( $post_type => $post_type ) + $available;
        }
    }
    ?>
    <select name="<?php echo esc_attr( AMR_COMMENT_RATING_OPTION ); ?>[]" id="<?php echo esc_attr( AMR_COMMENT_RATING_OPTION ); ?>" multiple="multiple" size="8">
        <?php foreach ( $available as $slug => $label ) : ?>
            <option value="<?php echo esc_attr( $slug ); ?>" <?php selected( in_array( $slug, $current, true ) ); ?>><?php echo esc_html( $label ); ?></option>
        <?php endforeach; ?>
    </select>
    <p class="description">
        <?php esc_html_e( 'Only post types with comments enabled are listed. Hold Ctrl (or Cmd on Mac) to select multiple post types. Selecting none disables the rating system. The star rating form, comment rating display and average rating shortcode will only work for the selected post types.', 'amr-comment-rating' ); ?>
    </p>
    <?php
}

function amr_comment_rating_render_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        <form action="options.php" method="post">
            <?php
            settings_fields( 'amr_comment_rating_settings' );
            do_settings_sections( 'amr-comment-rating' );
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

// Add a shortcut to the settings page on the plugins screen.
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'amr_comment_rating_action_links' );
function amr_comment_rating_action_links( $links ) {
    $url = admin_url( 'options-general.php?page=amr-comment-rating' );

    array_unshift(
        $links,
        '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'amr-comment-rating' ) . '</a>'
    );

    return $links;
}

// Create the rating interface.
add_action( 'comment_form_logged_in_after', 'wpp_comment_rating_rating_field' );
add_action( 'comment_form_after_fields', 'wpp_comment_rating_rating_field' );
function wpp_comment_rating_rating_field() {
    if ( ! amr_comment_rating_is_supported_post_type( get_post_type() ) ) {
        return;
    }
    ?>
<div class="amr-comment-rating-container">    
    <div class="amr-comment-rating-title">
        <span class="rating-title"><?php echo esc_html__( 'Rating', 'amr-comment-rating' ); ?></span>
        <span class="required">*</span>
    </div>
    <div class="amr-comment-rating-stars">
        <fieldset class="comments-rating">
            <span class="rating-container">
            <?php for ( $i = 5; $i >= 1; $i-- ) : ?>
                <input type="radio" id="rating-<?php echo esc_attr( $i ); ?>" name="rating" value="<?php echo esc_attr( $i ); ?>" />
                <label for="rating-<?php echo esc_attr( $i ); ?>"><?php echo esc_html( $i ); ?></label>
            <?php endfor; ?>
            <input type="radio" id="rating-0" class="star-cb-clear" name="rating" value="0" />
            <label for="rating-0"><?php echo esc_html__( '0', 'amr-comment-rating' ); ?></label>
            </span>
        </fieldset>
    </div>
</div>
    <?php
}

// Save the rating submitted by the user.
add_action( 'comment_post', 'wpp_comment_rating_save_comment_rating' );
function wpp_comment_rating_save_comment_rating( $comment_id ) {
    $post_id = isset( $_POST['comment_post_ID'] ) ? absint( $_POST['comment_post_ID'] ) : 0;

    if ( ! amr_comment_rating_is_supported_post_type( get_post_type( $post_id ) ) ) {
        return;
    }
    if ( ( isset( $_POST['rating'] ) ) && ( '' !== $_POST['rating'] ) ) {
        $rating = intval( $_POST['rating'] );
        add_comment_meta( $comment_id, 'rating', $rating );
    }
}

// Make the rating required.
if ( ! function_exists( 'wpp_comment_rating_require_rating' ) ) {
    function wpp_comment_rating_require_rating( $commentdata ) {
        if ( ! amr_comment_rating_is_supported_post_type( get_post_type( $commentdata['comment_post_ID'] ) ) ) {
            return $commentdata;
        }
        if ( ! is_admin() && ( ! isset( $_POST['rating'] ) || 0 === intval( $_POST['rating'] ) ) ) {
            return new WP_Error( 'comment_rating_required', __( 'Kindly, Leave a rating', 'amr-comment-rating' ) );
        }
        return $commentdata;
    }
}


// Display the rating on a submitted comment.
add_filter( 'comment_text', 'wpp_comment_rating_display_rating');
function wpp_comment_rating_display_rating( $comment_text ) {
    $wpp_comment = get_comment( get_comment_ID() );
    if ( ! $wpp_comment || ! amr_comment_rating_is_supported_post_type( get_post_type( $wpp_comment->comment_post_ID ) ) ) {
        return $comment_text;
    }
    if ( $rating = get_comment_meta( get_comment_ID(), 'rating', true ) ) {
        // Create a container with a class
        $stars = '<div class="comment-rating-container">';
        
        // Add a unique class to the translatable text
        $stars .= '<span class="user-rating-label">' . esc_html__( 'User Rating:', 'amr-comment-rating' ) . '</span> ';
        
        // Add stars with their own classes
        $stars .= '<span class="stars">';
        for ( $i = 1; $i <= $rating; $i++ ) {
            $stars .= '<span class="star star-' . esc_attr( $i ) . ' dashicons dashicons-star-filled"></span>';
        }
        $stars .= '</span>'; // Close stars container

        $stars .= '</div>'; // Close comment-rating-container
        $comment_text = $comment_text . $stars;
    }
    return $comment_text;
}

// Shortcode to display average rating without the title.
add_shortcode( 'member-rating', 'wpp_shortcode_display_average_rating' );
function wpp_shortcode_display_average_rating( $atts ) {
    global $post;

    // Ensure shortcode is used within a post context of the rated post type
    if ( is_singular() && isset( $post->ID ) && amr_comment_rating_is_supported_post_type( get_post_type( $post->ID ) ) ) {
        $average_rating = wpp_get_average_rating( $post->ID );

        if ( $average_rating > 0 ) {
            // HTML structure for average rating
            $stars = '<div class="amr-comment-cpt-rating-container">';
            $stars .= '<div class="amr-comment-cpt-rating-stars">';
            $stars .= '<span class="cpt-comments-rating">';
            $stars .= '<span class="cpt-rating-container">';

            // Display filled stars up to the integer part of the average rating
            for ( $i = 5; $i >= 1; $i-- ) {
                if ( $i <= $average_rating ) {
                    $stars .= '<span id="cpt-star-filled" class="cpt-star-filled dashicons dashicons-star-filled"></span>';
                } else {
                    $stars .= '<span id="cpt-star-empty" class="cpt-star-empty dashicons dashicons-star-empty"></span>';
                }
            }

            $stars .= '</span>'; // Close rating-container
            $stars .= '</span>'; // Close comments-rating
            $stars .= '</div>'; // Close amr-comment-rating-stars
            $stars .= '</div>'; // Close amr-comment-rating-container

            return $stars;
        } else {
            return '<p>' . esc_html__( 'No ratings yet', 'amr-comment-rating' ) . '</p>';
        }
    }

    return '';
}

// Function to calculate the average rating for a post
function wpp_get_average_rating( $post_id ) {
    $comments = get_approved_comments( $post_id );
    if ( $comments ) {
        $total = 0;
        $count = 0;

        foreach ( $comments as $comment ) {
            $rating = get_comment_meta( $comment->comment_ID, 'rating', true );
            if ( $rating ) {
                $total += intval( $rating );
                $count++;
            }
        }

        return $count > 0 ? round( $total / $count, 1 ) : 0;
    }
    return 0;
}

