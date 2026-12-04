(function () {
  'use strict';

  var mockup = document.querySelector('.phone-mockup-container');
  if (!mockup || !window.matchMedia('(pointer: fine)').matches ||
      window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    return;
  }

  var image = mockup.querySelector('img');
  if (!image) return;

  mockup.addEventListener('pointermove', function (event) {
    var bounds = mockup.getBoundingClientRect();
    var horizontal = (event.clientX - bounds.left) / bounds.width;
    var vertical = (event.clientY - bounds.top) / bounds.height;
    var rotateY = (horizontal - 0.5) * 12;
    var rotateX = (0.5 - vertical) * 12;

    image.style.setProperty('--mockup-rotate-x', rotateX.toFixed(2) + 'deg');
    image.style.setProperty('--mockup-rotate-y', rotateY.toFixed(2) + 'deg');
  });

  mockup.addEventListener('pointerleave', function () {
    image.style.removeProperty('--mockup-rotate-x');
    image.style.removeProperty('--mockup-rotate-y');
  });

  mockup.addEventListener('blur', function (event) {
    if (!mockup.contains(event.relatedTarget)) {
      image.style.removeProperty('--mockup-rotate-x');
      image.style.removeProperty('--mockup-rotate-y');
    }
  }, true);

  mockup.addEventListener('focus', function () {
    image.style.setProperty('--mockup-rotate-y', '-5deg');
  }, true);
})();
