    (function($) {
        $(function() {

            /* ── 修复1：小图点击切换大图 ── */
            $(document).on('click', '.img_info .imglist', function(e) {
                e.preventDefault();
                e.stopPropagation();
                // 若点击源是放大镜图标，交给 zoom handler 处理，此处跳过
                if ($(e.target).hasClass('zoom') || $(e.target).closest('.zoom').length) return;
                var $this = $(this);

                // 切换大图 active
                $('.img_info .imglist').removeClass('active');
                $this.addClass('active');

                // 懒加载当前大图（若未加载）
                var $mainImg = $this.find('img');
                if ($mainImg.attr('data-src')) {
                    $mainImg.attr('src', $mainImg.attr('data-src')).removeAttr('data-src');
                }

                // 同步缩略图导航高亮
                var idx = $('.img_info .imglist').index($this);
                $('.img_nav a').removeClass('active');
                $('.img_nav a').eq(idx).addClass('active');

                // 懒加载缩略图
                var $navThumb = $('.img_nav a').eq(idx).find('img');
                if ($navThumb.attr('data-src')) {
                    $navThumb.attr('src', $navThumb.attr('data-src')).removeAttr('data-src');
                }
            });

            /* ── 修复1：缩略图导航切换大图 ── */
            $(document).on('click', '.img_nav a', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var $this  = $(this);
                var idx    = $('.img_nav a').index($this);

                // 缩略图高亮
                $('.img_nav a').removeClass('active');
                $this.addClass('active');

                // 懒加载缩略图自身
                var $navImg = $this.find('img');
                if ($navImg.attr('data-src')) {
                    $navImg.attr('src', $navImg.attr('data-src')).removeAttr('data-src');
                }

                // 切换大图
                var $items = $('.img_info .imglist');
                $items.removeClass('active');
                var $target = $items.eq(idx);
                $target.addClass('active');

                // 懒加载大图
                var $bigImg = $target.find('img');
                if ($bigImg.attr('data-src')) {
                    $bigImg.attr('src', $bigImg.attr('data-src')).removeAttr('data-src');
                }
            });

            
        });
    })(jQuery);

    (function($) {
        $(function() {
            // Tab 切换
            var $tabNav     = $('.right_header_sticky .tab_nav');
            var $tabContent = $('.tab_content');
            var $tabItems   = $tabNav.find('li');
            var $contentItems = $tabContent.find('> li');

            var ANIM_MAP = {
                bounce : 'anim-bounce',
                zoom   : 'anim-zoom',
                swing  : 'anim-swing',
                spin   : 'anim-spin'
            };

            $tabItems.each(function() {
                var $tabItem = $(this);
                var tabId = $tabItem.data('tab');
                if (!tabId) return;
                var $contentItem = $contentItems.filter('#tab-' + tabId);
                if ($contentItem.length === 0) { $tabItem.hide(); return; }
                var contentHtml = $contentItem.html();
                var hasContent = false;
                if (contentHtml) {
                    var cleanHtml = contentHtml
                        .replace(/<script[^>]*>[\s\S]*?<\/script>/gi, '')
                        .replace(/<style[^>]*>[\s\S]*?<\/style>/gi, '')
                        .replace(/<!--[\s\S]*?-->/g, '')
                        .replace(/<[^>]+>/g, '')
                        .trim();
                    hasContent = cleanHtml.length > 0;
                }
                if (!hasContent) { $tabItem.hide(); }
            });

            function playIconAnim($li) {
                var animType  = $li.data('anim') || 'bounce';
                var animClass = ANIM_MAP[animType] || 'anim-bounce';
                var icon = $li.find('.tab-icon')[0];
                if (!icon) return;
                var fresh = icon.cloneNode(true);
                fresh.classList.remove('anim-bounce', 'anim-zoom', 'anim-swing', 'anim-spin');
                icon.parentNode.replaceChild(fresh, icon);
                requestAnimationFrame(function() {
                    requestAnimationFrame(function() { fresh.classList.add(animClass); });
                });
            }

            if ($tabItems.length > 0) {
                var $visibleItems = $tabItems.filter(':visible');
                var $activeTab = $visibleItems.filter('.active');
                if ($activeTab.length === 0 && $visibleItems.length > 0) {
                    $activeTab = $visibleItems.first();
                    $activeTab.addClass('active');
                    $contentItems.first().addClass('active');
                }
                setTimeout(function() {
                    if ($activeTab.length) playIconAnim($activeTab);
                }, 300);
            }

            $tabItems.on('click', function() {
                var $this = $(this);
                var tabId = $this.data('tab');
                if (!tabId) return;
                $tabItems.removeClass('active');
                $this.addClass('active');
                $contentItems.removeClass('active');
                $contentItems.filter('#tab-' + tabId).addClass('active');
                playIconAnim($this);
            });

            // ✅ 修复1：移动端 Tab 右侧遮罩 — 滚到底时隐藏
            (function() {
                var $nav = $tabNav;
                if (!$nav.length) return;
                var $sticky = $nav.closest('.right_header_sticky');
                function updateMask() {
                    if (window.innerWidth >= 768) return;
                    var el = $nav[0];
                    var atEnd = el.scrollLeft + el.clientWidth >= el.scrollWidth - 4;
                    $sticky.toggleClass('tab-scroll-end', atEnd);
                }
                $nav.on('scroll', updateMask);
                $(window).on('resize orientationchange', updateMask);
                setTimeout(updateMask, 400);
            })();

            // ✅ 视频播放：监听透明覆盖层点击，完全绕开旧 .vedio 事件竞争
            $(document).on('click', '.yt-click-layer', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var $wrap = $(this).closest('.yt-video-wrap');
                var src = $wrap.data('embed');
                if (!src) return;
                // 锁定当前高度，防止替换 iframe 后容器塌陷
                var h = $wrap.outerHeight();
                $wrap.css({ height: h + 'px', 'aspect-ratio': 'unset' });
                $wrap.html(
                    '<iframe src="' + src + '" style="display:block;width:100%;height:100%;border:0;"' +
                    ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"' +
                    ' allowfullscreen playsinline webkit-playsinline></iframe>'
                );
            });
            // 兼容旧 .vedio（外部 JS 可能还在用）
            $(document).on('click', '.vedio', function() {
                var $el = $(this);
                var src = $el.attr('data-src');
                if (!src) return;
                $el.empty().append(
                    '<iframe src="' + src + '" width="100%" height="500" frameborder="0"' +
                    ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"' +
                    ' allowfullscreen playsinline webkit-playsinline></iframe>'
                );
                $el.removeClass('vedio');
            });

            // Normalize legacy lazy placeholders that lost the `data:` scheme.
            // This is limited to product-detail images and leaves all layout
            // and loading behavior unchanged.
            $('img[data-src]').each(function() {
                var source = $(this).attr('src') || '';
                if (/^image\/gif;base64,/i.test(source)) {
                    $(this).attr('src', 'data:' + source);
                }
            });

            /*
             * Product descriptions use .right_col_scroll rather than the
             * .detail_tabs wrapper used by the shared detail templates.  The
             * shared lazy-loader therefore never sees these content images:
             * they remain 1x1 GIF placeholders and collapse to a thin line.
             * Load the actual rich-text media with the same viewport-aware
             * behavior, without changing any dimensions or layout rules.
             */
            (function loadProductRichTextMedia() {
                var media = document.querySelectorAll(
                    '.right_col_scroll .rich_text img[data-src], ' +
                    '.right_col_scroll .rich_text iframe[data-src]'
                );
                if (!media.length) return;

                function load(element) {
                    var source = element.getAttribute('data-src');
                    if (!source) return;
                    if (source !== element.getAttribute('src')) {
                        element.setAttribute('src', source);
                    }
                    element.removeAttribute('data-src');
                }

                // Keep the production layout's intrinsic ratio while a lazy
                // image is still off-screen. The production markup includes
                // srcset; the test site's sanitized content may not, so add
                // the equivalent width candidate before observing it.
                Array.prototype.forEach.call(media, function(element) {
                    var source = element.getAttribute('data-src');
                    var width = element.getAttribute('width');
                    if (source && width && !element.getAttribute('srcset')) {
                        element.setAttribute('srcset', source + ' ' + width + 'w');
                    }
                });

                if ('IntersectionObserver' in window) {
                    var observer = new IntersectionObserver(function(entries, instance) {
                        entries.forEach(function(entry) {
                            if (entry.isIntersecting) {
                                load(entry.target);
                                instance.unobserve(entry.target);
                            }
                        });
                    }, { rootMargin: '300px 0px' });
                    Array.prototype.forEach.call(media, function(element) {
                        observer.observe(element);
                    });
                } else {
                    Array.prototype.forEach.call(media, load);
                }
            })();
        });
    })(jQuery);

    /* Keep the product form's captcha and submit button in the production layout. */
    (function($) {
        $(function() {
            $('.message_form .wpforms-form').each(function() {
                var $form = $(this);
                var $captcha = $form.find('.wpforms-field-captcha').first();
                var $submitContainer = $form.find('.wpforms-submit-container').first();
                var $fieldContainer = $form.find('.wpforms-field-container').first();
                if (!$captcha.length || !$submitContainer.length || !$fieldContainer.length) return;

                /* Keep the production sibling structure idempotently even
                 * when server rendering initially nests submit in captcha. */
                var $row = $captcha.closest('.captcha-submit-row');
                if (!$row.length) {
                    $submitContainer.detach();
                    $captcha.wrap('<div class="captcha-submit-row"></div>');
                    $row = $captcha.parent();
                }
                if (!$submitContainer.parent().is($row)) {
                    $row.append($submitContainer);
                }
                if (!$row.parent().is($fieldContainer)) {
                    $fieldContainer.append($row);
                }
            });
        });
    })(jQuery);

    (function($) {
        'use strict';

        var ICONS = {
            copy: '<svg viewBox="0 0 24 24"><path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/></svg>',
            download: '<svg viewBox="0 0 24 24"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/></svg>',
            fullscreen: '<svg viewBox="0 0 24 24"><path d="M7 14H5v5h5v-2H7v-3zm-2-4h2V7h3V5H5v5zm12 7h-3v2h5v-5h-2v3zM14 5v2h3v3h2V5h-5z"/></svg>',
            exitFullscreen: '<svg viewBox="0 0 24 24"><path d="M5 16h3v3h2v-5H5v2zm3-8H5v2h5V5H8v3zm6 11h2v-3h3v-2h-5v5zm2-11V5h-2v5h5V8h-3z"/></svg>'
        };

        function initEnhancedTables() {
            $('table').each(function() {
                var $table = $(this);
                if ($table.closest('.table-wrapper').length) return;
                if ($table.parent().hasClass('table-scroll-container')) return;
                if ($table.closest('.tab_nav, .nav, .menu').length) return;

                var $wrapper = $('<div class="table-wrapper"></div>');
                var $toolbar = $('<div class="table-toolbar">' +
                    '<button data-action="copy" title="Copy table (Markdown)">' + ICONS.copy + ' Copy</button>' +
                    '<button data-action="download" title="Download CSV">' + ICONS.download + ' Download</button>' +
                    '<button data-action="fullscreen" title="Fullscreen">' + ICONS.fullscreen + ' Fullscreen</button>' +
                '</div>');
                var $scrollContainer = $('<div class="table-scroll-container"></div>');

                $table.wrap($wrapper);
                $table.closest('.table-wrapper').prepend($toolbar);
                $table.wrap($scrollContainer);

                setTimeout(function() {
                    forceScrollbarVisibility($table);
                    applySmartCellWrapping($table);
                    checkScrollbar($table);
                }, 50);
            });
        }

        function forceScrollbarVisibility($table) {
            if (window.innerWidth >= 768) return;
            var $container = $table.parent('.table-scroll-container');
            if (!$container.length) return;
            $container.css({
                'overflow-x': 'auto',
                'overflow-y': 'scroll',
                'scrollbar-width': 'thin',
                'scrollbar-gutter': 'stable',
                '-ms-overflow-style': 'scrollbar'
            });
            var uniqueId = 'scrollbar-' + Math.random().toString(36).substr(2, 9);
            $container.addClass(uniqueId);
            var style = document.createElement('style');
            style.innerHTML = '.' + uniqueId + '{scrollbar-gutter:stable!important;}' +
                '.' + uniqueId + '::-webkit-scrollbar{height:8px!important;display:block!important;}' +
                '.' + uniqueId + '::-webkit-scrollbar-track{background:#f5f5f5!important;}' +
                '.' + uniqueId + '::-webkit-scrollbar-thumb{background:#d0d0d0!important;border-radius:4px!important;min-height:40px!important;}' +
                '.' + uniqueId + '::-webkit-scrollbar-thumb:hover{background:#b0b0b0!important;}';
            document.head.appendChild(style);
        }

        var MOBILE_TABLE_CONFIG = {
            baseColumnWidth: 80,
            targetLines: 3,
            maxColumnWidth: 320,
            expandRatio: 1.2,
            maxIterations: 12
        };

        function measureLines(text, widthPx, refCell) {
            var probe = document.createElement('div');
            var refStyle = window.getComputedStyle(refCell);
            probe.style.cssText = [
                'position:absolute','visibility:hidden','pointer-events:none',
                'width:' + widthPx + 'px',
                'font-size:' + refStyle.fontSize,
                'font-family:' + refStyle.fontFamily,
                'font-weight:' + refStyle.fontWeight,
                'line-height:' + refStyle.lineHeight,
                'padding:4px 6px','box-sizing:border-box',
                'white-space:normal','overflow-wrap:anywhere','word-break:break-word'
            ].join(';');
            probe.textContent = text;
            document.body.appendChild(probe);
            var lineHeightVal = parseFloat(refStyle.lineHeight);
            if (isNaN(lineHeightVal)) lineHeightVal = parseFloat(refStyle.fontSize) * 1.4;
            var totalHeight = probe.offsetHeight;
            document.body.removeChild(probe);
            return Math.max(1, Math.round(totalHeight / lineHeightVal));
        }

        function getColWorstCase(colCells, widthPx) {
            var maxLines = 0, worstText = '';
            for (var i = 0; i < colCells.length; i++) {
                var text = colCells[i].textContent.trim();
                if (!text) continue;
                var lines = measureLines(text, widthPx, colCells[i]);
                if (lines > maxLines) { maxLines = lines; worstText = text; }
            }
            return { lines: maxLines, text: worstText };
        }

        function computeColumnWidths($table) {
            var cfg = MOBILE_TABLE_CONFIG;
            var maxColWidthPx = Math.min(cfg.maxColumnWidth, window.innerWidth * 0.5);
            var firstRow = $table.find('tr').first();
            var colCount = firstRow.children('th, td').length;
            if (colCount === 0) return null;
            var colCells = [];
            for (var c = 0; c < colCount; c++) colCells.push([]);
            $table.find('tr').each(function() {
                $(this).children('th, td').each(function(ci) {
                    if (ci < colCount) colCells[ci].push(this);
                });
            });
            var widths = [];
            for (var col = 0; col < colCount; col++) {
                var w = cfg.baseColumnWidth;
                var cells = colCells[col];
                if (!cells.length) { widths.push(w); continue; }
                for (var iter = 0; iter < cfg.maxIterations; iter++) {
                    var result = getColWorstCase(cells, w);
                    if (result.lines <= cfg.targetLines) break;
                    if (w >= maxColWidthPx) break;
                    w = Math.min(w * cfg.expandRatio, maxColWidthPx);
                }
                widths.push(Math.ceil(w));
            }
            return widths;
        }

        function applyColumnWidths($table, widths) {
            $table.find('colgroup.mobile-colgroup').remove();
            var totalWidth = widths.reduce(function(a, b) { return a + b; }, 0);
            var colgroup = $('<colgroup class="mobile-colgroup"></colgroup>');
            for (var i = 0; i < widths.length; i++) colgroup.append('<col style="width:' + widths[i] + 'px">');
            $table.prepend(colgroup);
            $table.css({ 'table-layout': 'fixed', 'width': totalWidth + 'px' });
            $table.find('th, td').css({
                'white-space': 'normal', 'overflow-wrap': 'anywhere', 'word-break': 'break-word',
                'overflow': 'visible', 'display': '', '-webkit-line-clamp': '',
                '-webkit-box-orient': '', 'max-height': '', 'text-overflow': '',
                'padding': '4px 6px', 'font-size': '12px', 'line-height': '1.4', 'vertical-align': 'top'
            });
        }

        function applySmartCellWrapping($table) {
            if (window.innerWidth >= 768) return;
            var $container = $table.parent('.table-scroll-container');
            if (!$container.length) return;
            $container.css({
                'overflow-x': 'auto', 'overflow-y': 'visible', 'max-width': '100%',
                'scrollbar-width': 'thin', 'scrollbar-gutter': 'stable', '-ms-overflow-style': 'scrollbar'
            });
            $table.css({ 'table-layout': 'auto', 'width': 'auto' });
            setTimeout(function() {
                var widths = computeColumnWidths($table);
                if (!widths) return;
                applyColumnWidths($table, widths);
            }, 100);
        }

        function checkScrollbar($table) {
            var $container = $table.parent('.table-scroll-container');
            if (!$container.length) return;
            if (window.innerWidth >= 768) {
                $table.find('colgroup.mobile-colgroup').remove();
                $table.css({ 'table-layout': '', 'width': '', 'min-width': '100%' });
                $table.find('th, td').css({
                    'white-space': '', 'overflow-wrap': '', 'word-break': '', 'overflow': '',
                    'display': '', '-webkit-line-clamp': '', '-webkit-box-orient': '',
                    'max-height': '', 'text-overflow': '', 'padding': '', 'font-size': '',
                    'line-height': '', 'vertical-align': ''
                });
                $container.css('overflow-x', 'hidden');
                return;
            }
            $container.css({
                'overflow-x': 'auto', 'overflow-y': 'visible',
                'scrollbar-width': 'thin', 'scrollbar-gutter': 'stable', '-ms-overflow-style': 'scrollbar'
            });
            forceScrollbarVisibility($table);
        }

        function copyTable($wrapper) {
            var $table = $wrapper.find('table');
            var markdown = [], maxCols = 0;
            $table.find('tr').each(function(rowIndex) {
                var rowCells = [];
                $(this).children('th, td').each(function() {
                    var text = $(this).text().trim().replace(/\s+/g, ' ').replace(/\|/g, '\\|');
                    rowCells.push(text);
                });
                if (rowCells.length > maxCols) maxCols = rowCells.length;
                markdown.push('| ' + rowCells.join(' | ') + ' |');
                if (rowIndex === 0 || $(this).parent().is('thead')) {
                    if (rowIndex === $table.find('tr').length - 1 || !$(this).next().parent().is('thead')) {
                        var sep = [];
                        for (var i = 0; i < rowCells.length; i++) sep.push('---');
                        markdown.push('| ' + sep.join(' | ') + ' |');
                    }
                }
            });
            var textResult = markdown.join('\n');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(textResult).then(showToast);
            } else {
                var $ta = $('<textarea>').val(textResult).appendTo('body').select();
                document.execCommand('copy');
                $ta.remove();
                showToast();
            }
        }

        function showToast() {
            var $toast = $('.copy-toast');
            if (!$toast.length) $toast = $('<div class="copy-toast">Copied as Markdown!</div>').appendTo('body');
            $toast.addClass('show');
            setTimeout(function() { $toast.removeClass('show'); }, 2000);
        }

        function downloadCSV($wrapper) {
            var $table = $wrapper.find('table'), csv = [];
            $table.find('tr').each(function() {
                var row = [];
                $(this).children('th, td').each(function() {
                    row.push('"' + $(this).text().trim().replace(/"/g, '""') + '"');
                });
                csv.push(row.join(','));
            });
            var blob = new Blob(['\uFEFF' + csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
            var link = document.createElement('a');
            var url = URL.createObjectURL(blob);
            link.href = url; link.download = 'table-data.csv';
            document.body.appendChild(link); link.click();
            document.body.removeChild(link); URL.revokeObjectURL(url);
        }

        function toggleFullscreen($wrapper) {
            var fsEl = $wrapper[0];
            if (document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement) {
                (document.exitFullscreen || document.webkitExitFullscreen || document.mozCancelFullScreen || document.msExitFullscreen).call(document);
            } else {
                (fsEl.requestFullscreen || fsEl.webkitRequestFullscreen || fsEl.mozRequestFullScreen || fsEl.msRequestFullscreen).call(fsEl);
            }
        }

        function updateFullscreenBtn() {
            var isFs = !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement);
            var $btn = $('.table-wrapper').find('button[data-action="fullscreen"]');
            $btn.html(isFs ? ICONS.exitFullscreen + ' Exit' : ICONS.fullscreen + ' Fullscreen')
                .attr('title', isFs ? 'Exit fullscreen' : 'Fullscreen');
            $('.table-wrapper table').each(function() { checkScrollbar($(this)); });
        }

        $(document).on('fullscreenchange webkitfullscreenchange mozfullscreenchange MSFullscreenChange', updateFullscreenBtn);

        var _resizeTimer;
        $(window).on('resize orientationchange', function() {
            clearTimeout(_resizeTimer);
            _resizeTimer = setTimeout(function() {
                $('.table-wrapper table').each(function() {
                    var $t = $(this);
                    $t.find('colgroup.mobile-colgroup').remove();
                    $t.css({ 'table-layout': '', 'width': '' });
                    applySmartCellWrapping($t);
                    checkScrollbar($t);
                });
            }, 200);
        });

        $(document).on('click', '.table-toolbar button', function(e) {
            e.preventDefault();
            var $btn = $(this), action = $btn.data('action'), $wrapper = $btn.closest('.table-wrapper');
            if (action === 'copy') copyTable($wrapper);
            else if (action === 'download') downloadCSV($wrapper);
            else if (action === 'fullscreen') toggleFullscreen($wrapper);
        });

        $(function() {
            initEnhancedTables();
            setTimeout(function() {
                initEnhancedTables();
                $('.right_col_scroll .tab_content').addClass('content-ready'); // Fix #1: 淡入
            }, 500);
        });

            $(document).on('click', '.tab_nav li', function() {
                setTimeout(function() {
                    initEnhancedTables();
                    $('.table-wrapper table').each(function() {
                    var $t = $(this);
                    forceScrollbarVisibility($t);
                    applySmartCellWrapping($t);
                    checkScrollbar($t);
                });
                }, 350);
            });

            $(document).on('click', '.right_col_scroll .related_card', function(e) {
                if ($(e.target).closest('a, button, input, textarea, select, iframe').length) return;
                var href = $(this).find('a[href]').first().attr('href');
                if (href) window.location.href = href;
            });

    })(jQuery);

    (function($) {
        $(function() {
            var $formTitle = $('.message_form').find('h2, h3, .wpforms-title, .leave_form_title');
            if ($formTitle.length > 0) {
                $formTitle.addClass('form-title-neon-target');
                var neonSvgHtml =
                    '<svg class="form-neon-box" id="dynamicFormNeonBox">' +
                    '  <rect class="form-neon-rect" id="dynamicFormNeonRect" x="0" y="0" width="100%" height="100%" rx="8" ry="8"/>' +
                    '</svg>';
                $formTitle.prepend(neonSvgHtml);
                function resizeDynamicFormNeon() {
                    var $rect = $('#dynamicFormNeonRect');
                    if (!$rect.length) return;
                    $rect.attr('width', $formTitle.outerWidth());
                    $rect.attr('height', $formTitle.outerHeight());
                }
                $(window).on('resize', resizeDynamicFormNeon);
                resizeDynamicFormNeon();
                setTimeout(resizeDynamicFormNeon, 150);
                setTimeout(resizeDynamicFormNeon, 600);
            }
        });
    })(jQuery);

    /* =============================================
       修复：国旗国家下拉框被 overflow:hidden 裁掉
       原理：将 iti__country-list 移到 body 末尾，
             彻底脱离所有父级 overflow 限制
       版本: 2026-06-10
    ============================================= */
    (function($) {
        $(function() {
            function fixItiDropdown() {
                var $countryList = $('#wpforms-9600 .iti__country-list');
                if (!$countryList.length) return;
                if ($countryList.data('iti-fixed')) return;
                $countryList.data('iti-fixed', true);

                // 物理移到 body 末尾，脱离所有 overflow:hidden 容器
                $countryList.appendTo('body').css({
                    position: 'fixed',
                    'z-index': '999999',
                    display: 'none'
                });

                // 点击国旗按钮时动态定位并显示
                $(document).on('click.itifix', '#wpforms-9600 .iti__selected-country, #wpforms-9600 .iti__flag-container', function(e) {
                    e.stopPropagation();
                    var $iti    = $(this).closest('.iti');
                    var offset  = $iti.offset();
                    var itiH    = $iti.outerHeight();
                    var itiW    = $iti.outerWidth();
                    var scrollY = $(window).scrollTop();
                    var winH    = $(window).height();

                    // 判断下方空间是否充足，不够则向上展开
                    var dropH   = Math.min(180, $countryList.children().length * 36);
                    var topPos  = offset.top + itiH - scrollY;
                    if (topPos + dropH > winH) {
                        topPos = offset.top - dropH - scrollY;
                    }

                    var isVisible = $countryList.is(':visible');
                    $countryList.css({
                        top:   topPos + 'px',
                        left:  offset.left + 'px',
                        width: itiW + 'px',
                        'max-height': '180px',
                        'overflow-y': 'auto'
                    }).toggle(!isVisible);
                });

                // 点击列表项后关闭
                $(document).on('click.itifix', '.iti__country-list li', function() {
                    $countryList.hide();
                });

                // 点击页面其他地方关闭
                $(document).on('click.itifixclose', function(e) {
                    if (!$(e.target).closest('.iti, .iti__country-list').length) {
                        $countryList.hide();
                    }
                });
            }

            // WPForms + iti 初始化需要时间，多次尝试确保生效
            setTimeout(fixItiDropdown, 500);
            setTimeout(fixItiDropdown, 1000);
            setTimeout(fixItiDropdown, 2000);

            // 也监听 WPForms ready 事件
            $(document).on('wpformsReady wpformsBeforeFormSubmit', fixItiDropdown);
        });
    })(jQuery);
