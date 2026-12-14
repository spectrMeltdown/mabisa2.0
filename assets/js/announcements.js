'use strict';

/**
 * The announcements management page.
 *
 * Creates, updates and deletes announcements.
 */

const announcementForm = () => document.getElementById('announcementForm');

function announcementMessage(text, isError = false) {
  const box = document.getElementById('announcementMessage');
  if (!box) return;
  box.innerHTML = '';
  const alert = document.createElement('div');
  alert.className = isError ? 'alert alert-danger' : 'alert alert-success';
  alert.textContent = text;
  box.appendChild(alert);
}

function resetAnnouncementForm() {
  const form = announcementForm();
  if (!form) return;
  form.reset();
  document.getElementById('announcementId').value = '';
  document.getElementById('announcementActive').checked = true;
  document.getElementById('announcementSubmit').textContent = 'Save announcement';
}

function fillAnnouncementForm(row) {
  const cells = row.children;
  document.getElementById('announcementId').value = row.dataset.id;
  document.getElementById('announcementTitle').value = row.querySelector('strong').textContent;
  const body = row.querySelector('small');
  document.getElementById('announcementBody').value = body ? body.textContent : '';
  document.getElementById('announcementType').value =
    cells[1].textContent.trim() === 'Critical' ? 'critical' : 'general';
  document.getElementById('announcementActive').checked = cells[2].textContent.trim() === 'Yes';
  document.getElementById('announcementSubmit').textContent = 'Update announcement';
  announcementForm().scrollIntoView({ behavior: 'smooth' });
}

document.addEventListener('DOMContentLoaded', () => {
  const form = announcementForm();
  if (!form) return;

  form.addEventListener('submit', async e => {
    e.preventDefault();

    const payload = {
      id: document.getElementById('announcementId').value,
      title: document.getElementById('announcementTitle').value.trim(),
      body: document.getElementById('announcementBody').value.trim(),
      type: document.getElementById('announcementType').value,
      is_active: document.getElementById('announcementActive').checked ? 1 : 0,
      starts_at: document.getElementById('announcementStartsAt').value,
      ends_at: document.getElementById('announcementEndsAt').value,
    };

    try {
      const response = await fetch('../api/announcement_save.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams(payload).toString(),
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'The announcement could not be saved.');
      announcementMessage(data.message || 'Saved.');
      setTimeout(() => location.reload(), 800);
    } catch (error) {
      announcementMessage(error.message || 'The announcement could not be saved.', true);
    }
  });

  document.getElementById('announcementReset').addEventListener('click', resetAnnouncementForm);

  document.querySelectorAll('.edit-announcement').forEach((button) => {
    button.addEventListener('click', () => {
      fillAnnouncementForm(button.closest('tr'));
    });
  });

  document.querySelectorAll('.delete-announcement').forEach((button) => {
    button.addEventListener('click', async () => {
      const row = button.closest('tr');
      const title = row.querySelector('strong').textContent;
      if (!confirm(`Delete the announcement "${title}"?`)) return;

      try {
        const response = await fetch('../api/announcement_delete.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: new URLSearchParams({ id: row.dataset.id }).toString(),
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'The announcement could not be deleted.');
        location.reload();
      } catch (error) {
        announcementMessage(error.message || 'The announcement could not be deleted.', true);
      }
    });
  });
});
