/* e-catalog only: put the math captcha and the Submit button on one row on
   phones, matching the captcha row used by the product detail pages.
   The button is moved into the captcha field only below 768px and moved back
   on wider screens, so the desktop layout is untouched. */
(function () {
  var form = document.querySelector('#wpforms-9600 form');
  if (!form) return;
  var cap = form.querySelector('.wpforms-field-captcha');
  var sub = form.querySelector('.wpforms-submit-container');
  if (!cap || !sub) return;

  var home = sub.parentNode;
  var anchor = sub.nextSibling;
  var mq = window.matchMedia('(max-width: 767px)');

  function apply() {
    if (mq.matches) {
      if (sub.parentNode !== cap) cap.appendChild(sub);
      cap.classList.add('catalog-captcha-inline');
    } else {
      if (sub.parentNode === cap) home.insertBefore(sub, anchor);
      cap.classList.remove('catalog-captcha-inline');
    }
  }

  apply();
  if (mq.addEventListener) mq.addEventListener('change', apply);
  else if (mq.addListener) mq.addListener(apply);

  document.addEventListener('wpformsReady', apply);
  window.addEventListener('load', apply);
})();
