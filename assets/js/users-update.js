// const modalLabel = document.getElementById('modalLabel');
// const passLabel = document.getElementById('passwordLabel');
// let origPassLabel = 'Password';
// let origModalLabel = 'New user';

// js polyfill for a function that
function nl2br(str) {
  return str.replace(/\n/g, '<br>');
}

const params = new URLSearchParams(location.search);
/** @var {int} */
let currentUserID = Number(params.get('id'));
/** @var {bool} */
let editMode = currentUserID ? true : false;
/** @var {array} */
let itemsCheckViaJS = [];
// /** @var {object} */
// let checkedItems = [];
// let registeredIDs = [];
const barPermsForm = new FormData();
addPhonePrepend();

//cancel button confirmation
$('#cancel-btn').on('click', async () => {
  const confirm = await showConfirmationDialog(
    'Are you sure? Your changes will not be saved.',
    'No',
    'Yes',
  );
  if (confirm) {
    history.back();
  } else {
    //
  }
});

// handle role changes
$('#roleSelect').on('change', async e => {
  //
  $('#roleSelect').prop('disabled', true); // Disable select
  if (loading) return;
  toggleLoading();
  //

  // id of the role
  /** @type {string} */
  let selectedOption = e.target.value;
  //

  // reset divs
  $('#genPermList').empty();
  $('#genPermNoPerm').css('display', 'none');
  $('#barPermContainer').css('display', 'none');
  if ($.fn.DataTable.isDataTable('#barPermTable')) {
    $('#barPermTable')
      .DataTable()
      .destroy();
  }

  // also reset field states
  resetFieldStates();
  resetAlert();

  // wrap with try catch because promise throws exeception and kills the function
  try {
    // show/hide general permissions
    await new Promise((res, rej) => {
      // 5-second timeout if ajax never completes
      setTimeout(() => {
        rej('Timeout');
      }, 5000);

      $.ajax({
        url: '../api/get_general_permissions.php',
        type: 'POST',
        data: {
          role_id: selectedOption,
          id: currentUserID,
        },
        success: permissions => {
          let testPermissions = JSON.parse(permissions);

          // if super admin, just display "all permissions are granted"
          if (
            !testPermissions.available ||
            testPermissions.available.length == 0
          ) {
            $('#genPermNoPerm').css('display', 'block');
          } else if (permissions == '"Super Admin"') {
            if (!$('#superAdminLabel').length) {
              $('#genPermList').append(`
            <li class="m-1" id="superAdminLabel">
            <h5>All permissions are automatically granted to super admins.</h5>
                     </li>`);
            }
          }
          // if not super admin, then added the permissions to the list
          else {
            // remove the superAdminLabel if present
            if ($('#superAdminLabel').length) $('#superAdminLabel').remove();
            // convert permissions to a object first
            /** @type {object} */
            permissions = JSON.parse(permissions);
            // populate the permissions (already filtered by server)
            /** @type {string} */
            let perm = '';
            for (perm of Object.values(permissions.available)) {
              const permID = 'gen-' + perm;
              if (
                permissions.taken &&
                Object.values(permissions.taken).some(takenPerm =>
                  perm.includes(takenPerm),
                )
              ) {
                itemsCheckViaJS.push(permID);
              }
              $('#genPermList').append(`
                  <li class="d-inline-block m-1">
                             <div class="input-group mb-3 d-flex flex-row">
                               <div class="input-group-prepend">
                                 <div class="input-group-text">
                                   <input type="checkbox" name="${perm}" id="${permID}" value="true">
                                 </div>
                               </div>
                               <div class="card card-body border-secondary">
                                 <label for="${permID}" id="label-${permID}">${perm.replaceAll(
                '_',
                ' ',
              )}</label>
                               </div>
                             </div>
                           </li>`);
            }
          }
          $('#genPermContainer').css('display', 'block');
          $('#noRoleSelected').css('display', 'none');
          res();
        },
        error: res => {
          rej();
        },
      }).then(() => {
        // after all the js is done, then check the boxes with ids defined in itemsCheckViaJS
        for (const item of itemsCheckViaJS) {
          //
          $('#' + item).prop('checked', true);
        }
        itemsCheckViaJS = [];
      });
    });

    // get barangay permissions
    await new Promise((resolve, rej) => {
      // 5-second timeout if ajax never completes
      setTimeout(() => {
        rej('Timeout');
      }, 5000);
      $.ajax({
        url: '../api/get_barangay_permissions.php',
        type: 'POST',
        data: {
          role_id: selectedOption,
          id: currentUserID,
        },
        success: res => {
          if (!res) {
            rej();
            return;
          }
          const barTableData = JSON.parse(res);
          $('#barPermTable').DataTable({
            stateSave: true,
            data: barTableData,
            // createdRow: function(row /*, data, dataIndex */) {
            //   $('td', row).each(function() {
            //     $('#barPermTable').html($('#barPermTable').html()); // Force HTML rendering
            //   });
            // },
            columns: [
              {
                data: 'barangay',
                title: 'Barangay',
                render: function(data /*, type, row */) {
                  //
                  if (Array.isArray(data)) {
                    return data
                      .map(ind => {
                        return ind['name'];
                      })
                      .join('<br>');
                  } else if (typeof data == 'object') {
                    return data.name;
                  }
                  //
                  //
                  return data; // Default display if not an array
                },
              },
              {
                data: 'indicators',
                title: 'Indicators',
                render: function(data, type, row) {
                  //
                  if (Array.isArray(data)) {
                    //
                    return data
                      .map(ind => {
                        const uniqueID = `${row['barangay']['id']}--${row['indicators']['id']}--${ind}`;
                        generateCollapsibleText(
                          ind.code,
                          ind.description,
                          `row-${uniqueID}`,
                        );
                      })
                      .join('<br>');
                  } else if (typeof data === 'object') {
                    //
                    const uniqueID = `${row['barangay']['id']}--${row['indicators']['id']}`;
                    return generateCollapsibleText(
                      data.code,
                      data.description,
                      `row-${uniqueID}`,
                    );
                  }
                  return data;
                },
              },
              {
                data: 'available_perms',
                title: 'Permissions',
                render: function(data, type, row) {
                  if (Array.isArray(data)) {
                    //
                    let uniqueID = `${row['barangay']['id']}--${row['indicators']['id']}`;
                    let selectAllBtn = '';
                    // if (registeredIDs.some(id => id != uniqueID)) {
                    //   selectAllBtn = createBarSelectAllBtn(uniqueID) + '<br><br>';
                    // }
                    selectAllBtn = createBarSelectAllBtn(uniqueID) + '<br><br>';
                    return (
                      selectAllBtn +
                      data
                        .map(val => {
                          let uniqueIDVal = uniqueID + `--${val}`;
                          let userTaken = false;
                          let anotherTaken = false;
                          //
                          //
                          //
                          if (
                            Array.isArray(row['taken_perms']) &&
                            row['taken_perms'].some((
                              /** @type {string} */ perm,
                            ) => {
                              //
                              //
                              //
                              //
                              return perm.includes(val);
                            })
                          ) {
                            anotherTaken = true;
                            //
                          } else if (
                            Array.isArray(row['current_perms']) &&
                            row['current_perms'].some((
                              /** @type {string} */ perm,
                            ) => perm.includes(val))
                          ) {
                            userTaken = true;
                            //
                          }
                          if (anotherTaken || userTaken) {
                            itemsCheckViaJS.push(uniqueIDVal);
                          }
                          return `<li class="d-inline-block ${uniqueID}-container">
                <div class="input-group mb-3">
                  <div class="input-group-prepend">
                    <div class="input-group-text">
                      <input type="checkbox" class="perm-checkbox" name="${uniqueIDVal}" id="${uniqueIDVal}" value="true" ${
                            anotherTaken ? '' : ''
                          }>
                    </div>
                  </div>
                  <div class="card card-body border-secondary" style="padding: 0.5rem">
                    <label for="${uniqueIDVal}" id="label-${uniqueIDVal}">${val.replaceAll(
                            '_',
                            ' ',
                          )}</label>
                  </div>
                </div>
              </li>`;
                        })
                        .join('<br>')
                    );
                  }
                  //
                  //
                  return data; // Default display if not an array
                },
              },
            ],
            // rowsGroup: [
            //   0, // Merge identical "Barangay" cells
            // ],
            drawCallback: function(/*settings */) {
              let api = $('#barPermTable').DataTable();
              let prev = null;

              api
                .rows({ page: 'current' })
                .every(function(/*rowIdx, tableLoop, rowLoop */) {
                  let data = $('#barPermTable').DataTable();

                  // Ensure the data object contains 'barangay'
                  if (!data || typeof data.barangay === 'undefined') {
                    return;
                  }

                  let cell = $($('#barPermTable').node()).find('td:first'); // Target the first column

                  if (prev && prev.barangay === data.barangay) {
                    cell.empty(); // Use empty() instead of html('') for better performance
                  } else {
                    prev = data;
                  }
                });
            },
          });
          $('#barPermContainer').css('display', 'block');
          resolve();
        },
        error: res => {
          rej();
        },
      }).then(() => {
        // save the check state
        $(document).on('change', 'input[type="checkbox"].perm-checkbox', e => {
          let checkboxID = $(e.target).attr('id');
          let checked = $(e.target).prop('checked');
          if (checkboxID) {
            if (checked == true) {
              barPermsForm.set(checkboxID, true);
            } else {
              barPermsForm.delete(checkboxID);
            }
          }
        });

        // for select all checkboxes
        $(document).on('change', '[id^="selectAllBarBtn-"]', e => {
          let uniqueID = $(e.target)
            .attr('id')
            .replace('selectAllBarBtn-', '');
          let isChecked = $(e.target).prop('checked');

          // Select/deselect all checkboxes in the current group
          // $(`.${uniqueID}-container input[type="checkbox"]`).prop(
          //   'checked',
          //   isChecked,
          // );

          // Select/deselect all checkboxes in the current group
          $(
            `.${uniqueID}-container input[type="checkbox"]:not([id^="selectAllBarBtn-"])`,
          )
            .prop('checked', isChecked)
            .trigger('change'); // ✅ Manually trigger change event
        });

        // after all the js is done, then check the boxes with ids defined in itemsCheckViaJS
        for (const item of itemsCheckViaJS) {
          //
          $('#' + item).prop('checked', true);
        }
        itemsCheckViaJS = [];
      });
    });
  } catch (error) {
  }
  toggleLoading();
  $('#roleSelect').prop('disabled', false); // Disable select
});

// show/hide in password field
document.getElementById('passEye').addEventListener('click', function() {
  //
  const passwordInput = document.getElementById('pass');
  const icon = this.children[0];

  // Toggle the input type
  if (passwordInput.type === 'password') {
    passwordInput.type = 'text';
    icon.classList.remove('fa-eye');
    icon.classList.add('fa-eye-slash');
  } else {
    passwordInput.type = 'password';
    icon.classList.remove('fa-eye-slash');
    icon.classList.add('fa-eye');
  }
});

// show/hide password in confirm pass field
document.getElementById('confirmPassEye').addEventListener('click', function() {
  //
  const passwordInput = document.getElementById('confirmPass');
  const icon = this.children[0];
  //
  // Toggle the input type
  if (passwordInput.type === 'password') {
    passwordInput.type = 'text';
    icon.classList.remove('fa-eye');
    icon.classList.add('fa-eye-slash');
  } else {
    passwordInput.type = 'password';
    icon.classList.remove('fa-eye-slash');
    icon.classList.add('fa-eye');
  }
});

// when submitting the form
$('#save-user-btn').on('click', async () => {
  if (loading) return;
  toggleLoading();

  // get all users to compare existing usernames & emails
  const users = await fetch(`../api/get_users.php`).then(response => {
    if (!response.ok) {
      $('#alert').addClass('show');
      $('#alert').html(
        '<strong>Error!</strong> Network error!.' +
          '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
          '<span aria-hidden="true">&times;</span>' +
          '</button>',
      );
      throw new Error('Network problem!');
    }
    return response.json();
  });
  let ok = true;

  //
  // get input values
  /** @type {string} */
  const username = $('#username')
    .val()
    ?.trim();
  /** @type {string} */
  const fullName = $('#fullName')
    .val()
    ?.trim();
  /** @type {string} */
  const email = $('#email')
    .val()
    ?.trim();
  /** @type {string} */
  const mobileNum = $('#mobileNum')
    .val()
    ?.trim();
  /** @type {string} */
  const password = $('#pass')
    .val()
    ?.trim();
  /** @type {string} */
  const confirmPass = $('#confirmPass')
    .val()
    ?.trim();
  /** @type {int} */
  const role = $('#roleSelect').val();
  // const roleName = $('#roleSelect option:selected').text();
  //
  // toggleLoading();
  // return;

  function addError(element, message, customFeedbackElement) {
    if (customFeedbackElement) {
      element
        .find('.invalid-feedback')
        .first()
        .text(message);
    } else {
      element
        .next('.invalid-feedback')
        .first()
        .text(message);
    }
    element.addClass('is-invalid');
  }
  resetFieldStates();
  resetAlert();

  // PASSWORD
  if (!editMode && (password == '' || password == null)) {
    addError($('#pass'), 'Password cannot be empty.', $('#passField'));
    ok = false;
  }
  if (!editMode && password.length < 8) {
    addError($('#pass'), 'Password must be at least 8 characters.');
    ok = false;
  }
  if (!editMode && password.length > 100) {
    addError($('#pass'), 'Password too long.');
    ok = false;
  }

  // CONFIRM PASS
  if (!editMode && (confirmPass == '' || confirmPass == null)) {
    addError(
      $('#confirmPass'),
      'Please type in the password again.',
      $('#confirmPassField'),
    );
    ok = false;
  }
  if (!editMode && password !== confirmPass) {
    addError($('#confirmPass'), 'Passwords do not match.');
    ok = false;
  }

  // USERNAME
  if (username == '' || username == null) {
    addError($('#username'), 'Username cannot be empty.');
    ok = false;
  }
  if (username.length > 100) {
    addError($('#pass'), 'Username too long.');
    ok = false;
  }
  if (
    users.some(user => user.username === username && user.id != currentUserID)
  ) {
    addError($('#username'), 'Username already taken.');
    ok = false;
  }

  // FULLNAME
  if (fullName == '' || fullName == null) {
    addError($('#fullName'), 'Name cannot be empty.');
    ok = false;
  }
  if (fullName.length > 100) {
    addError($('#fullName'), 'Name too long.');
    ok = false;
  }

  // EMAIL
  if (email == '' || email == null) {
    addError($('#email'), 'Email cannot be empty.');
    ok = false;
  }
  if (email.length > 100) {
    addError($('#email'), 'Email too long.');
    ok = false;
  }
  if (users.some(user => user.email === email && user.id != currentUserID)) {
    addError($('#email'), 'Email already taken.');
    ok = false;
  }
  if (!validEmail(email)) {
    addError($('#email'), 'Invalid email.');
    ok = false;
  }

  // MOBILE NUMBER
  if (mobileNum == '+63' || mobileNum == '' || mobileNum == null) {
    addError($('#mobileNum'), 'Mobile number cannot be empty.');
    ok = false;
  }
  if (
    users.some(
      user =>
        user.mobile_num === mobileNum.substring(3) && user.id != currentUserID,
    )
  ) {
    addError($('#mobileNum'), 'Mobile number already taken.');
    ok = false;
  }
  if (!validMobileNum(mobileNum)) {
    addError($('#mobileNum'), 'Invalid mobile number.');
    ok = false;
  }

  // ROLE
  if (role == null) {
    addError($('#roleSelect'), 'Please select a role.');
    ok = false;
  }

  // GEN PERMISSIONS
  const genPermsForm = new FormData($('#user-gen-permissions-form').get(0));
  if (
    genPermsForm.entries().next().done && // if not permissions are selected
    $('#genPermNoPerm').css('display') == 'none' && // if there are general permissions available
    $('#superAdminLabel').length != 0 // if super admin is selected, don't display error
  ) {
    addError($('#gen-perm-title'), 'Please select permissions.');
    ok = false;
  }

  // BAR PERMISSIONS
  // const barPermsForm = new FormData($('#user-bar-permissions-form').get(0));
  // barPermsForm.delete('barPermTable_length'); // from datatables pagination, gets included in the form
  // display error if no permissions selected, and if barangay permissions available
  if (
    barPermsForm.entries().next().done &&
    $('#barPermContainer').css('display') != 'none'
  ) {
    addError($('#bar-perm-title'), 'Please select permissions.');
    ok = false;
  }

  if (!ok) {
    toggleLoading();
    return;
  }

  $('#alert').empty();
  const detailsForm = new FormData($('#user-details-form').get(0));
  const submitObj = {};
  submitObj['details'] = {};
  submitObj['genPerms'] = {};
  submitObj['barPerms'] = {};

  // loop details
  for (const [key, value] of detailsForm.entries()) {
    submitObj['details'][key] = value;
  }

  // super admin = true if super admin
  if ($('#superAdminLabel').length) {
    submitObj['details']['is_super_admin'] = true;
  }

  // loop gen permissions (if needed)
  if ($('#genPermNoPerm').css('display') == 'none') {
    for (const [key, value] of genPermsForm.entries()) {
      submitObj['genPerms'][key] = value;
    }
  }
  // loop bar permissions (if needed)
  if ($('#barPermContainer').css('display') != 'none') {
    for (const [key, value] of barPermsForm.entries()) {
      if (!key.includes('selectAll')) {
        submitObj['barPerms'][key] = value;
      }
    }
  }

  if (!editMode) {
    $.ajax({
      type: 'POST',
      url: '../api/create_user.php',
      data: submitObj, // Use 'data' instead of 'body'
      success: function(result) {
        // check if null, empty, false, 0, infinity, etc
        if (!result) {
          $('#crud-user').modal('hide');
          location.href = 'users.php';
          $('#main-toast-container').append(
            addToast('Success!', 'User created successfully.'),
          );
        } else {
        }
      },
      error: err => {
      },
    });
  } else {
    // append the id of the user we are editing
    submitObj['details']['id'] = currentUserID;
    $.ajax({
      type: 'POST',
      url: '../api/edit_user.php',
      data: submitObj,
      success: function(result) {
        // check if null, empty, false, 0, infinity, etc
        if (!result) {
          $('#crud-user').modal('hide');
          location.href = 'users.php';
          $('#main-toast-container').append(
            addToast('Success!', 'User successfully edited.'),
          );
        } else {
        }
      },
      error: err => {
      },
    });
  }
  toggleLoading();
});

// fill the values from the id all other javascript has loaded
if (editMode) {
  $.ajax({
    url: '../api/get_user.php',
    type: 'GET',
    data: {
      id: currentUserID,
    },
    success: data => {
      const userData = JSON.parse(data);

      // fill the inputs
      $('#username').val(userData.username);
      $('#fullName').val(userData.full_name);
      $('#email').val(userData.email);
      $('#mobileNum').val('+63' + userData.mobile_num);

      // trigger roles change. Checkboxes will be checked on this event listener.
      $('#roleSelect')
        .val(userData.role_id)
        .trigger('change');
    },
    error: err => {
    },
  });

  $.ajax({
    url: '../api/get_user.php',
    type: 'GET',
    data: {
      id: currentUserID,
    },
    success: data => {
      const userData = JSON.parse(data);

      // fill the inputs
      $('#username').val(userData.username);
      $('#fullName').val(userData.full_name);
      $('#email').val(userData.email);
      $('#mobileNum').val('+63' + userData.mobile_num);

      // trigger roles change. Checkboxes will be checked on this event listener.
      $('#roleSelect')
        .val(userData.role_id)
        .trigger('change');
    },
    error: err => {
    },
  });
}

function toggleText(id) {
  const shortText = document.getElementById(`short-text-${id}`);
  const fullText = document.getElementById(`full-text-${id}`);
  const toggleLink = document.getElementById(`toggle-link-${id}`);

  if (fullText.style.display === 'none') {
    shortText.style.display = 'none';
    fullText.style.display = 'inline';
    toggleLink.textContent = 'See Less';
  } else {
    shortText.style.display = 'inline';
    fullText.style.display = 'none';
    toggleLink.textContent = 'See More';
  }
}

function generateCollapsibleText(code, description, id) {
  const shortText = description.substring(0, 300); // Show only first 100 chars
  const isLong = description.length > 300;

  return `
  <div>
    <strong>Code: ${code}</strong><br>
    <span id="short-text-${id}">${shortText}${isLong ? '...' : ''}</span>
    <span id="full-text-${id}" style="display: none;">${nl2br(
    description,
  )}</span>
    ${
      isLong
        ? `<a href="#" id="toggle-link-${id}" onclick="toggleText('${id}'); return false;">See More</a>`
        : ''
    }
  </div>
`;
}

function resetFieldStates() {
  $('#username').removeClass('is-invalid');
  $('#username')
    .find('.invalid-feedback')
    .first()
    .text('');
  $('#fullName').removeClass('is-invalid');
  $('#fullName')
    .find('.invalid-feedback')
    .first()
    .text('');
  $('#email').removeClass('is-invalid');
  $('#email')
    .find('.invalid-feedback')
    .first()
    .text('');
  $('#mobileNum').removeClass('is-invalid');
  $('#mobileNum')
    .find('.invalid-feedback')
    .first()
    .text('');
  $('#confirmPass').removeClass('is-invalid');
  $('#confirmPass')
    .find('.invalid-feedback')
    .first()
    .text('');
  $('#pass').removeClass('is-invalid');
  $('#pass')
    .find('.invalid-feedback')
    .first()
    .text('');
  $('#roleSelect').removeClass('is-invalid');
  $('#roleSelect')
    .find('.invalid-feedback')
    .first()
    .text('');
  $('#gen-perm-title').removeClass('is-invalid');
  $('#gen-perm-title')
    .find('.invalid-feedback')
    .first()
    .text('');
  $('#bar-perm-title').removeClass('is-invalid');
  $('#bar-perm-title')
    .find('.invalid-feedback')
    .first()
    .text('');
}

// select all buttion
$('#selectAllGenBtn').on('change', e => {
  $('#genPermList input[type="checkbox"]').prop('checked', $(e.target).checked);
});

// for creating select all btns in barangay scope permissions
function createBarSelectAllBtn(uniqueID) {
  // select all buttion
  // $(`#selectAllBarBtn-${uniqueID}`)
  //   .off()
  //   .on('change', e => {
  //
  //     if ($(e.target).prop('checked')) {
  //       //
  //       $(`.${uniqueID}-container input[type="checkbox"]`).prop(
  //         'checked',
  //         true,
  //       );
  //     } else {
  //       //
  //       //
  //       $(`.${uniqueID}-container input[type="checkbox"]`).prop(
  //         'checked',
  //         false,
  //       );
  //     }
  //   });

  // html
  return `<input class="mr-1" type="checkbox" name="selectAll-${uniqueID}" id="selectAllBarBtn-${uniqueID}">
                    <label id="selectAllLabel-${uniqueID}" for="selectAllBarBtn-${uniqueID}" style="margin-bottom: 0;">Select All</label>`;
}
