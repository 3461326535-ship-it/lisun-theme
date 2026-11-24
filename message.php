<?php
$message_variant = isset( $message_variant ) ? (string) $message_variant : 'contact';
$message_is_quote = ( 'quote' === $message_variant );
$message_is_zh = ( 'zh' === lisun_theme_language() );
$message_title = $message_is_quote
	? lisun_theme_text( 'REQUEST A QUOTE' )
	: ( $message_is_zh ? '在线提交需求' : lisun_theme_text( 'Leave a Message' ) );
?>
<?php if ( $message_is_quote ) : ?>
<!--[if lt IE 9]> <script type="text/javascript" src="/wp-content/themes/lisun/js/placeholder.js"></script><![endif]-->
<?php endif; ?>

<div class="leave_form<?php echo $message_is_quote ? ' leave_form--quote' : ''; ?>">

    <h3><?php echo esc_html( $message_title ); ?></h3>

    <?php if ( ! $message_is_quote ) : ?>
        <p><?php echo esc_html( $message_is_zh ? '您的电子邮件地址不会被公开。 必需的地方已做标记 *' : 'Your email address will not be published. Required fields are marked *' ); ?></p>
    <?php endif; ?>
<?php echo do_shortcode( '[wpforms id="' . absint( lisun_theme_form_id( $message_is_quote ? 'quote' : 'message' ) ) . '"]' ); ?>
</div>



	<style>
	<?php if ( $message_is_quote ) : ?>
	.video {
		float: left;
		cursor: pointer;
		text-align: center;
	}
	.video_play {
		position: absolute;
		z-index: 66;
		left: 50%;
		margin-left: -30px;
		top: 50%;
		margin-top: -13px;
		background: #fff;
		height: 20px;
	}
	.video_play:before {
		content: "\f16a";
		font-size: 60px;
		margin-top: -20px;
		filter: progid:DXImageTransform.Microsoft.Alpha(Opacity=80);
		opacity: 0.8;
	}
	.video:hover .vedio_play:before { color: #f00; }
	.video img { max-width: 100%; height: auto; }
	<?php endif; ?>

	   *, *:before, *:after {
  box-sizing: border-box;
} 
	 .formwrap{	
		padding: 14px 18px;
		border: 1px solid #eaeaea;
		border-radius: 4px;
		border-top: 4px solid #08c
	 }
	  .formwrap .wpforms-field{
		  padding: 4px 0px !important;
	  }
	 .formwrap input, textarea{	
		font-size:13px !important;
	 }
	 .formwrap button[type="submit"]{	
		padding: 0 !important;
		width: 98px !important;
		height: 34px !important;
		border-radius: 34px !important;
		line-height: 34px !important;
		margin-top: 30px !important;
		background: #08c !important;
		border: none !important;
		color: #fff !important;
		cursor: pointer !important;
		    margin-top: 0 !important;
	 }
	 .formwrap h3 {
		width: 100%;
		font-size: 14px;
		font-weight: 800;
     }
	 .formwrap p {
		width: 100%;
		color: #666;
		padding: 14px 0 10px;
    }
	.formwrap .wpforms-container{
		margin-top:0
	}
	
	.wpforms-captcha-equation{
		position:relative !important;
        top: -9px;
	}
	
	div.wpforms-container-full .wpforms-form .wpforms-captcha-math input {

      width: 90px !important
  
}
.wpforms-submit-container{
	text-align:right;

}
.wpforms-submit-container button{
		top:-22px;
		position:relative !important;

}


.wpforms-captcha-math{
	    position: relative !important;
    top: 28px;
}
.wpforms-captcha-math{
	width:50%;
	z-index:999
}

div.wpforms-container-full .wpforms-form .wpforms-submit-container {
    padding: 10px 0 0 0;
    clear: both;
    position: relative;
    width: 50%;
    float: right;
    z-index: 9999;
}
div.wpforms-container-full .wpforms-form .wpforms-field-captcha .wpforms-error{
	position:absolute
}

.formwrap .wpforms-container {
    padding-bottom: 10px;
}
@media only screen and (max-width: 768px) {
 
    div.wpforms-container-full .wpforms-form .wpforms-field>* {
       max-width: 103% !important;
    }

	
	 .wpforms-submit-container button{
		top:-22px;
		position:unset !important;

}


.wpforms-captcha-math{
	    position: unset !important;
    top: 28px;
}
.wpforms-captcha-math{
	width:100%;
	z-index:999
}

div.wpforms-container-full .wpforms-form .wpforms-submit-container {
  
    width: 100%;
   
}
	.wpforms-submit-container{
	text-align:left;

}

div.wpforms-container-full .wpforms-form .wpforms-field-captcha .wpforms-error{
	position:unset
}
  
  }

/* 2026-11-24 16:20 CST: 目录册页（.catalog_info）移动端表单修正。
   上面那段 ≤768 的规则把验证码和提交容器都撑成 width:100%、按钮 text-align:left，
   于是算式和按钮被拆成上下两行、按钮孤零零贴在左边。这里按容器限定覆盖为：
   验证码与按钮同排、按钮靠右并与输入框右边缘对齐；右栏底部 60px 留白收到 24px。
   本 partial 也被 news / cases / 产品详情等侧栏复用，所以只在 .catalog_info 下生效。 */
@media only screen and (max-width: 768px) {
	.catalog_info .right_wrap .leave_form form {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		width: 100%;
		box-sizing: border-box;
	}
	.catalog_info .right_wrap .leave_form .wpforms-field-container {
		display: contents;
	}
	.catalog_info .right_wrap .leave_form .wpforms-field {
		flex: 1 1 100%;
	}
	.catalog_info .right_wrap .leave_form .wpforms-field-captcha {
		flex: 0 1 auto;
	}
	.catalog_info .right_wrap .leave_form .wpforms-captcha-math {
		width: auto;
	}
	.catalog_info .right_wrap .leave_form .wpforms-submit-container {
		width: auto;
		float: none;
		clear: none;
		margin: 0 0 0 auto;
		padding: 0 0 0 12px;
		text-align: right;
	}
	.catalog_info .right_wrap {
		padding-bottom: 24px;
	}
}
	.wpforms-field-medium {height:<?php echo $message_is_quote ? '37px' : '45px'; ?> !important; font-size: 14px !important;}
    
    div.wpforms-container-full .wpforms-form textarea.wpforms-field-medium {
    height: <?php echo $message_is_quote ? '105px' : '120px'; ?> !important;}
    
    div.wpforms-container-full .wpforms-form .wpforms-field {
    padding: <?php echo $message_is_quote ? '2px' : '5px'; ?> 0 !important;
    clear: both;
}

div.wpforms-container-full .wpforms-form button[type=submit] {
    padding: 0 !important;
    width: 98px !important;
    height: 34px !important;
    border-radius: 34px !important;
    line-height: 34px !important;
    margin-top: 30px !important;
    background: #08c !important;
    border: none !important;
    color: #fff !important;
    cursor: pointer !important;
    margin-top: 0 !important;
}
	.wpforms-confirmation-container-full, div[submit-success]>.wpforms-confirmation-container-full:not(.wpforms-redirection-message) {
    background: #e0ffc7;
    border: 1px solid #b4d39b;
    box-sizing: border-box;
    float: left !important;
    width: 100% !important;
    text-align: center !important;
}
    
	div.wpforms-container-full .wpforms-form input.wpforms-field-large {
  font-size: 14px;
}

.wpforms-field-layout-columns{
    display: flex !important;
    justify-content: space-between !important;
    flex-wrap: wrap !important;
}
.wpforms-layout-column-50 {
    width: calc(50% - 10px) !important;
}
.wpforms-field {
    display: flex !important;
    flex-direction: column !important;
}
.wpforms-field-hidden {
    display: none !important;
    padding: 0 !important;
}
.wpforms-layout-column > .wpforms-field-text > input,
.leave_form input {
    width: 100% !important;
}

@media only screen and (max-width: 480px) {
    .wpforms-layout-column-50 {
        width: 100% !important;
    }
}
	<?php if ( $message_is_quote ) : ?>
	.leave_form--quote {
	  width: 100%;
	  float: left;
	  padding: 14px 18px 11px 18px;
	  border: 1px solid #eaeaea;
	  border-radius: 4px;
	  border-top: 4px solid #08c;
	  margin-bottom: 6px !important;
	}
	<?php endif; ?>
	</style>
<script type="text/javascript">
	$(function() {
		$(".video").click(function() {
			$(this).empty().append(
				'<iframe  src="' + $(this).attr("data-url") +
				'"width="100%" height="500" frameborder="0" allow="accelerometer;autoplay;encrypted-media;gyroscope;picture-in-picture" allowfullscreen></iframe>'
			);
			$(this).removeClass("video");	
		})
	});
</script>
