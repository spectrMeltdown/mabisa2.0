<?php
error_reporting(E_ALL ^ E_NOTICE);
date_default_timezone_set('Asia/Manila');

$isInFolder = true;
require_once '../common/auth.php';
if (!userHasPerms('criteria_read', 'gen')) {
  // header does not allow relative paths, so this is my temporary solution
  header('Location:' .  substr(__DIR__, 0, strrpos(__DIR__, '/')) . 'no_permissions.php');
  exit;
}

require_once '../../../core/db/db.php';
$stmt = $pdo->query("SELECT * FROM maintenance_category");
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

startPhpSession();
$successMessage = isset($_SESSION['success']) ? $_SESSION['success'] : '';
unset($_SESSION['success']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <?php
  require_once '../common/head.php' ?>
  <script src="../../../assets/vendor/jquery/jquery.min.js"></script>
  <script src="../../../assets/js/maintenance-criteria.js"></script>
</head>

<body id="page-top">
  <div id="wrapper">
    <?php
    $isCriteriaPhp = true;
    require_once '../common/sidebar.php' ?>
    <div id="content-wrapper" class="d-flex flex-column">
      <div id="content">
        <?php require_once '../common/nav.php' ?>

        <div class="container-fluid">
          <div class="card shadow mb-4">
            <div class="card-header py-3">
              <div style="float: left;">
                <h3 class="m-0 font-weight-bold text-primary">Category</h3>
              </div>
              <div style="float: right;">
                <div class="row">
                  <a class="btn btn-primary" id="open-add-modal"> Add New Category</a>
                </div>
              </div>
            </div>
            <div class="card-body">
              <div class="table table-responsive"></div>
              <table id="maintenanceTable" class="table table-bordered">
                <thead>
                  <tr>
                    <th>Code</th>
                    <th>Short Definition</th>
                    <th>Description</th>
                    <th>Trail</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($data as $row): ?>
                    <tr>
                      <td><?php echo $row['code']; ?></td>
                      <td><?php echo $row['short_def']; ?></td>
                      <td><?php echo $row['description']; ?></td>
                      <td><?php echo $row['trail'] ?></td>
                      <td>
                        <button class="btn btn-primary edit-btn" data-id="<?php echo $row['code']; ?>">Edit</button>
                        <form method="POST" action="delete_category.php" class="d-inline">
                          <input type="hidden" name="code" value="<?php echo $row['code']; ?>">
                          <button type="submit" class="btn btn-danger delete-btn">Delete</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Edit Category Modal Container -->
  <div id="editCategoryModalContainer"></div>

  <script>
    $(document).ready(function() {
      $('#open-add-modal').click(function() {
        $('#addCategory').modal('show');
      });

      $('.delete-btn').click(function(e) {
        e.preventDefault();
        var form = $(this).closest('form');
        if (confirm("Are you sure you want to delete this category?")) {
          if (form.length) form[0].submit();
        }
      });

      var successMessage = "<?php echo $successMessage; ?>";
      if (successMessage) {
        alert(successMessage);
      }

      $(document).on('click', '.edit-btn', function() {
        var code = $(this).data('id');

        if (!code) {
          alert('Error: Missing category code!');
          return;
        }

        $.ajax({
          url: 'edit_category.php',
          type: 'GET',
          data: {
            code: code
          },
          success: function(response) {
            $('#editCategoryModalContainer').html(response);
            $('#editCategoryModal').modal('show');
          },
          error: err => {
            console.error(err);
            alert('Error retrieving category data.');
          }
        });
      });
    });
  </script>

  <?php include_once 'create_category.php' ?>
</body>


</html>