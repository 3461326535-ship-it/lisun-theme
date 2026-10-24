$(function () {
    $(".banner_info .switch_nav").hover(function () {
        $(this).find('a').show();
    }).mouseleave(function () {
        $(this).find('a').hide();
    });;

    $(".banner_info .switch_item").first().addClass("active");
	
    $(".about_info .switch_wrap .switch_item").first().addClass("active");

    $(".product_info .newline").remove();
    if (document.body.clientWidth > 1000) {
        $(".product_info .list:nth-child(4n+1)").after("<div class='newline'></div>");
    } else {
        $(".product_info .list:nth-child(2n+1)").after("<div class='newline'></div>");
    }

    if (document.body.clientWidth > 766) {
        $(".customer_info .switch_wrap .switch_item").each(function () {
            if ($(this).index() < 6) {
                $(this).addClass("active");
            }
        });
    } else {
        $(".customer_info .switch_wrap .switch_item").each(function () {
            if ($(this).index() < 3) {
                $(this).addClass("active");
            }
        });
    }

    $(".vedio").click(function () {
        var h = $(this).height();
        $(this).empty().append('<iframe height="' + h + '" src="' + $(this).attr('data-href') + '" frameborder="0" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>');
    });

    $(".switch_nav .prev").click(function () {
        var item_len = $(this).parent().parent().find(".switch_item").length;
        var item_active_len = $(this).parent().parent().find(".switch_item.active").length;
        $(this).parent().parent().find(".switch_item").eq(0).before($(this).parent().parent().find(".switch_item").eq(item_len - 1));
        $(this).parent().parent().find(".switch_item").eq(item_active_len).removeClass("active");
        $(this).parent().parent().find(".switch_item").eq(0).addClass("active");
    });
    $(".switch_nav .next").click(function () {
        var item_len = $(this).parent().parent().find(".switch_item").length;
        var item_active_len = $(this).parent().parent().find(".switch_item.active").length;
        $(this).parent().parent().find(".switch_item").eq(item_active_len).addClass("active");
        $(this).parent().parent().find(".switch_item").eq(0).removeClass("active");
        $(this).parent().parent().find(".switch_item").eq(item_len - 1).after($(this).parent().parent().find(".switch_item").eq(0));
    });

    $(".application_info .right_wrap .list a:nth-child(5n)").after("<div class='newline'></div>");
});

function fn() {
	if (window.__lisunBannerTimerStarted) { return; }
	window.__lisunBannerTimerStarted = true;

    var bannerItems = $(".banner_info .switch_item");

    function getVisibleBannerImage(item) {
        var mobile = window.matchMedia && window.matchMedia("(max-width: 965px)").matches;
        return $(item).find(mobile ? "img.m-show" : "img.p-show").get(0);
    }

    function prepareBannerImage(item, callback) {
        var image = getVisibleBannerImage(item);
        if (!image) {
            callback(false);
            return;
        }

        // Hidden slides use native lazy loading; force the next slide to
        // load now so waiting for its load event cannot stall the carousel.
        image.loading = "eager";

        var source = image.getAttribute("data-src");
        if (source && image.getAttribute("src") !== source) {
            var finished = false;
            var finish = function () {
                if (finished) return;
                finished = true;
                image.onload = null;
                image.onerror = null;
                callback(image.naturalWidth > 0);
            };
            image.onload = finish;
            image.onerror = finish;
            image.src = source;
            if (image.complete) finish();
            return;
        }

        if (image.complete) {
            callback(image.naturalWidth > 0);
            return;
        }

        image.onload = function () { callback(image.naturalWidth > 0); };
        image.onerror = function () { callback(false); };
    }

    function nextBannerIndex() {
        var activeIndex = bannerItems.filter(".active").index();
        return (activeIndex + 1) % bannerItems.length;
    }

    function preloadNextBanner() {
        if (bannerItems.length < 2) return;
        prepareBannerImage(bannerItems.eq(nextBannerIndex()).get(0), function () {});
    }

    function isPointerOverPausedArea() {
        return $(".top_info:hover, .nav_info:hover, .banner_info:hover").length > 0;
    }

    function advanceBanner() {
        if (bannerItems.length < 2 || isPointerOverPausedArea()) return;

        var currentIndex = bannerItems.filter(".active").index();
        var targetIndex = nextBannerIndex();
        prepareBannerImage(bannerItems.eq(targetIndex).get(0), function (loaded) {
            if (loaded && bannerItems.filter(".active").index() === currentIndex) {
                bannerItems.eq(targetIndex).addClass("active").siblings(".switch_item").removeClass("active");
                preloadNextBanner();
            }
        });
    }

    preloadNextBanner();
    setInterval(advanceBanner, 5000);

    setInterval(function () {
        var item_len = $(".customer_info .switch_item").length;
        var len = $(".customer_info .switch_item.active").length;
        $(".customer_info .switch_item").eq(len).addClass("active");
        $(".customer_info .switch_item.active").eq(0).removeClass("active");
        $(".customer_info .switch_item").eq(item_len - 1).after($(".customer_info .switch_item").eq(0));
    }, 2000);

    if (document.body.clientWidth > 1000) {
        var t_img = setTimeout(function () {
            if ($(".application_info .left_wrap .img_wrap").height() > 100) {
                clearTimeout(t_img); // 清除定时器
                $(".application_info .right_wrap .list a").width($(".application_info .left_wrap .img_wrap").height() / 2);
                $(".application_info .right_wrap .list a").height($(".application_info .left_wrap .img_wrap").height() / 2);
                $(".application_info .right_wrap .list a").show();
            }
        }, 500);
    }
}
