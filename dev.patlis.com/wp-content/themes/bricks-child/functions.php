<?php 
/**
 * Register/enqueue custom scripts and styles
 */
add_action( 'wp_enqueue_scripts', function() {
	// Enqueue your files on the canvas & frontend, not the builder panel. Otherwise custom CSS might affect builder)
	if ( ! bricks_is_builder_main() ) {
    wp_enqueue_style( 'bricks-child', get_stylesheet_directory_uri() . '/style.min.css', ['bricks-frontend'], filemtime( get_stylesheet_directory() . '/style.min.css' ) );
	}
} );

/**
 * Register custom elements
 */
add_action( 'init', function() {
  $element_files = [
    __DIR__ . '/elements/title.php',
  ];

  foreach ( $element_files as $file ) {
    \Bricks\Elements::register_element( $file );
  }
}, 11 );

/**
 * Add text strings to builder
 */
add_filter( 'bricks/builder/i18n', function( $i18n ) {
  // For element category 'custom'
  $i18n['custom'] = esc_html__( 'Custom', 'bricks' );

  return $i18n;
} );

add_filter('bricks/builder/max_revisions_to_keep', function ($max_revisions) {
        return 5;
});

// disable adding comments using POST requests
add_action('init', function () {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['REQUEST_URI'], 'wp-comments-post.php') !== false) {
        wp_die('Comments are disabled.', '', ['response' => 403]);
    }
});

// Ensure multilingual fallback logic is loaded
require_once get_theme_file_path('inc/multilingual.php');

// date time picker 24 H 
add_filter( 'bricks/element/form/datepicker_options', function( $options, $element ) {
    $options['time_24hr'] = true;
    $options['dateFormat'] = 'd.m.Y H:i'; 
	$options['minuteIncrement'] = 15;
    return $options;
}, 10, 2 );

/**
 * Load local fonts
*/
add_action('wp_enqueue_scripts', function () {
  wp_enqueue_style(
    'patlis-fonts-roboto',
    get_stylesheet_directory_uri() . '/assets/fonts/fonts.css',
    [],
    filemtime(get_stylesheet_directory() . '/assets/fonts/fonts.css')
  );
}, 5);


/**
 * Προσθετει location στο menu
*/
add_action('after_setup_theme', function () {
    register_nav_menus([
        'header_menu' => __('Header Menu', 'bricks-child')
    ]);
});


/**
 * Κανει redirect αναλογα το mode
*/
add_action('template_redirect', function () {

    if (is_admin()) return;
    if (is_user_logged_in()) return;
    if (defined('DOING_AJAX') && DOING_AJAX) return;
    if (defined('REST_REQUEST') && REST_REQUEST) return;

    $settings = get_option('bricks_global_settings');
    $mode = $settings['maintenanceMode'] ?? '';

    if (!$mode) return;

    $request_uri = $_SERVER['REQUEST_URI'] ?? '';

    if ($mode === 'comingSoon') {
        $target_path = '/en/coming-soon/';
    } elseif ($mode === 'maintenance') {
        $target_path = '/en/under-construction/';
        status_header(503);
    } else {
        return;
    }

    // αποφυγή redirect loop
    if ($request_uri === $target_path || rtrim($request_uri, '/') === rtrim($target_path, '/')) {
        return;
    }

    wp_redirect(home_url($target_path), 302);
    exit;

}, 1);

add_action('wp_print_footer_scripts', function () {
    if (is_admin()) return;

    $locale = determine_locale();
    $lang   = strtolower(substr($locale, 0, 2));
    if ($lang === 'el') $lang = 'gr';

    $relative_path = "/assets/js/libs/flatpickr-l10n/{$lang}.min.js";
    $file_url      = get_template_directory_uri() . $relative_path;
    $file_path     = get_template_directory() . $relative_path;

    if (!file_exists($file_path)) return;

    // Load l10n only on pages that actually render the reservation calendar.
    $json_url = wp_json_encode($file_url);
    echo '<script>(function(){var calendar=document.querySelector("#reservation_div");if(!calendar){return;}if(typeof flatpickr==="undefined"){return;}if(flatpickr.l10ns&&flatpickr.l10ns[' . wp_json_encode($lang) . ']){return;}var s=document.createElement("script");s.src=' . $json_url . ';s.defer=true;document.head.appendChild(s);}());</script>';
}, 100);

/**
 * Add support for editor styles
 */
add_action( 'after_setup_theme', function () {
    add_theme_support( 'editor-styles' );
    add_editor_style( 'style.css' );
} );