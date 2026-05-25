(function () {
  'use strict';

  var toast = document.getElementById('app-toast');

  if (!toast) {
    return;
  }

  var duration = parseInt(toast.getAttribute('data-duration') || '10000', 10);
  var closeBtn = toast.querySelector('.toast__close');
  var progress = toast.querySelector('.toast__progress');
  var hideTimer = null;

  if (progress) {
    progress.style.animationDuration = duration + 'ms';
  }

  function hideToast() {
    toast.classList.remove('toast--visible');
    toast.classList.add('toast--hidden');

    window.setTimeout(function () {
      if (toast.parentNode) {
        toast.parentNode.removeChild(toast);
      }
    }, 350);
  }

  function showToast() {
    requestAnimationFrame(function () {
      toast.classList.add('toast--visible');
    });

    hideTimer = window.setTimeout(hideToast, duration);
  }

  if (closeBtn) {
    closeBtn.addEventListener('click', function () {
      if (hideTimer) {
        window.clearTimeout(hideTimer);
      }
      hideToast();
    });
  }

  showToast();
})();
