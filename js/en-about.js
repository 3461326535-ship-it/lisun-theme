/* 2026-11-11 11:55 CST: English-only lazy YouTube player; Chinese continues to use about.js/Bilibili. */
$(function () {
    if (document.body.clientWidth > 1000) {
        $(".left_wrap").height($(".right_wrap").height() - 40);
        $(".left_wrap img").show();
        $(".vedio").click(function () {
            $(this).empty().append(
                '<iframe height="' + ($(".right_wrap").height() - 40) + '" src="' + $(this).attr("data-src") + '" frameborder="0" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>'
            );
        });
        $(".awards_info .list3").after("<div class='newline'></li>");
    } else {
        $(".left_wrap iframe.about-video-iframe").height($(this).width() * 0.5625);
    }
});
