/* ============================================================
   Detail page shared scripts (cases / applications / news)
   Extracted from single-cases.php, single-applications.php,
   single-news.php to remove duplicated JS.
   Depends on jQuery (loaded before this file).
   ============================================================ */
(function ($) {
    'use strict';

    /* ── 1. Related tab switching ── */
    function initDetailTabs() {
        var $wrap = $('.detail_tabs');
        if (!$wrap.length) {
            return;
        }

        function setTab(link) {
            var $link = $(link);
            var target = $link.data('tab');
            var $scope = $link.closest('.detail_tabs');
            var $scopeTabs = $scope.find('.tab_nav a');
            var $scopePanels = $scope.find('.tab_panel');
            $scopeTabs.parent().removeClass('active');
            $link.parent().addClass('active');
            $scopePanels.removeClass('active');
            $scope.find('#' + target).addClass('active');
            return false;
        }

        $wrap.each(function () {
            var $scope = $(this);
            var $tabs = $scope.find('.tab_nav a');
            var $panels = $scope.find('.tab_panel');
            $tabs.parent().removeClass('active');
            $tabs.filter('[data-tab="tab-content"]').parent().addClass('active');
            $panels.removeClass('active');
            $scope.find('#tab-content').addClass('active');
        });

        /* Treat the full tab button (including icon and its padding) as the hit area
         * on application and standard details, rather than only the anchor text. */
        $wrap.on('click', '.application_detail_tabs .tab_nav li, .standards_detail_tabs .tab_nav li', function (e) {
            var $link = $(this).children('a').first();
            if (!$link.length) {
                return;
            }
            e.preventDefault();
            setTab($link[0]);
        });

        $wrap.on('click', '.tab_nav a', function (e) {
            if ($(this).closest('.application_detail_tabs, .standards_detail_tabs').length) {
                return;
            }
            e.preventDefault();
            setTab(this);
        });
    }

    /* ── 2. Table toolbar (copy / download / fullscreen) ── */
    function initTableToolbar() {
        function showToast(message) {
            var $toast = $('.copy-toast');
            if (!$toast.length) {
                $toast = $('<div class="copy-toast"></div>').appendTo('body');
            }
            $toast.text(message).addClass('show');
            window.clearTimeout($toast.data('timer'));
            $toast.data('timer', window.setTimeout(function () {
                $toast.removeClass('show');
            }, 1800));
        }

        function tableToText(table) {
            var rows = [];
            $(table).find('tr').each(function () {
                var cells = [];
                $(this).find('th,td').each(function () {
                    cells.push($.trim($(this).text()).replace(/\s+/g, ' '));
                });
                rows.push(cells.join('\t'));
            });
            return rows.join('\n');
        }

        function tableToCsv(table) {
            var rows = [];
            $(table).find('tr').each(function () {
                var cells = [];
                $(this).find('th,td').each(function () {
                    var text = $.trim($(this).text()).replace(/\s+/g, ' ');
                    cells.push('"' + text.replace(/"/g, '""') + '"');
                });
                rows.push(cells.join(','));
            });
            return rows.join('\n');
        }

        function copyTable(table) {
            var text = tableToText(table);
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    showToast('Copied');
                });
                return;
            }
            var $area = $('<textarea></textarea>').val(text).css({ position: 'fixed', left: '-9999px', top: '0' }).appendTo('body');
            $area[0].select();
            document.execCommand('copy');
            $area.remove();
            showToast('Copied');
        }

        function downloadTable(table) {
            var blob = new Blob([tableToCsv(table)], { type: 'text/csv;charset=utf-8;' });
            var url = URL.createObjectURL(blob);
            var link = document.createElement('a');
            link.href = url;
            link.download = 'table.csv';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        }

        function toggleFullscreen(wrapper) {
            if (document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement) {
                if (document.exitFullscreen) document.exitFullscreen();
                else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
                else if (document.mozCancelFullScreen) document.mozCancelFullScreen();
                else if (document.msExitFullscreen) document.msExitFullscreen();
                return;
            }
            if (wrapper.requestFullscreen) wrapper.requestFullscreen();
            else if (wrapper.webkitRequestFullscreen) wrapper.webkitRequestFullscreen();
            else if (wrapper.mozRequestFullScreen) wrapper.mozRequestFullScreen();
            else if (wrapper.msRequestFullscreen) wrapper.msRequestFullscreen();
        }

        var toolbar = '' +
            '<div class="table-toolbar">' +
            '<button type="button" data-action="copy" aria-label="Copy table"><svg viewBox="0 0 24 24"><path d="M16 1H4c-1.1 0-2 .9-2 2v12h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/></svg>Copy</button>' +
            '<button type="button" data-action="download" aria-label="Download table"><svg viewBox="0 0 24 24"><path d="M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z"/></svg>Download</button>' +
            '<button type="button" data-action="fullscreen" aria-label="Fullscreen table"><svg viewBox="0 0 24 24"><path d="M5 5h6V3H3v8h2V5zm8-2v2h6v6h2V3h-8zM5 13H3v8h8v-2H5v-6zm14 6h-6v2h8v-8h-2v6z"/></svg>Fullscreen</button>' +
            '</div>';

        $('#tab-content .rich_text table').each(function () {
            var $table = $(this);
            if ($table.closest('.table-wrapper').length) {
                return;
            }
            $table.wrap('<div class="table-wrapper"><div class="table-scroll-container"></div></div>');
            $table.closest('.table-wrapper').prepend(toolbar);
        });

        $('#tab-content').on('click', '.table-toolbar button', function () {
            var $wrapper = $(this).closest('.table-wrapper');
            var table = $wrapper.find('table')[0];
            var action = $(this).data('action');
            if (action === 'copy') copyTable(table);
            if (action === 'download') downloadTable(table);
            if (action === 'fullscreen') toggleFullscreen($wrapper[0]);
        });
    }

    /* ── 3. Keep captcha + submit button on the same row ── */
    function initSidebarCaptchaSync() {
        function sync() {
            $('.left_wrap.sidebar .message_form .wpforms-form').each(function () {
                var $form = $(this);
                var $captcha = $form.find('.wpforms-field-captcha').last();
                var $submit = $form.find('> .wpforms-submit-container, > .wpforms-field-container + .wpforms-submit-container').first();
                if (!$submit.length) {
                    $submit = $form.find('.wpforms-submit-container').first();
                }
                if ($captcha.length && $submit.length && !$submit.closest('.wpforms-field-captcha').length) {
                    $captcha.append($submit);
                }
            });
        }

        sync();
        $(window).on('load', sync);
        setTimeout(sync, 300);
        setTimeout(sync, 1000);
        setTimeout(sync, 2000);

        $('.left_wrap.sidebar .message_form').each(function () {
            if (!window.MutationObserver) {
                return;
            }
            var observer = new MutationObserver(sync);
            observer.observe(this, { childList: true, subtree: true });
        });
    }

    /* ── 4. Phone country dropdown width follows the field width ── */
    function initSidebarPhoneDropdownWidth() {
        function sync() {
            $('.left_wrap.sidebar .message_form .iti').each(function () {
                var $iti = $(this);
                var $field = $iti.closest('.wpforms-field');
                var $box = $field.length ? $field : $iti.closest('.wpforms-field-container');
                var width = Math.round($box.innerWidth() || $iti.closest('.wpforms-form').innerWidth() || $iti.outerWidth());
                if (!width) {
                    return;
                }
                $iti.find('.iti__dropdown-content,.itidropdown-conten,.itidropdown-content,.iti__country-list,.iticountry-list').css({
                    width: width + 'px',
                    minWidth: width + 'px',
                    maxWidth: width + 'px',
                    boxSizing: 'border-box'
                });
            });
        }
        $(document).on('click focus', '.left_wrap.sidebar .message_form .iti input,.left_wrap.sidebar .message_form .iti__selected-country,.left_wrap.sidebar .message_form .iti__country-container', sync);
        $(window).on('resize', sync);
        setTimeout(sync, 300);
    }

    /* Match the single-product enquiry title on shared detail sidebars. */
    function initSidebarFormTitle() {
        $('.left_wrap.sidebar .message_form').find('h2, h3, .wpforms-title, .leave_form_title').each(function () {
            var $title = $(this);
            if ($title.hasClass('form-title-neon-target')) {
                return;
            }
            $title.addClass('form-title-neon-target');
            $title.prepend(
                '<svg class="form-neon-box" aria-hidden="true" focusable="false">' +
                '<rect class="form-neon-rect" x="0" y="0" width="100%" height="100%" rx="8" ry="8"></rect>' +
                '</svg>'
            );
        });
    }

    /* ── 5. Load detail images without relying on mouse/scroll events ── */
    function initDetailImageLoading() {
        var images = document.querySelectorAll('.detail_tabs img[data-src], .detail_tabs iframe[data-src]');
        if (!images.length) {
            return;
        }

        function load(element) {
            var source = element.getAttribute('data-src');
            if (source && source !== element.getAttribute('src')) {
                element.setAttribute('src', source);
            }
        }

        // 2026-10-12: IntersectionObserver works in PageSpeed's desktop run,
        // while the legacy loader depended on user focus/scroll/mouse events.
        if ('IntersectionObserver' in window) {
            var observer = new IntersectionObserver(function (entries, instance) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        load(entry.target);
                        instance.unobserve(entry.target);
                    }
                });
            }, { rootMargin: '300px 0px' });
            Array.prototype.forEach.call(images, function (element) {
                observer.observe(element);
            });
        } else {
            Array.prototype.forEach.call(images, load);
        }
    }

    /* 2026-11-12 11:22 CST: English news content still contains the legacy
     * .video[data-url] placeholder. Restore its YouTube click-to-play handler
     * inside news tabs only; other detail types and Chinese templates remain
     * outside this selector. */
    function initNewsVideoPlayback() {
        $('.news_detail_tabs').on('click', '.rich_text .video[data-url]', function (event) {
            event.preventDefault();
            var $video = $(this);
            var source = $video.attr('data-url');
            if (!source || !/^https:\/\/(?:www\.)?youtube(?:-nocookie)?\.com\/embed\//i.test(source)) {
                return;
            }
            $video.css({ position: 'relative', width: '100%', aspectRatio: '16 / 9' });
            $video.empty().append(
                '<iframe src="' + source + '" style="display:block;width:100%;height:100%;border:0;" frameborder="0"' +
                ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"' +
                ' allowfullscreen playsinline webkit-playsinline></iframe>'
            );
            $video.removeClass('video').addClass('video-playing');
        });
    }

    $(function () {
        initDetailTabs();
        initTableToolbar();
        initSidebarCaptchaSync();
        initSidebarPhoneDropdownWidth();
        initSidebarFormTitle();
        initDetailImageLoading();
        initNewsVideoPlayback();
    });
})(jQuery);
