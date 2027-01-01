<?php
/*
 * Plugin Name: Amr - CPT Comments Star Rating
 * Description: Adds Star Ratings to selected Post Types comments.
 * Version: 0.0.1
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

// add js 

add_action( 'wp_enqueue_scripts', 'wpp_comment_rating_scripts' );
function wpp_comment_rating_scripts() {
    global $wpp_supported_post_types;
    if ( is_singular( $wpp_supported_post_types ) ) {
        wp_enqueue_script( 'wpp-comment-rating-script', plugins_url( '/', __FILE__ ) . 'assets/comment-rating.js', ['jquery'], '1.0', true );
    }
}

// Define the supported post types
$wpp_supported_post_types = ['member'];

// Enqueue the plugin's styles.
add_action( 'wp_enqueue_scripts', 'wpp_comment_rating_styles' );
function wpp_comment_rating_styles() {
    global $wpp_supported_post_types;
    if ( is_singular( $wpp_supported_post_types ) ) {
        wp_register_style( 'wpp-comment-rating-styles', plugins_url( '/', __FILE__ ) . 'assets/style.css' );
        wp_enqueue_style( 'dashicons' );
        wp_enqueue_style( 'wpp-comment-rating-styles' );
    }
}

// Create the rating interface.
add_action( 'comment_form_logged_in_after', 'wpp_comment_rating_rating_field' );
add_action( 'comment_form_after_fields', 'wpp_comment_rating_rating_field' );
function wpp_comment_rating_rating_field() {
    global $wpp_supported_post_types;
    if ( ! in_array( get_post_type(), $wpp_supported_post_types ) ) {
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
    global $wpp_supported_post_types;
    if ( ! in_array( get_post_type( $_POST['comment_post_ID'] ), $wpp_supported_post_types ) ) {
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
        global $wpp_supported_post_types;
        if ( ! in_array( get_post_type( $commentdata['comment_post_ID'] ), $wpp_supported_post_types ) ) {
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
    global $wpp_supported_post_types;
    $wpp_comment = get_comment( get_comment_ID() );
    if ( ! $wpp_comment || ! in_array( get_post_type( $wpp_comment->comment_post_ID ), $wpp_supported_post_types ) ) {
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

    // Ensure shortcode is used within a post context
    if ( is_singular() && isset( $post->ID ) ) {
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

