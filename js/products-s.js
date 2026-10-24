$(function () {

    $(".img_nav a").click(function () {

        var index = $(this).index();

        $(".swiper-wrapper .switch_item").eq(index).addClass("active").siblings().removeClass("active");

    });



    $(".img_info .switch_item").first().addClass("active");

    $(".tab_nav li").first().addClass("active");

    $(".tab_content>li.rich_text").first().addClass("active");

    $(".tab_nav li").click(function () {

        var index = $(this).index();

        $(this).addClass("active").siblings().removeClass("active");

        $(".tab_content>li.rich_text").eq(index).addClass("active").siblings().removeClass("active");

    });



    $(".img_info .imglist").click(function () {

        $("body").append('<div class="lightboxOverlay"></div>');

        $("body").append('<div class="lightbox"><span class="closeLightbox"></span></div>');

        $(".lightboxOverlay").show();

        $(".lightbox").append("<img src='" + $(".img_info .active").attr("data-src") + "' />").show();

    });



    $(".img_info .vediolist").click(function() {

        $("body").append('<div class="lightboxOverlay"></div>');

        $("body").append('<div class="lightbox"><span class="closeLightbox"></span></div>');

        $(".lightboxOverlay").show();

        $(".lightbox").append(

            '<iframe  src="' + $(this).attr("data-src") +

            '"width="100%" height="100%" frameborder="0" allow="accelerometer;autoplay;encrypted-media;gyroscope;picture-in-picture" allowfullscreen></iframe>'

        );

    });

    

    if ($(".img_info").height() < $(".title_info").height()) {

        $(".leave_form p").hide();

    }



    $(document).on("click", ".closeLightbox", function () {

        $(".lightbox").remove();

        $(".lightboxOverlay").remove();

    });



    if (document.body.clientWidth > 1000) {

        $(".left_wrap .first_title").after($(".menu-item-41 > .sub-menu").clone());

        $(".left_wrap .sub-menu > *").removeAttr('class');

        $('.sub-menu .sub-menu').before("<div class='sub_click'></div>");

        $('.sub-menu').siblings('a').addClass("has_item");

        $('.sub_click').click(function () {

            if ($(this).siblings('.sub-menu').css("display") == "none") {

                $(this).siblings('.sub-menu').slideDown();

            } else {

                $(this).siblings('.sub-menu').slideUp();

            }

        });

    }



    if (document.body.clientWidth > 766) {

        $(".relate_info .switch_wrap .switch_item").each(function () {

            if ($(this).index() < 4) {

                $(this).addClass("active");

            }

        });

    } else {

        $(".relate_info .switch_wrap .switch_item").each(function () {

            if ($(this).index() < 2) {

                $(this).addClass("active");

            }

        });

    }

    $(".relate_info .switch_wrap .switch_nav").height($(".relate_info .switch_wrap .switch_item a").height());

    var item_len = $(".relate_info .switch_item").length;

    var len = $(".relate_info .switch_item.active").length;

    if (item_len > len) {

        setInterval(function () {

            $(".relate_info .switch_item").eq(len).addClass("active");

            $(".relate_info .switch_item.active").eq(0).removeClass("active");

            $(".relate_info .switch_item").eq(item_len - 1).after($(".relate_info .switch_item").eq(0));

        }, 4000);

    }



    $(".switch_nav .prev").click(function () {

        var item_len = $(this).parent().parent().find(".switch_item").length;

        var item_active_len = $(this).parent().parent().find(".switch_item.active").length;

        $(this).parent().parent().find(".switch_item").eq(0).before($(this).parent().parent().find(".switch_item").eq(item_len - 1));

        $(this).parent().parent().find(".switch_item").eq(0).addClass("active");

        $(this).parent().parent().find(".switch_item").eq(item_active_len).removeClass("active");

    });



    $(".switch_nav .next").click(function () {

        var item_len = $(this).parent().parent().find(".switch_item").length;

        var item_active_len = $(this).parent().parent().find(".switch_item.active").length;

        $(this).parent().parent().find(".switch_item").eq(item_active_len).addClass("active");

        $(this).parent().parent().find(".switch_item").eq(0).removeClass("active");

        $(this).parent().parent().find(".switch_item").eq(item_len - 1).after($(this).parent().parent().find(".switch_item").eq(0));

    });

});