<?php
/**
 * Shared theme language settings and UI labels.
 *
 * The setting only controls theme-owned interface text. Post/product content
 * remains in the language stored in WordPress so the existing page content and
 * visual layout are not altered.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the configured display language.
 *
 * `auto` follows the site's WordPress locale; `en` and `zh` are explicit
 * overrides that can be selected in Settings > LISUN Theme.
 */
function lisun_theme_language() {
	$language = get_option( 'lisun_theme_language', 'auto' );
	if ( in_array( $language, array( 'en', 'zh' ), true ) ) {
		return $language;
	}

	// Auto mode must follow the site's public domain as well as the WP locale.
	// The Chinese test site can retain an English server locale while it is
	// being copied from the English installation, so locale-only detection
	// incorrectly renders the English flag and labels on *.lisungroup.cn.
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	if ( preg_match( '/(?:^|\.)lisungroup\.cn$/', $host ) ) {
		return 'zh';
	}

	return ( 0 === strpos( (string) get_locale(), 'zh' ) ) ? 'zh' : 'en';
}

/**
 * Return a theme CSS asset for the active site language.
 *
 * The two production sites intentionally use different CSS files with the
 * same filenames (including nav.css and products.css). Keep both variants in
 * the shared theme so changing the Chinese site cannot silently replace the
 * English site's typography or layout.
 *
 * @param string $filename CSS filename relative to css/.
 * @param string $query Optional cache-busting query string without '?'.
 * @return string
 */
function lisun_theme_css_url( $filename, $query = '' ) {
	$filename = ltrim( (string) $filename, '/' );
	// Keep both files beside the original CSS directory. Several production
	// stylesheets reference ../fonts, so putting English copies in css/en/
	// would change the browser's relative URL base and break FontAwesome.
	$asset_name = ( 'zh' === lisun_theme_language() ) ? $filename : 'en-' . $filename;
	$url        = get_theme_file_uri( 'css/' . $asset_name );
	return $query ? $url . '?' . ltrim( (string) $query, '?' ) : $url;
}

/**
 * Theme-owned UI translations. Keys are the existing English source strings,
 * so current templates keep their markup and only the displayed text varies.
 */
function lisun_theme_ui_translations() {
	return array(
		'Products'                         => '产品展示',
		'Applications'                     => '行业应用',
		'Standards'                        => '相关标准',
		'Standard'                         => '标准',
		'Installations'                    => '成功案例',
		'Company'                          => '关于力汕',
		'Contact Us'                       => '联系我们',
		'Search'                           => '搜索',
		'Search...'                        => '搜索...',
		'View more'                        => '查看更多',
		'Popular Applications'             => '热门应用方案',
		'LEDs and Luminaire Test Solutions' => 'LED与灯具测试方案',
		'LM-79 and LM-80 Test Solutions'   => 'LM-79与LM-80测试方案',
		'LED Driver Test Solutions'        => 'LED驱动测试方案',
		'Household Appliances Test Solutions' => '家用电器测试方案',
		'Mobile and Network Test Solutions' => '移动与网络测试方案',
		'Automotive Electronics Test Solutions' => '汽车电子测试方案',
		'Audio-Video and IT Test Solutions' => '音视频与IT测试方案',
		'Cable and Wire Test Solutions'    => '线缆测试方案',
		'Plugs and Sockets Test Solutions' => '插头插座测试方案',
		'Power Switch Test Solutions'     => '电源开关测试方案',
		'Transformer Test Solutions'      => '变压器测试方案',
		'Electric Toys Test Solutions'    => '电动玩具测试方案',
		'Energy Meter Test Solutions'    => '电表测试方案',
		'Motor-Operated Tool Test Solutions' => '电动工具测试方案',
		'E-Catalog'                        => '电子目录',
		'E-catalog'                        => '电子目录册',
		'Click the PDF icon to view the catalog' => '点击PDF图标下载电子目录册',
		'Welcome to ask for the hard copy catalog from our sales dept via' => '欢迎向上海力汕的业务部索取纸质目录册',
		'Related Case'                      => '相关案例',
		'Related Articles'                  => '相关文章',
		'Related Technical Articles'        => '相关技术文章',
		'News'                             => '新闻动态',
		'News Updates'                     => '新闻动态',
		'Recent News'                      => '最近新闻',
		'About Us'                         => '关于力汕',
		'Oversea Customers'                => '海外客户',
		'Technical Support'                => '技术支持',
		'Team Members'                     => '团队成员',
		'Awards & Certificates'            => '荣誉证书',
		'Privacy Policy'                   => '隐私政策',
		'Home'                             => '首页',
		'Related Products'                 => '相关产品',
		'Related Standards'                => '相关标准',
		'Related Applications'             => '相关应用',
		'Hot Products'                     => '热卖产品',
		'Latest News'                      => '行业新闻',
		'Our Customers'                    => '典型客户',
		'All Products'                     => '所有产品',
		'Successful Case'                  => '成功案例',
		'Global Projects, Proven Success'  => '全球项目，成功验证',
		'LISUN GROUP provides reliable test and measurement solutions with professional installation and training services worldwide.' => 'LISUN GROUP 为全球客户提供可靠的测试测量解决方案，并提供专业的安装与培训服务。',
		'Global Reach'                     => '全球覆盖',
		'150+ Countries'                   => '150+ 国家和地区',
		'Expert Engineers'                => '专家工程师',
		'Professional Team'               => '专业团队',
		'Reliable Service'                => '可靠服务',
		'Installation & Training'         => '安装与培训',
		'Search projects...'              => '搜索项目...',
		'Search projects'                 => '搜索项目',
		'All Regions'                     => '所有地区',
		'Grid view'                       => '网格视图',
		'List view'                       => '列表视图',
		'Why Choose LISUN GROUP'           => '为什么选择 LISUN GROUP',
		'20+ Years Experience'            => '20+ 年经验',
		'Focused on test & measurement'   => '专注测试与测量',
		'End-to-End Service'              => '端到端服务',
		'Solution, installation & training'=> '方案、安装与培训',
		'Experienced engineers worldwide' => '经验丰富的全球工程师',
		'Quality Assurance'               => '质量保证',
		'Reliable products & global support'=> '可靠产品与全球支持',
		'Product No:'                      => '产品型号:',
		'Product'                          => '产品',
		'Please add categories in Tools → Product Management' => '请在“工具 → 产品管理”中添加分类',
		'Specifications'                  => '规格参数',
		'Videos'                          => '视频',
		'Video'                           => '视频', // 2026-11-17 15:35 CST: Canonical product-detail tab uses the singular English label.
		'Downloads'                       => '下载',
		'Tech Articles'                   => '技术文章',
		'Other Downloads'                 => '其他下载',
		'Prev'                             => '上页',
		'Next'                             => '下页',
		'Read More'                        => '阅读更多',
		'Previous'                         => '上页',
		'Previous related product'         => '上一个相关产品',
		'Next related product'             => '下一个相关产品',
		'Leave a Message'                  => '给我们留言',
		'REQUEST A QUOTE'                  => '获取报价',
		'Request a Quote'                  => '获取报价',
		'Choose language'                  => '选择语言',
		'Main Navigation'                  => '主导航',
		'Open navigation menu'             => '打开导航菜单',
		'Open search'                      => '打开搜索',
		'Mobile navigation'               => '移动导航',
		'Navigation menu'                  => '导航菜单',
		'Products menu'                   => '产品菜单',
		'Product categories'              => '产品类别',
		'Product Categories'              => '产品分类',
		'Solutions menu'                  => '解决方案菜单',
		'Standards menu'                  => '标准菜单',
		'Standards organizations'         => '标准组织',
		'Search standards by keyword'     => '按关键词搜索标准',
		'Search IEC / ISO / EN...'        => '搜索 IEC / ISO / EN...',
		'Company menu'                    => '公司菜单',
		'No matching standards found'     => '未找到匹配的标准',
		'Select an organization'          => '选择组织',
		'to browse standards'             => '以浏览标准',
		'Sorry, no results found for your search.' => '很抱歉，没有找到搜索结果。',
		'Search results for:'             => '搜索：',
		'Search Results'                  => '搜索结果',
		'Back to home page'               => '返回首页',
		'Try the search below to find matching pages:' => '用搜索功能找找你要的内容吧！',
		'Oopps ! The page you are looking for can’t be found.' => '亲，你找的页面不存在，',
		'No cases found.'                 => '未找到案例。',
		'No posts found.'                 => '未找到文章。',
		'LISUN Theme Language'            => 'LISUN 主题语言',
		'Choose the language for theme-owned interface labels. Product and article content is unchanged.' => '选择主题界面文字的语言；产品和文章内容保持不变。',
		'Display language'                => '显示语言',
		'Follow site language'             => '跟随站点语言',
		'Quote form ID'                   => '报价表单 ID',
		'Message form ID'                 => '留言表单 ID',
		'Leave 0 to auto-detect the installed WPForms form.' => '填写 0 以自动检测已安装的 WPForms 表单。',
	);
}

/**
 * Translate strings sent through WordPress' lisun text domain.
 */
function lisun_theme_gettext( $translation, $text, $domain ) {
	if ( 'lisun' !== $domain || 'zh' !== lisun_theme_language() ) {
		return $translation;
	}

	$translations = lisun_theme_ui_translations();
	return isset( $translations[ $text ] ) ? $translations[ $text ] : $translation;
}
add_filter( 'gettext', 'lisun_theme_gettext', 20, 3 );

/**
 * Translate a raw theme label used by legacy templates that predate gettext.
 */
function lisun_theme_text( $text ) {
	$text = (string) $text;
	if ( 'zh' !== lisun_theme_language() ) {
		return $text;
	}

	$translations = lisun_theme_ui_translations();
	return isset( $translations[ $text ] ) ? $translations[ $text ] : $text;
}

/**
 * Return the contact values used by the shared top bar.
 *
 * The Chinese production site has a three-item business bar, while the
 * English site uses the email/WhatsApp pair stored in the existing ACF
 * fields. Keep both data sets in the common theme and select them from the
 * same language setting used by the navigation labels.
 */
function lisun_theme_top_contacts() {
	if ( 'zh' === lisun_theme_language() ) {
		return array(
			'email'  => array(
				'label' => '业务部',
				'href'  => '//wpa.qq.com/msgrd?v=3&uin=3403366755&site=qq&menu=yes',
				'class' => 'email qq1',
				'style' => 'background:url(/wp-content/themes/lisun/img/lis_06.png) left 12px no-repeat;padding-left:20px;',
			),
			'wechat' => array(
				'label' => '微信公众号',
				'href'  => '/wp-content/uploads/2020/10/w1.jpg',
				'class' => 'tel wechat1',
				'image' => '/wp-content/uploads/2020/10/w1.jpg',
				'style' => 'background:url(/wp-content/themes/lisun/img/lis_03.png) left center no-repeat;padding-left:25px;margin-right:10px;',
			),
			'phone'  => array(
				'label' => '18917996096',
				'href'  => 'tel:+8618917996096',
				'class' => 'tel wechat2',
				'image' => '/wp-content/uploads/2026/04/国内业务员微信二维码-Rachel.jpg',
				'style' => 'background:url(/wp-content/themes/lisun/img/lis_03.png) left center no-repeat;padding-left:25px;',
			),
		);
	}

	$email    = (string) get_field( 'email', 425 );
	$whatsapp = get_field( 'weixin', 425 );
	$whatsapp = is_array( $whatsapp ) ? $whatsapp : array();
	return array(
		'email' => array(
			'label' => $email,
			'href'  => 'mailto:' . $email,
			'class' => 'email fa fa-envelope-o',
		),
		'phone' => array(
			'label' => isset( $whatsapp['wechat_text2'] ) ? (string) $whatsapp['wechat_text2'] : '',
			'href'  => 'tel:' . ( isset( $whatsapp['wechat_text2'] ) ? (string) $whatsapp['wechat_text2'] : '' ),
			'class' => 'tel fa fa-whatsapp',
			'image' => isset( $whatsapp['wechat2'] ) ? (string) $whatsapp['wechat2'] : '',
		),
	);
}

/**
 * Resolve a WPForms form ID per site. English and Chinese installations have
 * historically used different IDs, so the common theme must not hard-code one.
 */
function lisun_theme_form_id( $type = 'message' ) {
	$type    = ( 'quote' === $type ) ? 'quote' : 'message';
	$option  = ( 'quote' === $type ) ? 'lisun_quote_form_id' : 'lisun_message_form_id';
	$custom  = absint( get_option( $option, 0 ) );
	if ( $custom > 0 ) {
		return $custom;
	}

	// The English production site uses form 9600 for both quote and message
	// contexts. The Chinese production/test site keeps the legacy message form
	// 8855, so only the language branch changes the automatic fallback order.
	$candidates = ( 'en' === lisun_theme_language() )
		? array( 9600, 8855 )
		: ( ( 'quote' === $type ) ? array( 9600, 8855 ) : array( 8855, 9600 ) );
	foreach ( $candidates as $candidate ) {
		$form = get_post( $candidate );
		if ( $form && 'wpforms' === $form->post_type ) {
			return $candidate;
		}
	}

	return $candidates[0];
}

function lisun_theme_language_sanitize( $value ) {
	$value = is_string( $value ) ? $value : 'auto';
	return in_array( $value, array( 'auto', 'en', 'zh' ), true ) ? $value : 'auto';
}

function lisun_theme_language_register_setting() {
	register_setting(
		'lisun_theme_language',
		'lisun_theme_language',
		array(
			'type'              => 'string',
			'default'           => 'auto',
			'sanitize_callback' => 'lisun_theme_language_sanitize',
		)
	);
	register_setting(
		'lisun_theme_language',
		'lisun_quote_form_id',
		array(
			'type'              => 'integer',
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	register_setting(
		'lisun_theme_language',
		'lisun_message_form_id',
		array(
			'type'              => 'integer',
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
}
add_action( 'admin_init', 'lisun_theme_language_register_setting' );

function lisun_theme_language_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$current = get_option( 'lisun_theme_language', 'auto' );
	$quote_form_id   = absint( get_option( 'lisun_quote_form_id', 0 ) );
	$message_form_id = absint( get_option( 'lisun_message_form_id', 0 ) );
	?>
	<div class="wrap">
		<h1><?php echo esc_html__( 'LISUN Theme Language', 'lisun' ); ?></h1>
		<p><?php echo esc_html__( 'Choose the language for theme-owned interface labels. Product and article content is unchanged.', 'lisun' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'lisun_theme_language' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="lisun_theme_language"><?php echo esc_html__( 'Display language', 'lisun' ); ?></label></th>
					<td>
						<select id="lisun_theme_language" name="lisun_theme_language">
							<option value="auto" <?php selected( $current, 'auto' ); ?>><?php echo esc_html__( 'Follow site language', 'lisun' ); ?></option>
							<option value="en" <?php selected( $current, 'en' ); ?>>English</option>
							<option value="zh" <?php selected( $current, 'zh' ); ?>>简体中文</option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lisun_quote_form_id"><?php echo esc_html__( 'Quote form ID', 'lisun' ); ?></label></th>
					<td><input class="small-text" type="number" min="0" id="lisun_quote_form_id" name="lisun_quote_form_id" value="<?php echo esc_attr( $quote_form_id ); ?>" /><p class="description"><?php echo esc_html__( 'Leave 0 to auto-detect the installed WPForms form.', 'lisun' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="lisun_message_form_id"><?php echo esc_html__( 'Message form ID', 'lisun' ); ?></label></th>
					<td><input class="small-text" type="number" min="0" id="lisun_message_form_id" name="lisun_message_form_id" value="<?php echo esc_attr( $message_form_id ); ?>" /><p class="description"><?php echo esc_html__( 'Leave 0 to auto-detect the installed WPForms form.', 'lisun' ); ?></p></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

function lisun_theme_language_add_settings_page() {
	add_options_page(
		'LISUN Theme Language',
		'LISUN Theme',
		'manage_options',
		'lisun-theme-language',
		'lisun_theme_language_settings_page'
	);
}
add_action( 'admin_menu', 'lisun_theme_language_add_settings_page' );
