$(function () {

    $(".right_wrap .navigation").before($(".right_wrap .nav-links")).remove();



    $(".right_wrap .newline").remove();



    if (document.body.clientWidth > 750) {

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



        $(".relate_info .switch_wrap .switch_item").each(function () {

            if ($(this).index() < 4) {

                $(this).addClass("active");

            }

        });



        // $(".right_wrap .list:nth-child(3n)").after("<div class='newline'></li>");



    } else {

        $(".relate_info .switch_wrap .switch_item").each(function () {

            if ($(this).index() < 2) {

                $(this).addClass("active");

            }

        });



        // $(".right_wrap .list:nth-child(2n)").after("<div class='newline'></li>");

    }

});