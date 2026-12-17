# Important

## Misc

- [x] fix logout btn and profile pic not working in Admin sub folders (criteria, version, area, etc folders)
      - the logout button uses the `isInFolder` flag
      - the profile picture path is stored relative to the repository root and
        rendered with the detected base path

## Settings page

- [x] add change password btn in settings, current password must be checked before doing so
- [x] add forgot password in login page (needs email service) - implemented with Brevo,
      see `core/common/mailer.php` and `app/api/forgot_pass.php`

## Users Page

- [x] roles integration (per button) - the buttons are hidden without the permission
      and the endpoints check it again on the server
- [x] edit user
- [x] delete user
      - the permission cleanup query was broken (it used columns that do not exist)
        and has been rewritten
- [ ] remove mobile number (sms not used by client) - **kept on purpose**: the mobile
      number is planned for the OTP login, so the column and the field stay

## All Criteria Pages

- [x] roles integration (per button)

## All non-display files

- [x] add auth & permissions check
      - every endpoint in `app/api/` requires a session and the matching permission
      - the Admin endpoints (criteria maintenance, assessment actions, chart data)
        are covered by `app/Admin/common/endpoint.php`
- [x] destructive actions use POST - the delete links are forms now, a GET is
      refused with 405

## Dashboard

- [x] Audit logs (`app/Admin/user_log.php`)
- [x] display annoucements in navbar (polling method for real-time updates)
- [x] add annoucements
- [x] edit annoucements
- [x] delete annoucements

## Database

- [x] remove user_roles_barangay_id column from user_roles (currently using user_id directly for queries)

# Deployment to server

- [x] change links that used the `__DIR__, $_SERVER['HTTP_HOST'], $_SERVER['DOCUMENT_ROOT']`
      - the absolute urls are built from the detected base path (`core/common/paths.php`),
        the deployment can override it with `APP_BASE_PATH`
- [ ] remove all logging including:
  - [x] console.log (the frontend no longer logs)
  - [ ] writeLog (still there, but it is a no-op when `APP_ENV=production`)
  - [ ] echo (that were used for logging)
  - [ ] comments
  - [ ] JSON_PRETTY_PRINT (adds unnecessary newlines and spacing)
- [ ] minify JS & PHP files

# Code cleanup

- [ ] instead of redirecting to no_permissions.php, replace the current content with the one from no permissions. (e.g. display no permissions on users page if not allowed. URL still says users.php)
- [x] modify database tables:
  - [x] rename user_roles_barangay -> user_barangay_permissions
  - [x] rename user_roles -> user_global_permissions
  - [ ] split permissions table to individual tables, set id to be a foreign key user_id.:
    - permissions_criteria
    - permissions_users
    - permissions_reports
    - permissions_maps
    - permissions_assessment
      - add the foreign key "user_barangay_permissions_id", make it ON DELETE CASCADE
    - this one changes the data model: the roles point at a permission row today.
      it needs a migration plan for the production database, see docs/backlog.md
- [x] note that user access per buttons on the page are insecure, because although the buttons are not displayed, the javascript code for them still exist (POTENTIAL SECURITY ISSUE)
      - the endpoints enforce the permissions on the server now, so the buttons are only
        the visible part of the check
