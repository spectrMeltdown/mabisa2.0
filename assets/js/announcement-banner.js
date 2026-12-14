'use strict';

/**
 * The critical announcement banner.
 *
 * The banner sits above the topbar and shows the announcements of the type
 * "critical" (system maintenance, anything that blocks the use of the app).
 * The list is polled, so a new announcement shows up without a reload.
 */

const BANNER_POLL_INTERVAL = 60000; // 1 minute

function bannerElement() {
  return document.getElementById('criticalBanner');
}

function renderCriticalBanner(announcements) {
  const banner = bannerElement();
  if (!banner) return;

  const active = Array.isArray(announcements) ? announcements : [];

  if (active.length === 0) {
    banner.classList.add('d-none');
    banner.innerHTML = '';
    return;
  }

  // The newest announcement is shown, the others are listed below it.
  const [newest, ...rest] = active;

  const title = document.createElement('strong');
  title.textContent = newest.title;

  const body = document.createElement('span');
  body.className = 'ms-2';
  body.textContent = newest.body;

  const container = document.createElement('div');
  container.className = 'alert alert-danger mb-0 rounded-0 d-flex align-items-start justify-content-between';
  container.setAttribute('role', 'alert');

  const text = document.createElement('div');
  text.appendChild(title);
  text.appendChild(body);

  rest.forEach((announcement) => {
    const item = document.createElement('div');
    item.className = 'mt-1 small';
    const itemTitle = document.createElement('strong');
    itemTitle.textContent = announcement.title;
    const itemBody = document.createElement('span');
    itemBody.className = 'ms-2';
    itemBody.textContent = announcement.body;
    item.appendChild(itemTitle);
    item.appendChild(itemBody);
    text.appendChild(item);
  });

  const close = document.createElement('button');
  close.type = 'button';
  close.className = 'close';
  close.setAttribute('data-dismiss', 'alert');
  close.setAttribute('aria-label', 'Close');
  close.innerHTML = '<span aria-hidden="true">&times;</span>';
  close.addEventListener('click', () => banner.classList.add('d-none'));

  container.appendChild(text);
  container.appendChild(close);

  banner.innerHTML = '';
  banner.appendChild(container);
  banner.classList.remove('d-none');
}

async function refreshCriticalBanner() {
  const banner = bannerElement();
  if (!banner) return;
  const endpoint = banner.dataset.endpoint;
  if (!endpoint) return;

  try {
    const response = await fetch(endpoint, { credentials: 'same-origin' });
    if (!response.ok) return;
    const data = await response.json();
    renderCriticalBanner(data);
  } catch (error) {
    // A failing poll must never break the page.
  }
}

document.addEventListener('DOMContentLoaded', () => {
  refreshCriticalBanner();
  setInterval(refreshCriticalBanner, BANNER_POLL_INTERVAL);
});
