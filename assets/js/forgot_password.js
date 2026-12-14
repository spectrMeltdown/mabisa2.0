'use strict';

let loading = false;

const recoveryEmail = () => $('#email').val().trim();
const recoveryCode = () => $('#code').val().trim();
const recoveryNewPass = () => $('#newPass').val().trim();

$('#cancel').on('click', async () => {
  if (loading) return;
  loading = true;
  const shouldCancel = await showConfirmationDialog(
    'Are you sure you want to cancel?\nYou will be redirected to login page.',
    'No',
    'Yes',
  );
  if (shouldCancel) location.href = 'login.php';
  loading = false;
});

let currentStep = 0;
const steps = document.querySelectorAll('.step');

async function showStep(index) {
  currentStep = index;
  if (index >= 1) {
    $('#prevStep').removeClass('d-none');
  } else {
    $('#prevStep').addClass('d-none');
  }
  steps.forEach((step, i) => step.classList.toggle('active', i === index));
}

// populate error
function addErr(id, text) {
  $('#' + id).text(text);
}

function clearErrs() {
  addErr('emailErr', '');
  addErr('codeErr', '');
  addErr('newPassErr', '');
}

/** Posts to the account recovery endpoint. */
function postRecovery(data) {
  return $.ajax({
    url: '../api/forgot_pass.php',
    type: 'POST',
    data: data,
    dataType: 'json',
  });
}

$('#nextStep').on('click', async e => {
  e.preventDefault();
  if (loading) return;
  loading = true;
  clearErrs();

  try {
    if (currentStep === 0) {
      const email = recoveryEmail();
      if (!email) {
        addErr('emailErr', 'Please enter your email address.');
        return;
      }
      await postRecovery({ action: 'request', email: email });
      await showStep(1);
      return;
    }

    if (currentStep === 1) {
      const code = recoveryCode();
      if (!code) {
        addErr('codeErr', 'Please enter the code from the email.');
        return;
      }
      await postRecovery({ action: 'verify', email: recoveryEmail(), code: code });
      await showStep(2);
      return;
    }

    if (currentStep === 2) {
      const newPass = recoveryNewPass();
      if (!newPass) {
        addErr('newPassErr', 'Please enter a new password.');
        return;
      }
      if (newPass.length < 8) {
        addErr('newPassErr', 'The password must be at least 8 characters long.');
        return;
      }
      await postRecovery({
        action: 'reset',
        email: recoveryEmail(),
        code: recoveryCode(),
        newPass: newPass,
      });
      await showConfirmationDialog(
        'Your password has been changed.\nYou can sign in now.',
        '',
        'OK',
      );
      location.href = 'login.php';
      return;
    }
  } catch (err) {
    const message =
      err?.responseJSON?.error || 'Something went wrong. Please try again.';
    if (currentStep === 0) addErr('emailErr', message);
    else if (currentStep === 1) addErr('codeErr', message);
    else addErr('newPassErr', message);
  } finally {
    loading = false;
  }
});

$('#prevStep').on('click', async () => {
  if (currentStep > 0) {
    clearErrs();
    await showStep(currentStep - 1);
  }
});
