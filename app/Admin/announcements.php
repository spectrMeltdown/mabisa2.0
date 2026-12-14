<?php
error_reporting(E_ALL ^ E_NOTICE);
date_default_timezone_set('Asia/Manila');

require_once 'common/auth.php';
require_once __DIR__ . '/../../core/common/paths.php';
require_once __DIR__ . '/../../core/common/permissions.php';

// Only the super admin manages the announcements.
if (!isSuperAdmin($pdo, $currentUserId)) {
  redirectTo('/app/Admin/no_permissions.php');
}

$announcements = $pdo->query(
  'SELECT id, title, body, type, is_active, starts_at, ends_at, created_at, updated_at
   FROM announcements ORDER BY created_at DESC'
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <?php
  require_once 'common/head.php' ?>
  <script src="../../assets/js/announcements.js" defer></script>
</head>

<body id="page-top">

  <div id="wrapper">
    <?php require_once 'common/sidebar.php' ?>

    <div id="content-wrapper" class="d-flex flex-column">
      <div id="content">
        <?php require_once 'common/nav.php' ?>

        <div class="container-fluid">
          <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0 text-gray-800">Announcements</h1>
          </div>

          <div class="row">
            <!-- The form -->
            <div class="col-xl-5 mb-4">
              <div class="card shadow">
                <div class="card-header py-3">New announcement</div>
                <div class="card-body">
                  <form id="announcementForm" novalidate>
                    <input type="hidden" id="announcementId" name="id" value="">
                    <div class="form-group">
                      <label for="announcementTitle">Title</label>
                      <input type="text" class="form-control" id="announcementTitle" name="title" maxlength="200" required>
                    </div>
                    <div class="form-group">
                      <label for="announcementBody">Body</label>
                      <textarea class="form-control" id="announcementBody" name="body" rows="4" required></textarea>
                    </div>
                    <div class="form-group">
                      <label for="announcementType">Type</label>
                      <select class="form-control" id="announcementType" name="type">
                        <option value="general">General (shown on the dashboard)</option>
                        <option value="critical">Critical (shown in the top banner)</option>
                      </select>
                    </div>
                    <div class="form-row">
                      <div class="form-group col-md-6">
                        <label for="announcementStartsAt">Starts at</label>
                        <input type="datetime-local" class="form-control" id="announcementStartsAt" name="starts_at">
                      </div>
                      <div class="form-group col-md-6">
                        <label for="announcementEndsAt">Ends at</label>
                        <input type="datetime-local" class="form-control" id="announcementEndsAt" name="ends_at">
                      </div>
                    </div>
                    <div class="form-group">
                      <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="announcementActive" name="is_active" checked>
                        <label class="custom-control-label" for="announcementActive">Active</label>
                      </div>
                    </div>
                    <button type="submit" class="btn btn-primary" id="announcementSubmit">Save announcement</button>
                    <button type="button" class="btn btn-secondary" id="announcementReset">Clear</button>
                    <div id="announcementMessage" class="mt-3"></div>
                  </form>
                </div>
              </div>
            </div>

            <!-- The list -->
            <div class="col-xl-7 mb-4">
              <div class="card shadow">
                <div class="card-header py-3">Existing announcements</div>
                <div class="card-body">
                  <?php if (empty($announcements)) { ?>
                    <p class="text-gray-500 mb-0">There are no announcements yet.</p>
                  <?php } else { ?>
                    <div class="table-responsive">
                      <table class="table table-sm table-hover mb-0">
                        <thead>
                          <tr>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Active</th>
                            <th>Period</th>
                            <th></th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($announcements as $announcement) { ?>
                            <tr data-id="<?= (int)$announcement['id'] ?>">
                              <td>
                                <strong><?= htmlspecialchars((string)$announcement['title']) ?></strong><br>
                                <small class="text-gray-500"><?= htmlspecialchars((string)$announcement['body']) ?></small>
                              </td>
                              <td><?= $announcement['type'] === 'critical' ? 'Critical' : 'General' ?></td>
                              <td><?= (int)$announcement['is_active'] === 1 ? 'Yes' : 'No' ?></td>
                              <td class="small">
                                <?= $announcement['starts_at'] ? htmlspecialchars((string)$announcement['starts_at']) : '-' ?><br>
                                <?= $announcement['ends_at'] ? htmlspecialchars((string)$announcement['ends_at']) : '-' ?>
                              </td>
                              <td class="text-right">
                                <button class="btn btn-sm btn-info edit-announcement" type="button">Edit</button>
                                <button class="btn btn-sm btn-danger delete-announcement" type="button">Delete</button>
                              </td>
                            </tr>
                          <?php } ?>
                        </tbody>
                      </table>
                    </div>
                  <?php } ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <?php require_once 'common/footer.php' ?>
    </div>
  </div>

</body>

</html>
