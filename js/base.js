$(function () {

    $(".list_language a").each(function(){ 

		if($(this).attr("href").indexOf(window.location.hostname) != -1) {

            $(".cur_language").empty().append($(this).html());

            $(".cur_language").find("img").css({"position":"absolute","top":"0","bottom":"0","left":"0","margin":"auto","background-color":"#08c"});

		}

    })



    var past_width = $(window).width();

    window.onresize = function(){

        if ($(window).width() != past_width){

            // window.location.href = window.location.href;

        }

    }



    $("img.aligncenter").each(function () {

        $(this).before("<b class='img_center_wrap'></b>");

        $(this).prev().html($(this));

    });



    $(".list_language").mouseleave(function () {

        $(".list_language").slideUp();

        $(".next-arrow").hide();

    });



    $(".language").click(function () {

        if ($(".list_language").css("display") == "none") {

            $(".list_language").slideDown();

            $(".next-arrow").show();

        } else {

            $(".list_language").slideUp();

            $(".next-arrow").hide();

        }

    });



    if (document.body.clientWidth > 1000) {

        $(".menu-item-has-children").hover(function () {

            $(this).children(".sub-menu").show();

        }).mouseleave(function () {

            $(this).children(".sub-menu").hide();

        });

    } else {
		// $(".heightauto").css("height","auto");
		
		visibleImgLazyload();

        $(".menu-item-has-children").append("<div class='nav_click'></div>");

        $(".nav_click").click(function () {

            if ($(this).prev().css("display") == "none") {

                $(this).parent().siblings().find(".sub-menu").slideUp();

                $(this).parent().siblings().find(".active-item").removeClass("active-item");

                $(this).prev().prev().addClass("active-item");

                $(this).prev().slideDown();

            } else {

                $(this).parent().find(".sub-menu").slideUp();

                $(this).parent().find(".active-item").removeClass("active-item");

                $(this).prev().prev().removeClass("active-item");

                $(this).prev().slideUp();

            }

        });

    }


    // Match production behavior: load media already inside the first
    // viewport before waiting for the first user interaction. This keeps
    // visible sidebar cards from rendering as blank placeholders while
    // preserving lazy loading below the fold.
    visibleImgLazyload();
    lisunScheduleShareThis();


    $(".m_search").click(function () {

        if ($(".search").css("display") == "none") {

            $(".search").show();

        } else {

            $(".search").hide();

        }

    });



    $(".m_nav").click(function () {

        if ($(".navigation").css("display") == "none") {

            $(".navigation").slideDown();

        } else {

            $(".navigation").slideUp();

        }

    });



    $(document).focus(function () {

        loadImage();

    });

    $(window).scroll(function () {

        loadImage();

    });

    $(window).mousemove(function () {

        loadImage();

    });


	
	
    // visibleImgLazyload();

});

var lisunShareThisScheduled = false;

function lisunScheduleShareThis() {
    if (lisunShareThisScheduled) {
        return;
    }
    lisunShareThisScheduled = true;

    var start = function () {
        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(lisunInitShareThis, { timeout: 2000 });
        } else {
            window.setTimeout(lisunInitShareThis, 200);
        }
    };

    if (document.readyState === 'complete') {
        window.setTimeout(start, 200);
    } else {
        window.addEventListener('load', start, { once: true });
        // Guarantee initialization if a slow subresource delays the load event.
        window.setTimeout(start, 3000);
    }
}

function lisunInitShareThis() {
    if (!document.querySelector('.sharethis-inline-share-buttons')
        || document.querySelector('script[data-lisun-sharethis]')) {
        return;
    }

    var scriptEle = document.createElement("script");
    scriptEle.type = "text/javascript";
    scriptEle.async = true;
    scriptEle.setAttribute("data-lisun-sharethis", "1");

    // ShareThis keeps separate publisher profiles for the Chinese and
    // English production sites. Select the same profile by public domain
    // so the shared theme renders the same channels on both installations.
    var lisunIsChineseSite = document.documentElement && /^zh(?:-|$)/i.test(document.documentElement.getAttribute("lang") || "")
        || /(?:^|\.)lisungroup\.cn$/i.test(window.location.hostname);
    var lisunShareThisProperty = lisunIsChineseSite ? "64aa9e5c1e26290019413db1" : "64852bedab7e090012d1dc72";
    var lisunShareThisProduct = lisunIsChineseSite ? "sop" : "inline-share-buttons";
    scriptEle.src = "//platform-api.sharethis.com/js/sharethis.js#property=" + lisunShareThisProperty + "&product=" + lisunShareThisProduct;

    var body = document.getElementsByTagName("body")[0];
    if (!body) {
        return;
    }
    body.insertBefore(scriptEle, body.firstChild);
}

function visibleImgLazyload() {

    var phase = 0;

    $("img").each(function () {

        var $this = $(this);

        var thisButtomTop = parseInt($(window).height()) + parseInt($(window).scrollTop());

        var thisTop = parseInt($(window).scrollTop()) - parseInt($this.height());

        var imgTop = parseInt($this.offset().top);

        if (imgTop && imgTop >= thisTop - phase && imgTop <= thisButtomTop + phase && $this.attr("data-src") && $this.attr("data-src") != $this.attr("src")) {

            $this.attr("src", $this.attr("data-src"));

        }

    });

    $(".heightauto").css("height","auto");
    
    $("iframe").each(function () {

        var $this = $(this);

        if ($this.attr("data-src") && $this.attr("data-src") != $this.attr("src")) {

            $this.attr("src", $this.attr("data-src"));

        }
    });

}

function loadImage() {
	
	$(".heightauto").css("height","auto");
	
	$(".video").css("visibility","visible");
	
	$(".footer_info").css("visibility","visible");
	
	$(".banner_info").css("visibility","visible"); 
	
	$("iframe").each(function () {

        var $this = $(this);

        if ($this.attr("data-src") && $this.attr("data-src") != $this.attr("src")) {

            $this.attr("src", $this.attr("data-src"));

        }

    });
	
    $("img").each(function () {

        var $this = $(this);

        if ($this.attr("data-src") && $this.attr("data-src") != $this.attr("src")) {

            $this.attr("src", $this.attr("data-src"));

        }

    });

    $(".relate_info .switch_wrap .switch_nav a").height($(".relate_info .switch_wrap .switch_item img").height());

    typeof fn === "function" ? fn() : false;

}
