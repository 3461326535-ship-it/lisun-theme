/* 2026-11-16 17:49 CST: Restored from the surviving Chinese server asset; Chinese news detail only. */
(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var item = event.target.closest('.news_detail_tabs .tab_nav li');
        if (!item) {
            return;
        }

        var link = item.querySelector(':scope > a[data-tab]');
        var scope = item.closest('.news_detail_tabs');
        var target = link && link.getAttribute('data-tab');
        var panel = target && scope ? scope.querySelector('#' + target) : null;
        if (!panel) {
            return;
        }

        event.preventDefault();
        scope.querySelectorAll('.tab_nav li').forEach(function (tab) {
            tab.classList.toggle('active', tab === item);
        });
        scope.querySelectorAll('.tab_panel').forEach(function (tabPanel) {
            tabPanel.classList.toggle('active', tabPanel === panel);
        });
    });
}());
