<div class="leave_form">

    <h3>获取报价</h3>
<?php echo do_shortcode('[wpforms id="8855"]');?>
</div>

<!--[if lt IE 9]> <script type="text/javascript" src="/wp-content/themes/lisun/js/placeholder.js"></script><![endif]-->

<style type="text/css">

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

	.video:hover .vedio_play:before {
		color: #f00;
	}
	.video img{
		max-width: 100%;
		height: auto;
	}
    
    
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
#wpforms-9600-field_12-error{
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

#wpforms-9600-field_12-error{
	position:unset
}
  
  }
	.wpforms-field-medium {height:37px !important; font-size: 14px !important;}
    
    div.wpforms-container-full .wpforms-form textarea.wpforms-field-medium {
    height: 105px !important;}
    
    div.wpforms-container-full .wpforms-form .wpforms-field {
    padding: 2px 0 !important;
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

.leave_form {
  width: 100%;
  float: left;
  padding: 14px 18px 11px 18px;
  border: 1px solid #eaeaea;
  border-radius: 4px;
  border-top: 4px solid #08c;
  margin-bottom: 6px !important;
}




.wpforms-field-layout-columns{
    display: flex !important;
    justify-content: space-between !important;
    flex-wrap:wrap !important
}
.wpforms-layout-column-50 {
    width: calc(50% - 10px) !IMPORTANT;
}
.wpforms-field {
    display: flex !important;
    flex-direction: column !important;
}
.wpforms-layout-column>.wpforms-field-text>input,.leave_form input {
    width: 100% !important;
}

@media only screen and (max-width: 480px) {
.wpforms-layout-column-50 {
    width: 100% !IMPORTANT;
}
}
.awCaptchaWrap,#wpforms-8855-field_12-container {
    display: flex;
    flex-direction: row !important;
    justify-content: flex-start !important;
    align-items: center;
}
.awCaptchaWrap>input,#wpforms-8855-field_12-container>input{width:150px !important}
.awCaptchaWrap>p,.wpforms-field-container>#wpforms-8855-field_12-container>.wpforms-captcha-question{width:60px !important}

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