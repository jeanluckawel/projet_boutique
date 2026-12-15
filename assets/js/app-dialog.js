(function () {
  'use strict';

  function openDialog(el) {
    if (!el || typeof el.showModal !== 'function') return;
    if (!el.open) el.showModal();
  }

  function closeDialog(el) {
    if (!el || typeof el.close !== 'function') return;
    if (el.open) el.close();
  }

  document.addEventListener('click', function (e) {
    var openBtn = e.target.closest('[data-dialog-open]');
    if (openBtn) {
      e.preventDefault();
      openDialog(document.getElementById(openBtn.getAttribute('data-dialog-open')));
      return;
    }

    var closeBtn = e.target.closest('[data-dialog-close]');
    if (closeBtn) {
      e.preventDefault();
      var dlg = closeBtn.closest('dialog');
      var href = closeBtn.getAttribute('data-href');
      closeDialog(dlg);
      if (href) {
        window.location.href = href;
      }
    }
  });

  document.querySelectorAll('dialog[data-dialog-autoopen]').forEach(function (dlg) {
    openDialog(dlg);
    dlg.addEventListener('close', function () {
      if (!dlg.hasAttribute('data-dialog-autoopen')) return;
      try {
        var url = new URL(window.location.href);
        if (!url.searchParams.has('ajouter')) return;
        url.searchParams.delete('ajouter');
        var qs = url.searchParams.toString();
        window.history.replaceState({}, '', url.pathname + (qs ? '?' + qs : '') + url.hash);
      } catch (err) {  }
    });
  });
})();
