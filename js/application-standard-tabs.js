(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var item = event.target.closest('.application_detail_tabs .tab_nav li, .standards_detail_tabs .tab_nav li');
        if (!item) {
            return;
        }

        var link = item.querySelector(':scope > a[data-tab]');
        var scope = item.closest('.application_detail_tabs, .standards_detail_tabs');
        if (!link || !scope) {
            return;
        }

        var target = link.getAttribute('data-tab');
        var panel = target ? scope.querySelector('#' + target) : null;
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
