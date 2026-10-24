    /* TODO: Move to /wp-content/themes/lisun/js/case.js and enqueue via wp_enqueue_script() */
    (function() {
        // ── Timeline dots: dynamic based on grid columns ───────────────────────
        var timelineTrack = document.getElementById('timelineTrack');
        var timelineDivider = document.getElementById('timelineDivider');

        function updateTimelineDots() {
            if (!timelineTrack || !timelineDivider || !container) return;
            // List view: hide divider
            if (container.classList.contains('list-view')) {
                timelineDivider.classList.add('hidden');
                return;
            }
            timelineDivider.classList.remove('hidden');
            // Read column count from the cases container computed grid style
            var gridStyle = window.getComputedStyle(container);
            var gridTemplate = gridStyle.gridTemplateColumns;
            // gridTemplateColumns returns something like "1fr 1fr 1fr 1fr" or "repeat(4, 1fr)" resolved to values
            var colCount = gridTemplate.split(' ').length;
            if (!colCount || colCount === 0) colCount = 1;
            // Match timeline track columns to cases container columns
            timelineTrack.style.gridTemplateColumns = gridTemplate;
            // Build dots matching column count
            timelineTrack.innerHTML = '';
            for (var i = 0; i < colCount; i++) {
                var dot = document.createElement('span');
                dot.className = 'timeline-dot';
                timelineTrack.appendChild(dot);
            }
        }

        // Re-calculate dots on window resize (responsive breakpoints change columns)
        var resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(updateTimelineDots, 150);
        });

        // ── View toggle (grid / list) — pure CSS, no reload ─────────────────
        var container = document.getElementById('casesContainer');
        var buttons   = document.querySelectorAll('.view-btn');

        // Storage may be disabled by browser privacy settings. Keep the rest of
        // the archive functional by falling back to URL state and the grid view.
        function getSavedView() {
            try { return window.localStorage.getItem('lisun_case_view'); }
            catch (e) { return null; }
        }
        function saveView(view) {
            try { window.localStorage.setItem('lisun_case_view', view); }
            catch (e) {}
        }

        // Apply saved view on load: localStorage > URL param > default grid
        var savedView = getSavedView()
            || new URLSearchParams(location.search).get('view')
            || 'grid';
        if (savedView === 'list' && container) {
            container.classList.add('list-view');
        }
        // Sync button active state
        buttons.forEach(function(b) {
            b.classList.toggle('active', b.getAttribute('data-view') === savedView);
        });

        buttons.forEach(function(btn) {
            btn.addEventListener('click', function() {
                var view = this.getAttribute('data-view');
                // Update button active state
                buttons.forEach(function(b) { b.classList.remove('active'); });
                this.classList.add('active');
                // Toggle CSS class
                if (container) {
                    container.classList.toggle('list-view', view === 'list');
                }
                // Persist preference (survives page reloads)
                saveView(view);
                // Update timeline dots
                updateTimelineDots();
                // No page reload — view toggle is pure CSS
            });
        });

        // ── Tag / Product filter ───────────────────────────────────────────────
        var tagSelect = document.getElementById('filterTag');
        if (tagSelect) {
            tagSelect.addEventListener('change', function() {
                applyFilters({ tag: this.value, result_page: '' });
            });
        }

        // ── Country filter ─────────────────────────────────────────────────────
        var countrySelect = document.getElementById('filterCountry');
        if (countrySelect) {
            countrySelect.addEventListener('change', function() {
                applyFilters({ country: this.value, result_page: '' });
            });
        }

        // ── Keyword search (debounced, triggers on Enter or after 600ms pause) ─
        var searchInput = document.getElementById('caseSearch');
        var searchTimer = null;
        if (searchInput) {
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    clearTimeout(searchTimer);
                    applyFilters({ search: this.value.trim(), result_page: '' });
                }
            });
            searchInput.addEventListener('input', function() {
                var val = this.value.trim();
                clearTimeout(searchTimer);
                // Auto-submit only when cleared (user deleted all text)
                if (val === '') {
                    searchTimer = setTimeout(function() {
                        applyFilters({ search: '', result_page: '' });
                    }, 400);
                } else {
                    searchTimer = setTimeout(function() {
                        applyFilters({ search: val, result_page: '' });
                    }, 600);
                }
            });
        }

        // ── Core: update URL params & reload ──────────────────────────────────
        function applyFilters(changes) {
            var params = new URLSearchParams(location.search);
            Object.keys(changes).forEach(function(k) {
                var v = changes[k];
                if (v === '' || v === null || v === undefined) {
                    params.delete(k);
                } else {
                    params.set(k, v);
                }
            });
            // Always reset to first page when a filter changes (except when view toggles)
            if (!('result_page' in changes) || changes.result_page === '') {
                params.delete('result_page');
            }
            var qs = params.toString();
            location.href = location.pathname + (qs ? '?' + qs : '');
        }

        // ── Lazy-load images ──────────────────────────────────────────────────
        var lazyImgs = document.querySelectorAll('img[data-src]');
        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function(entries) {
                entries.forEach(function(e) {
                    if (e.isIntersecting) {
                        e.target.src = e.target.getAttribute('data-src');
                        io.unobserve(e.target);
                    }
                });
            }, { rootMargin: '200px' });
            lazyImgs.forEach(function(img) { io.observe(img); });
        } else {
            lazyImgs.forEach(function(img) { img.src = img.getAttribute('data-src'); });
        }

        // ── Init timeline dots on load ────────────────────────────────────────
        updateTimelineDots();
    })();

    <!-- 流光动画：在表单标题上注入 SVG 环绕光效 — 复用 single-products -->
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

    <!-- captcha + submit 同行修复：把 submit 移入 captcha flex 容器 -->
    (function($) {
        function fixCaptchaSubmit() {
            var $captcha = $('.case-sticky-sidebar .wpforms-container .wpforms-field-captcha');
            var $submit  = $('.case-sticky-sidebar .wpforms-container .wpforms-submit-container');
            if (!$captcha.length || !$submit.length) return;
            if ($submit.data('cs-fixed')) return;
            $submit.data('cs-fixed', true);
            $submit.appendTo($captcha);
        }
        // MutationObserver: detect WPForms render instead of blind setTimeout
        var csObserver = new MutationObserver(function(mutations, obs) {
            if (document.querySelector('.case-sticky-sidebar .wpforms-container .wpforms-field-captcha')) {
                fixCaptchaSubmit();
                obs.disconnect();
            }
        });
        csObserver.observe(document.body, { childList: true, subtree: true });
        $(document).on('wpformsReady wpformsBeforeFormSubmit', fixCaptchaSubmit);
    })(jQuery);

    <!-- 电话国旗下拉框溢出修复：移到 body 末端脱离 overflow 限制 — 复用 single-products -->
    (function($) {
        $(function() {
            function fixItiDropdown() {
                var $countryList = $('.case-sticky-sidebar .wpforms-container .iti__country-list');
                if (!$countryList.length) return;
                if ($countryList.data('iti-fixed')) return;
                $countryList.data('iti-fixed', true);

                $countryList.appendTo('body').css({
                    position: 'fixed',
                    'z-index': '999999',
                    display: 'none'
                });

                $(document).on('click.itifix', '.case-sticky-sidebar .wpforms-container .iti__selected-country, .case-sticky-sidebar .wpforms-container .iti__flag-container', function(e) {
                    e.stopPropagation();
                    var $iti    = $(this).closest('.iti');
                    var offset  = $iti.offset();
                    var itiH    = $iti.outerHeight();
                    var itiW    = $iti.outerWidth();
                    var scrollY = $(window).scrollTop();
                    var winH    = $(window).height();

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

                $(document).on('click.itifix', '.iti__country-list li', function() {
                    $countryList.hide();
                });

                $(document).on('click.itifixclose', function(e) {
                    if (!$(e.target).closest('.iti, .iti__country-list').length) {
                        $countryList.hide();
                    }
                });
            }

            // MutationObserver: detect WPForms phone field render instead of blind setTimeout
            var itiObserver = new MutationObserver(function(mutations, obs) {
                if (document.querySelector('.case-sticky-sidebar .wpforms-container .iti__country-list')) {
                    fixItiDropdown();
                    obs.disconnect();
                }
            });
            itiObserver.observe(document.body, { childList: true, subtree: true });

            $(document).on('wpformsReady wpformsBeforeFormSubmit', fixItiDropdown);
        });
    })(jQuery);
