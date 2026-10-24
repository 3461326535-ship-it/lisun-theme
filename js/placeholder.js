(function () {
    if (!('placeholder' in document.createElement('input'))) {
        setTimeout(function () {
            var list = document.getElementsByTagName("input");
            for (var i = 0; i < list.length; i++) {
                if (list[i].getAttribute('placeholder')) {
                    list[i].value = list[i].getAttribute('placeholder');
                }
            }
            var list = document.getElementsByTagName("textarea");
            for (var i = 0; i < list.length; i++) {
                if (list[i].getAttribute('placeholder')) {
                    list[i].value = list[i].getAttribute('placeholder');
                }
            }
        }, 0);
        $(document).on("focus", "input,textarea", function () {
            if ($(this)[0].value == $(this)[0].getAttribute('placeholder')) $(this)[0].value = '';
        });
        $(document).on("blur", "input,textarea", function () {
            if (!$(this)[0].value) $(this)[0].value = $(this)[0].getAttribute('placeholder');
        });
    }
})();