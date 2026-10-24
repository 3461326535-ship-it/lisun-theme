<?php 
class optimisePageSpeed{
    public function __construct() {
        #Version
        define( 'LISUN_VERSION',  '1.5'  );
        $dir_path = ( substr( get_template_directory(),     -1 ) === '/' ) ? get_template_directory()     : get_template_directory()     . '/';
        $dir_uri  = ( substr( get_template_directory_uri(), -1 ) === '/' ) ? get_template_directory_uri() : get_template_directory_uri() . '/';
        define( 'LISUN_DIR_PATH', $dir_path );
        define( 'LISUN_DIR_URI',  $dir_uri  );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_custom_scripts' ) );
    }
    /**
		 * Enqueues the custom scripts and localizes script variables.
		 */
		public function enqueue_custom_scripts() {
			// wp_enqueue_script( 'lisun-news-css', LISUN_DIR_URI . '/js/custom-bookmark.js', array( 'jquery' ), '5.5', true );
			// The English production site still uses the global TOC stylesheet;
			// the Chinese production site does not. Keep that difference explicit
			// instead of letting a Chinese-only optimization leak into English.
			if ( 'zh' !== lisun_theme_language() ) {
				wp_enqueue_style( 'global-toc-new2-css', lisun_theme_css_url( 'global-toc-new2.css' ), array(), LISUN_VERSION, 'all' );
			}
			if( is_singular('news') ){
				// The production news detail page loads news-s.css only. Loading
				// news-base.css here resets h2/h3 to 14px and removes their native
				// margins, which changes the sidebar typography and vertical rhythm.
				wp_enqueue_style( 'lisun-new-css', lisun_theme_css_url( 'news-s.css' ), array(), '1.6', 'all' );
				if ( 'zh' === lisun_theme_language() ) {
					wp_dequeue_style( 'lisun-news-base-css' );
					wp_deregister_style( 'lisun-news-base-css' );
					wp_dequeue_style( 'global-toc-new2-css' );
					wp_deregister_style( 'global-toc-new2-css' );
				}
				return;
			}
			// The page-specific production stylesheets already contain the complete
			// typography and layout rules. Do not add a second global TOC reset.
    }

}
new optimisePageSpeed();

?>
