'use strict';

function addAlert(msg, title = 'Error: ', id = 'alert') {
  let element = $(`#${id}`);
  if (!element.hasClass('show')) element.addClass('show');
  element.append(
    `<strong>${title}</strong> ${msg}` +
      '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
      '<span aria-hidden="true">&times;</span>' +
      '</button>',
  );
}

/**
 * The message of a failed request.
 *
 * The api answers with the reason in the body; when there is none, the
 * fallback is used.
 */
function apiErrorMessage(err, fallback = 'Something went wrong.') {
  return (
    err?.responseJSON?.error ||
    (typeof err?.responseText === 'string' && err.responseText.trim() !== ''
      ? err.responseText.trim()
      : fallback)
  );
}

function resetAlert(id) {
  // $('.' + id).removeClass('show');
  $('#' + id).removeClass('show');
  $('#' + id).empty();
}
