(function () {
    'use strict';

    const CONFIG = {
        headerHeight: 130,
        menuGap: 20,
        menuMaxHeight: 640,
        debounceMs: 100
    };

    let state = {
        activeMenu: null,
        hideTimeout: null,
        resizeTimer: null,
        measureFrame: null,
        measureToken: 0,
        productResizeObserver: null
    };

    const els = {};

    function cacheElements() {
        els.nav = document.querySelector('.out_wrap.nav_info');
        els.topBar = document.querySelector('.out_wrap.top_info');
        els.navItems = document.querySelectorAll('.lisun-nav-item[data-menu]');
        els.navAllItems = document.querySelectorAll('.lisun-nav-item');
        els.megaOverlay = document.getElementById('megaOverlay');
        els.megaShell = document.getElementById('megaMenu');
        els.megaContent = document.getElementById('megaMenuContent');
        els.megaMenus = {
            products: document.getElementById('megaProducts'),
            solutions: document.getElementById('megaSolutions'),
            standards: document.getElementById('megaStandards'),
            company: document.getElementById('megaCompany')
        };
        els.accordionTriggers = document.querySelectorAll('.lisun-accordion-trigger');
        els.accordionContents = document.querySelectorAll('.lisun-accordion-content');
        els.categoryLinks = document.querySelectorAll('.lisun-category-link');
        els.productTitle = document.getElementById('currentProductCategory');
        els.viewMoreLink = document.getElementById('viewMoreLink');
        els.productGrid = document.getElementById('productGrid');
        els.standardsOrgItems = document.querySelectorAll('.lisun-standards-org-item');
        els.standardPanels = document.querySelectorAll('.lisun-standards-detail-panel');
        els.standardsPlaceholder = document.getElementById('standardsPlaceholder');
        els.standardsSearchInput = document.querySelector('.lisun-standards-search-input');
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<<>"']/g, function (m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            if (m === '"') return '&quot;';
            if (m === "'") return '&#039;';
            return m;
        });
    }

    function getFocusableElements(container) {
        if (!container) return [];
        return Array.from(container.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )).filter(el => el.offsetParent !== null);
    }

    function measureHeaderHeight() {
        var topBarHeight = els.topBar ? Math.ceil(els.topBar.getBoundingClientRect().height) : 0;
        var navHeight = els.nav ? Math.ceil(els.nav.getBoundingClientRect().height) : 0;
        var headerHeight = topBarHeight + navHeight;
        if (headerHeight > 0) {
            CONFIG.headerHeight = headerHeight;
            CONFIG.menuMaxHeight = Math.min(640, Math.max(0, window.innerHeight - headerHeight - CONFIG.menuGap));
            document.documentElement.style.setProperty('--lisun-header-height', headerHeight + 'px');
            document.documentElement.style.setProperty('--lisun-mega-max-height', CONFIG.menuMaxHeight + 'px');
            var navBottom = document.querySelector('.out_wrap.nav_bottom');
            if (navBottom) {
                navBottom.style.paddingTop = headerHeight + 'px';
            }
        }
    }

    function handleResize() {
        if (state.resizeTimer) clearTimeout(state.resizeTimer);
        state.resizeTimer = setTimeout(function () {
            measureHeaderHeight();
            positionCompanyMenu();
        }, CONFIG.debounceMs);
    }

    function positionCompanyMenu() {
        if (!els.nav || !els.megaShell || !els.megaContent) return;
        var companyNavItem = document.querySelector('.lisun-nav-item[data-menu="company"]');
        if (!companyNavItem) return;
        var navRect = els.nav.getBoundingClientRect();
        var itemRect = companyNavItem.getBoundingClientRect();
        var shellPadding = 16;
        var menuWidth = Math.min(180, window.innerWidth - 32);
        var centeredLeft = itemRect.left - navRect.left + (itemRect.width / 2) - (menuWidth / 2);
        var maxLeft = Math.max(shellPadding, els.nav.offsetWidth - menuWidth - shellPadding);
        var clampedLeft = Math.min(Math.max(centeredLeft, shellPadding), maxLeft);
        els.megaShell.style.setProperty('--mega-company-left', (clampedLeft - shellPadding) + 'px');
    }

    // Product content can change after the menu is opened (font readiness,
    // category switching, or a late stylesheet). Measure only after two paint
    // frames, and invalidate stale measurements when the menu closes/reopens.
    function scheduleProductMenuMeasure() {
        if (!els.megaContent || state.activeMenu !== 'products') return;

        var token = ++state.measureToken;
        if (state.measureFrame) cancelAnimationFrame(state.measureFrame);

        var measure = function () {
            if (token !== state.measureToken) return;

            // The shared mega-menu animates its width when switching panels.
            // Measuring during that transition can capture a temporarily narrow
            // product layout and leave that larger height on the content shell.
            var widthTransitions = els.megaContent.getAnimations
                ? els.megaContent.getAnimations().filter(function (animation) {
                    return animation.playState === 'running' &&
                        (animation.transitionProperty === 'width' || animation.transitionProperty === 'max-width');
                })
                : [];
            if (widthTransitions.length) {
                Promise.all(widthTransitions.map(function (animation) {
                    return animation.finished.catch(function () {});
                })).then(measure);
                return;
            }

            state.measureFrame = requestAnimationFrame(function () {
                state.measureFrame = requestAnimationFrame(function () {
                    state.measureFrame = null;
                    if (token !== state.measureToken || !els.megaContent || state.activeMenu !== 'products') return;

                    var h = els.megaContent.offsetHeight;
                    var currentMinHeight = parseInt(els.megaContent.style.minHeight, 10) || 0;
                    if (h > 0 && h > currentMinHeight) {
                        els.megaContent.style.minHeight = h + 'px';
                    }
                });
            });
        };

        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(measure, measure);
        } else {
            measure();
        }
    }

    function initProductMenuObserver() {
        if (!els.productGrid || typeof ResizeObserver === 'undefined') return;
        state.productResizeObserver = new ResizeObserver(function () {
            scheduleProductMenuMeasure();
        });
        state.productResizeObserver.observe(els.productGrid);
    }

    function showMenu(menuId) {
        if (state.hideTimeout) {
            clearTimeout(state.hideTimeout);
            state.hideTimeout = null;
        }
        els.navItems.forEach(function (item) {
            var link = item.querySelector('.lisun-nav-link');
            if (item.dataset.menu === menuId) {
                item.classList.add('active');
                if (link) link.setAttribute('aria-expanded', 'true');
            } else {
                item.classList.remove('active');
                if (link) link.setAttribute('aria-expanded', 'false');
            }
        });
        var prevMenuId = state.activeMenu;
        var nextMenu = els.megaMenus[menuId];
        if (els.megaOverlay) els.megaOverlay.classList.add('active');
        if (els.megaShell) {
            if (menuId === 'company') {
                positionCompanyMenu();
            } else {
                els.megaShell.style.setProperty('--mega-company-left', '0px');
            }
            els.megaShell.dataset.activeMenu = menuId;
            els.megaShell.classList.add('active');
        }
        Object.values(els.megaMenus).forEach(function (menu) {
            if (!menu || menu === nextMenu) return;
            if (menu.classList.contains('active')) {
                menu.classList.remove('active', 'is-entering');
                menu.classList.add('is-leaving');
                setTimeout(function () { menu.classList.remove('is-leaving'); }, 150);
            } else {
                menu.classList.remove('active', 'is-entering', 'is-leaving');
            }
        });
        if (nextMenu && prevMenuId !== menuId) {
            nextMenu.classList.remove('is-leaving');
            nextMenu.classList.add('is-entering');
            requestAnimationFrame(function () {
                nextMenu.classList.add('active');
                nextMenu.classList.remove('is-entering');
            });
        } else if (nextMenu) {
            nextMenu.classList.add('active');
        }
        state.activeMenu = menuId;
        if (els.megaContent) {
            if (menuId === 'products') {
                scheduleProductMenuMeasure();
            } else {
                state.measureToken++;
                if (state.measureFrame) cancelAnimationFrame(state.measureFrame);
                state.measureFrame = null;
                els.megaContent.style.minHeight = '';
            }
        }
    }

    function hideMenu() {
        if (state.hideTimeout) clearTimeout(state.hideTimeout);
        state.hideTimeout = setTimeout(function () {
            els.navItems.forEach(function (item) {
                var link = item.querySelector('.lisun-nav-link');
                item.classList.remove('active');
                if (link) link.setAttribute('aria-expanded', 'false');
            });
            Object.values(els.megaMenus).forEach(function (menu) {
                if (menu) menu.classList.remove('active', 'is-entering', 'is-leaving');
            });
            if (els.megaShell) {
                els.megaShell.classList.remove('active');
                els.megaShell.dataset.activeMenu = '';
                els.megaShell.style.setProperty('--mega-company-left', '0px');
            }
            if (els.megaOverlay) els.megaOverlay.classList.remove('active');
            state.measureToken++;
            if (state.measureFrame) cancelAnimationFrame(state.measureFrame);
            state.measureFrame = null;
            if (els.megaContent) els.megaContent.style.minHeight = '';
            state.activeMenu = null;
        }, 150);
    }

    function keepMenuVisible(menuId) {
        if (state.hideTimeout) {
            clearTimeout(state.hideTimeout);
            state.hideTimeout = null;
        }
        if (state.activeMenu !== menuId) showMenu(menuId);
    }

    function updateProductGrid(child) {
        if (!child) return;
        if (els.productTitle) els.productTitle.textContent = child.name || '';
        if (els.viewMoreLink) els.viewMoreLink.href = child.link || '#';
        var html = '';
        var products = child.products || [];
        products.forEach(function (product) {
            var link = product.link || '#';
            var info = window.LISUN_DATA && window.LISUN_DATA.productInfoMap ? window.LISUN_DATA.productInfoMap[link] : {};
            var model = (info && info.model) || product.model || 'Product';
            var desc = (info && info.desc) || product.desc || '';
            var image = (info && info.image) || product.image || '';
            html += '<a href="' + escapeHtml(link) + '" class="lisun-product-card">' +
                '<div class="lisun-product-img">' +
                (image ? '<img src="' + escapeHtml(image) + '" alt="' + escapeHtml(model) + '" style="width:100%; height:100%; object-fit:cover;">' :
                '<span class="placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="#ccc" stroke-width="1.5" width="24" height="24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg></span>') +
                '</div>' +
                '<div class="lisun-product-info">' +
                '<p class="lisun-product-name">' + escapeHtml(desc) + '</p>' +
                '<p class="lisun-product-model">' + escapeHtml(model) + '</p>' +
                '</div>' +
                '</a>';
        });
        if (els.productGrid) els.productGrid.innerHTML = html;
        scheduleProductMenuMeasure();
    }

    function showStandardPanel(orgId) {
        if (!els.standardPanels) return;
        els.standardPanels.forEach(function (panel) { panel.style.display = 'none'; });
        if (els.standardsPlaceholder) els.standardsPlaceholder.style.display = 'none';
        var targetPanel = document.querySelector('.lisun-standards-detail-panel[data-panel="' + orgId + '"]');
        if (targetPanel) {
            targetPanel.style.display = 'flex';
        } else if (els.standardsPlaceholder) {
            els.standardsPlaceholder.style.display = 'flex';
        }
        if (els.standardsOrgItems) {
            els.standardsOrgItems.forEach(function (item) {
                item.classList.toggle('active', item.dataset.org === orgId);
            });
        }
    }

    function initStandardsSearch() {
        if (!els.standardsSearchInput) return;
        var standardsOrgsEl = document.getElementById('standardsOrgs');
        var searchResultsEl = document.getElementById('standardsSearchResults');
        var resultListEl = document.getElementById('standardsResultList');
        var noResultsEl = document.getElementById('standardsNoResults');
        var allStandards = [];
        if (els.standardPanels) {
            els.standardPanels.forEach(function (panel) {
                panel.querySelectorAll('.lisun-standards-detail-item').forEach(function (item) {
                    allStandards.push({
                        text: item.textContent.trim(),
                        standard: item.dataset.standard || item.textContent.toLowerCase(),
                        href: item.getAttribute('href')
                    });
                });
            });
        }
        function showDefaultState() {
            if (searchResultsEl) searchResultsEl.classList.remove('active');
            if (standardsOrgsEl) standardsOrgsEl.style.display = '';
            if (els.standardsPlaceholder) els.standardsPlaceholder.style.display = 'none';
            if (els.standardsOrgItems && els.standardsOrgItems.length) {
                var firstOrgId = els.standardsOrgItems[0].dataset.org;
                if (firstOrgId) {
                    els.standardsOrgItems.forEach(function (item) { item.classList.remove('active'); });
                    els.standardsOrgItems[0].classList.add('active');
                    showStandardPanel(firstOrgId);
                }
            }
        }
        function showSearchState(query) {
            if (standardsOrgsEl) standardsOrgsEl.style.display = 'none';
            if (els.standardPanels) els.standardPanels.forEach(function (panel) { panel.style.display = 'none'; });
            if (els.standardsPlaceholder) els.standardsPlaceholder.style.display = 'none';
            if (searchResultsEl) searchResultsEl.classList.add('active');
            var matches = allStandards.filter(function (s) { return s.standard.indexOf(query) !== -1; });
            if (resultListEl) {
                if (matches.length === 0) {
                    resultListEl.innerHTML = '';
                    if (noResultsEl) noResultsEl.style.display = 'block';
                } else {
                    if (noResultsEl) noResultsEl.style.display = 'none';
                    var html = '';
                    matches.forEach(function (match) {
                        html += '<li><a href="' + escapeHtml(match.href) + '" class="lisun-standards-result-item">' + escapeHtml(match.text) + '</a></li>';
                    });
                    resultListEl.innerHTML = html;
                }
            }
        }
        els.standardsSearchInput.addEventListener('input', function () {
            var query = this.value.trim().toLowerCase();
            if (!query) showDefaultState(); else showSearchState(query);
        });
    }

    function initKeyboardNavigation() {
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && state.activeMenu) {
                hideMenu();
                var activeItem = document.querySelector('.lisun-nav-item[data-menu="' + state.activeMenu + '"] a');
                if (activeItem) activeItem.focus();
            }
        });
        els.navItems.forEach(function (item, index) {
            var link = item.querySelector('.lisun-nav-link');
            if (!link) return;
            link.setAttribute('aria-expanded', 'false');
            if (item.dataset.menu) link.setAttribute('aria-haspopup', 'true');
            link.addEventListener('keydown', function (e) {
                var menuId = item.dataset.menu;
                switch (e.key) {
                    case 'Enter':
                    case ' ':
                        // 键盘Enter/Space正常跳转（不阻止）
                        break;
                    case 'ArrowRight':
                        e.preventDefault();
                        var nextItem = els.navItems[index + 1];
                        if (nextItem) {
                            var nextLink = nextItem.querySelector('.lisun-nav-link');
                            if (nextLink) nextLink.focus();
                        }
                        break;
                    case 'ArrowLeft':
                        e.preventDefault();
                        var prevItem = els.navItems[index - 1];
                        if (prevItem) {
                            var prevLink = prevItem.querySelector('.lisun-nav-link');
                            if (prevLink) prevLink.focus();
                        }
                        break;
                    case 'ArrowDown':
                        if (menuId && state.activeMenu !== menuId) {
                            e.preventDefault();
                            showMenu(menuId);
                            link.setAttribute('aria-expanded', 'true');
                            setTimeout(function () {
                                var menu = els.megaMenus[menuId];
                                if (menu) {
                                    var focusable = getFocusableElements(menu);
                                    if (focusable.length) focusable[0].focus();
                                }
                            }, 50);
                        }
                        break;
                }
            });
        });
        Object.values(els.megaMenus).forEach(function (menu) {
            if (!menu) return;
            menu.addEventListener('keydown', function (e) {
                var focusable = getFocusableElements(menu);
                var currentIndex = focusable.indexOf(document.activeElement);
                switch (e.key) {
                    case 'Tab':
                        if (e.shiftKey) {
                            if (currentIndex === 0) {
                                e.preventDefault();
                                hideMenu();
                                var activeNav = document.querySelector('.lisun-nav-item.active a');
                                if (activeNav) activeNav.focus();
                            }
                        } else {
                            if (currentIndex === focusable.length - 1) hideMenu();
                        }
                        break;
                    case 'Escape':
                        e.preventDefault();
                        hideMenu();
                        var activeNav = document.querySelector('.lisun-nav-item.active a, .lisun-nav-item[data-menu] a');
                        if (activeNav) activeNav.focus();
                        break;
                }
            });
        });
        els.accordionTriggers.forEach(function (trigger, index) {
            trigger.addEventListener('keydown', function (e) {
                switch (e.key) {
                    case 'ArrowDown':
                        e.preventDefault();
                        var nextTrigger = els.accordionTriggers[index + 1];
                        if (nextTrigger) nextTrigger.focus();
                        break;
                    case 'ArrowUp':
                        e.preventDefault();
                        var prevTrigger = els.accordionTriggers[index - 1];
                        if (prevTrigger) prevTrigger.focus();
                        break;
                    case 'Home':
                        e.preventDefault();
                        if (els.accordionTriggers[0]) els.accordionTriggers[0].focus();
                        break;
                    case 'End':
                        e.preventDefault();
                        var lastTrigger = els.accordionTriggers[els.accordionTriggers.length - 1];
                        if (lastTrigger) lastTrigger.focus();
                        break;
                }
            });
            trigger.addEventListener('click', function () {
                var parent = this.closest('.lisun-accordion-item');
                var content = parent ? parent.querySelector('.lisun-accordion-content') : null;
                var catIdx = parent ? parent.dataset.category : null;
                var isAlreadyActive = this.classList.contains('active');
                els.accordionTriggers.forEach(function (t) { t.classList.remove('active'); });
                els.accordionContents.forEach(function (c) { c.classList.remove('active'); });
                if (!isAlreadyActive) {
                    this.classList.add('active');
                    if (content) content.classList.add('active');
                    if (catIdx !== null && window.LISUN_DATA && window.LISUN_DATA.productCategories) {
                        var category = window.LISUN_DATA.productCategories[catIdx];
                        if (category && category.children && category.children.length) {
                            updateProductGrid(category.children[0]);
                        }
                    }
                }
                this.setAttribute('aria-expanded', !isAlreadyActive ? 'true' : 'false');
                scheduleProductMenuMeasure();
            });
        });
        if (els.categoryLinks) {
            els.categoryLinks.forEach(function (link) {
                // PC: hover 展开子分类产品列表
                link.addEventListener('mouseenter', function () {
                    var parentCatIdx = this.dataset.parent;
                    var childName = this.dataset.child;
                    els.categoryLinks.forEach(function (l) { l.classList.remove('active'); });
                    this.classList.add('active');
                    if (window.LISUN_DATA && window.LISUN_DATA.productCategories) {
                        var category = window.LISUN_DATA.productCategories[parentCatIdx];
                        if (category && category.children) {
                            var child = category.children.find(function (c) { return c.name === childName; });
                            if (child) updateProductGrid(child);
                        }
                    }
                });
                // PAD/Touch: 第一次点击展开右侧产品列表，第二次才跳转
                link.addEventListener('click', function (e) {
                    if (!isTouchDevice()) return;
                    var parentCatIdx = this.dataset.parent;
                    var childName = this.dataset.child;
                    var isAlreadyActive = this.classList.contains('active');
                    if (!isAlreadyActive) {
                        e.preventDefault();
                        e.stopPropagation();
                        els.categoryLinks.forEach(function (l) { l.classList.remove('active'); });
                        this.classList.add('active');
                        if (window.LISUN_DATA && window.LISUN_DATA.productCategories) {
                            var category = window.LISUN_DATA.productCategories[parentCatIdx];
                            if (category && category.children) {
                                var child = category.children.find(function (c) { return c.name === childName; });
                                if (child) updateProductGrid(child);
                            }
                        }
                    }
                    // 已高亮时：放行默认跳转
                });
            });
        }
        if (els.standardsOrgItems) {
            els.standardsOrgItems.forEach(function (item) {
                // PC: hover 切换标准面板
                item.addEventListener('mouseenter', function () {
                    var orgId = this.dataset.org;
                    if (orgId) showStandardPanel(orgId);
                });
                // PAD/Touch: 点击切换标准面板（标准组织项是纯按钮无跳转，直接切换即可）
                item.addEventListener('click', function (e) {
                    if (!isTouchDevice()) return;
                    var orgId = this.dataset.org;
                    if (orgId) {
                        e.preventDefault();
                        showStandardPanel(orgId);
                    }
                });
                item.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        var orgId = this.dataset.org;
                        if (orgId) showStandardPanel(orgId);
                    }
                });
                item.setAttribute('tabindex', '0');
                item.setAttribute('role', 'button');
            });
        }
    }

    // Mobile menu: split link + button logic
    function initMobileMenu() {
        var mobileBtn = document.querySelector('.lisun-mobile-menu-btn');
        var mobilePanel = document.getElementById('mobilePanel');
        var mobileOverlay = document.getElementById('mobileOverlay');
        var megaOverlay = document.getElementById('megaOverlay');

        function openMobilePanel() {
            if (mobilePanel) {
                mobilePanel.classList.add('active');
                mobilePanel.setAttribute('aria-hidden', 'false');
                if (mobileBtn) mobileBtn.setAttribute('aria-expanded', 'true');
                if (megaOverlay) megaOverlay.classList.remove('active');
                els.navItems.forEach(function (item) { item.classList.remove('active'); });
                if (els.megaShell) {
                    els.megaShell.classList.remove('active');
                    els.megaShell.dataset.activeMenu = '';
                }
                Object.values(els.megaMenus).forEach(function (menu) {
                    if (menu) menu.classList.remove('active', 'is-entering', 'is-leaving');
                });
            }
        }
        function closeMobilePanel() {
            if (mobilePanel) {
                mobilePanel.classList.remove('active');
                mobilePanel.setAttribute('aria-hidden', 'true');
                if (mobileBtn) mobileBtn.setAttribute('aria-expanded', 'false');
            }
        }
        if (mobileBtn && mobilePanel) {
            mobileBtn.addEventListener('click', function () {
                mobilePanel.classList.contains('active') ? closeMobilePanel() : openMobilePanel();
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && mobilePanel && mobilePanel.classList.contains('active')) {
                closeMobilePanel();
            }
        });
        var sectionBtns = document.querySelectorAll('.lisun-mobile-section-btn');
        sectionBtns.forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                var contentId = this.getAttribute('aria-controls');
                var content = contentId ? document.getElementById(contentId) : null;
                var isExpanded = this.getAttribute('aria-expanded') === 'true';
                this.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
                if (content) content.classList.toggle('active');
            });
        });
        var subsectionTriggers = document.querySelectorAll('.lisun-mobile-subsection-trigger');
        subsectionTriggers.forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                var content = this.nextElementSibling;
                var isExpanded = this.getAttribute('aria-expanded') === 'true';
                var parent = this.closest('.lisun-mobile-section-content');
                if (parent) {
                    parent.querySelectorAll(':scope > .lisun-mobile-subsection > .lisun-mobile-subsection-trigger').forEach(function (sib) {
                        if (sib !== trigger) {
                            sib.setAttribute('aria-expanded', 'false');
                            var sibContent = sib.nextElementSibling;
                            if (sibContent) sibContent.classList.remove('active');
                        }
                    });
                }
                this.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
                if (content) content.classList.toggle('active');
            });
        });
    }

    function initAria() {
        els.accordionTriggers.forEach(function (trigger, index) {
            var parent = trigger.closest('.lisun-accordion-item');
            var content = parent ? parent.querySelector('.lisun-accordion-content') : null;
            var triggerId = 'accordion-trigger-' + index;
            var contentId = 'accordion-content-' + index;
            trigger.id = triggerId;
            trigger.setAttribute('aria-expanded', trigger.classList.contains('active') ? 'true' : 'false');
            if (content) {
                content.id = contentId;
                trigger.setAttribute('aria-controls', contentId);
                content.setAttribute('aria-labelledby', triggerId);
            }
        });
        els.navItems.forEach(function (item) {
            var menuId = item.dataset.menu;
            if (!menuId) return;
            var link = item.querySelector('.lisun-nav-link');
            var menu = els.megaMenus[menuId];
            if (link && menu) {
                link.setAttribute('aria-controls', menu.id);
                link.setAttribute('aria-haspopup', 'true');
                link.setAttribute('aria-expanded', 'false');
            }
        });
    }

    function isTouchDevice() {
        return (('ontouchstart' in window) || (navigator.maxTouchPoints > 0));
    }

    function initDesktopInteractions() {
        var isMobileLayout = window.matchMedia('(max-width: 965px)').matches;
        var isTouch = isTouchDevice();

        if (!isMobileLayout && isTouch) {
            // 混合设备（平板/触屏笔记本）：无hover，tap展开菜单，不跳转
            document.querySelectorAll('.lisun-nav-item[data-menu] .lisun-nav-link').forEach(function(link) {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var item = this.closest('.lisun-nav-item');
                    if (!item) return;
                    var menuId = item.dataset.menu;
                    if (menuId) {
                        if (state.activeMenu === menuId) {
                            hideMenu();
                        } else {
                            showMenu(menuId);
                        }
                    }
                });
            });
            // 触屏：点击遮罩区域关闭菜单（与PC端鼠标hover进入遮罩触发hideMenu效果等价）
            if (els.megaOverlay) {
                els.megaOverlay.addEventListener('click', hideMenu);
            }
        } else if (!isMobileLayout && !isTouch) {
            // 纯鼠标/键盘设备：hover展开，click正常跳转
            els.navAllItems.forEach(function (item) {
                item.addEventListener('mouseenter', function () {
                    if (item.dataset.menu) {
                        showMenu(item.dataset.menu);
                    } else {
                        hideMenu();
                    }
                });
            });
            var navMenuEl = document.querySelector('.lisun-nav-menu.navigation.dropdown');
            if (navMenuEl) {
                navMenuEl.addEventListener('mouseleave', hideMenu);
            }
            Object.entries(els.megaMenus).forEach(function (_ref) {
                var id = _ref[0];
                var menu = _ref[1];
                if (menu) {
                    menu.addEventListener('mouseenter', function () { keepMenuVisible(id); });
                }
            });
            if (els.megaShell) {
                els.megaShell.addEventListener('mouseenter', function () {
                    if (state.hideTimeout) { clearTimeout(state.hideTimeout); state.hideTimeout = null; }
                });
                els.megaShell.addEventListener('mouseleave', hideMenu);
            }
            if (els.megaOverlay) {
                els.megaOverlay.addEventListener('click', hideMenu);
                els.megaOverlay.addEventListener('mouseenter', hideMenu);
            }
        }
        // 手机（isMobileLayout）不处理桌面交互，由移动面板负责
    }

    function init() {
        cacheElements();
        if (!els.nav) return;
        measureHeaderHeight();
        initProductMenuObserver();

        initStandardsSearch();
        initKeyboardNavigation();
        initMobileMenu();
        initAria();
        initDesktopInteractions();

        if (els.accordionTriggers.length) {
            var firstTrigger = els.accordionTriggers[0];
            var firstContent = firstTrigger.closest('.lisun-accordion-item');
            if (firstContent) {
                var firstContentPanel = firstContent.querySelector('.lisun-accordion-content');
                firstTrigger.classList.add('active');
                if (firstContentPanel) firstContentPanel.classList.add('active');
            }
        }
        if (els.standardsOrgItems.length) {
            var firstOrgId = els.standardsOrgItems[0].dataset.org;
            if (firstOrgId) showStandardPanel(firstOrgId);
        }

        var searchBtn = document.querySelector('.lisun-search-btn');
        var searchExpand = document.getElementById('mobileSearchExpand');

        function toggleMobileSearch() {
            if (!searchExpand) return;
            var mobilePanel = document.getElementById('mobilePanel');
            var mobileOverlay = document.getElementById('mobileOverlay');
            if (mobilePanel && mobilePanel.classList.contains('active')) {
                mobilePanel.classList.remove('active');
                mobilePanel.setAttribute('aria-hidden', 'true');
                if (mobileOverlay) mobileOverlay.classList.remove('active');
                var mobileBtn = document.querySelector('.lisun-mobile-menu-btn');
                if (mobileBtn) mobileBtn.setAttribute('aria-expanded', 'false');
            }
            searchExpand.classList.toggle('active');
            if (searchExpand.classList.contains('active')) {
                var input = searchExpand.querySelector('input');
                if (input) setTimeout(function () { input.focus(); }, 50);
            }
        }

        if (searchBtn && searchExpand) {
            searchBtn.addEventListener('click', function (e) {
                e.preventDefault();
                toggleMobileSearch();
            });
        }
        document.addEventListener('click', function (e) {
            if (searchExpand && searchExpand.classList.contains('active')) {
                if (!searchExpand.contains(e.target) && !(searchBtn && searchBtn.contains(e.target))) {
                    var mSearch = document.querySelector('.nav_info .m_search');
                    if (!mSearch || !mSearch.contains(e.target)) {
                        searchExpand.classList.remove('active');
                    }
                }
            }
        });

        var legacyMNav = document.querySelector('.nav_info .m_nav');
        var legacyMSearch = document.querySelector('.nav_info .m_search');
        var mobileMenuBtn = document.querySelector('.lisun-mobile-menu-btn');
        if (legacyMNav && mobileMenuBtn) {
            legacyMNav.addEventListener('click', function (e) {
                e.preventDefault();
                mobileMenuBtn.click();
            });
        }
        if (legacyMSearch && searchExpand) {
            legacyMSearch.addEventListener('click', function (e) {
                e.preventDefault();
                toggleMobileSearch();
            });
        }

        window.addEventListener('resize', handleResize, { passive: true });
        window.LisunNavUpdateProductGrid = updateProductGrid;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
