/**
 * LISUN 转化行为埋点（验收第 11 项 · 增强转化追踪）
 * 覆盖：PDF 下载 / 视频点击+播放 / 产品详情点击 / WhatsApp·电话·邮箱·QQ 咨询
 * 依赖 window.dataLayer（footer.php 已先加载 GTM 并初始化 dataLayer）
 */
( function () {
	'use strict';

	function push( event, data ) {
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push( Object.assign( { event: event }, data || {} ) );
	}

	function labelOf( el ) {
		return ( el.textContent || '' ).trim().replace( /\s+/g, ' ' ).slice( 0, 120 );
	}

	// 1) 点击类埋点（事件委托）
	document.addEventListener( 'click', function ( e ) {
		var a = e.target && e.target.closest ? e.target.closest( 'a' ) : null;
		if ( ! a ) { return; }
		var href = a.getAttribute( 'href' ) || '';
		var label = labelOf( a );

		// PDF 下载
		if ( /\.pdf(\?|#|$)/i.test( href ) || a.classList.contains( 'product_details_right_pdf' ) || a.classList.contains( 'catalog_pdf' ) ) {
			push( 'pdf_download', { url: href, label: label } );
		}
		// 视频点击（YouTube 外链 / 内嵌链接）
		if ( /youtube\.com|youtu\.be/i.test( href ) ) {
			push( 'video_click', { url: href, label: label } );
		}
		// 产品详情点击
		if ( /\/products\//i.test( href ) ) {
			push( 'product_click', { url: href, label: label } );
		}
		// WhatsApp 咨询
		if ( /wa\.me|whatsapp|api\.whatsapp/i.test( href ) ) {
			push( 'whatsapp_click', { url: href, label: label } );
		}
		// 电话 / 邮箱 / QQ
		if ( /^tel:/i.test( href ) ) { push( 'tel_click', { url: href } ); }
		if ( /^mailto:/i.test( href ) ) { push( 'email_click', { url: href } ); }
		if ( /wpa\.qq\.com/i.test( href ) ) { push( 'qq_click', { url: href } ); }
	}, true );

	// 2) 视频播放埋点：监听 YouTube iframe postMessage（需 iframe 带 enablejsapi=1）
	window.addEventListener( 'message', function ( e ) {
		if ( typeof e.data !== 'string' ) { return; }
		var data;
		try { data = JSON.parse( e.data ); } catch ( err ) { return; }
		// 1 = PLAYING（真正开始播放）
		if ( data && data.event === 'onStateChange' && data.info === 1 ) {
			push( 'video_play', { videoId: data.id || '', origin: e.origin } );
		}
	} );
} )();
