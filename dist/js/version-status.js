/**
 * Version status — Admin JS
 *
 * The Dashboard's "View changes: parent x → y" disclosure
 * (inc/version-status.php). On its FIRST open only, asks admin-ajax
 * (action roci_version_changes, the nonce from data-nonce) for the remote
 * CHANGELOG entries and puts the returned HTML in .roci-vs__remote. The
 * server builds that HTML escaped. Nothing is requested on page load; without
 * this script the disclosure keeps its link to the CHANGELOG on GitHub.
 *
 * File:    dist/js/version-status.js
 * Version: 1.0.0
 * Updated: 2026-12-12
 *
 * @package ElRocinante
 */

(function () {
  'use strict';

  // "toggle" does not bubble; a capture listener on the document still sees it.
  document.addEventListener('toggle', function (event) {
    var details = event.target;

    if (!details || !details.matches || !details.matches('details[data-roci-vs-remote]')) {
      return;
    }
    if (!details.open || details.getAttribute('data-roci-vs-loaded')) {
      return;
    }
    details.setAttribute('data-roci-vs-loaded', '1');

    var out = details.querySelector('.roci-vs__remote');
    if (!out || !window.fetch) {
      return;
    }

    var fallback = out.innerHTML;
    var body = new window.URLSearchParams();
    body.append('action', 'roci_version_changes');
    body.append('nonce', details.getAttribute('data-nonce') || '');

    out.setAttribute('aria-busy', 'true');

    window.fetch(details.getAttribute('data-ajax'), {
      method: 'POST',
      credentials: 'same-origin',
      body: body
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (json) {
        out.innerHTML = json && json.success && json.data && json.data.html ? json.data.html : fallback;
      })
      .catch(function () {
        out.innerHTML = fallback;
      })
      .then(function () {
        out.removeAttribute('aria-busy');
      });
  }, true);
})();
