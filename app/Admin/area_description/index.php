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
$stmt = $pdo->query("SELECT * FROM maintenance_area_description");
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
  <!-- Page Wrapper -->
  <div id="wrapper">
    <!-- Sidebar -->
    <?php
    $isCriteriaPhp = true;
    require_once '../common/sidebar.php' ?>
    <!-- End of Sidebar -->

    <!-- Content Wrapper -->
    <div id="content-wrapper" class="d-flex flex-column">

      <div id="content">

        <!-- Topbar -->
        <?php require_once '../common/nav.php' ?>
        <!-- End of Topbar -->
        <!--Header-->
        <div class="container-fluid">

          <!-- Begin Page Content -->

          <div class="card shadow mb-4">
            <div class="card-header py-3">
              <div style="float: left;">
                <h3 class="m-0 font-weight-bold text-primary">Area Description</h3>
              </div>
              <div style="float: right;">
                <div class="row">
                  <a class="btn btn-primary" id="open-add-modal">Add New Description</a>
                </div>
              </div>
            </div>
            <div class="card-body">
              <div class="table table-responsive">
                <table id="maintenanceTable" class="table table-bordered">
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>Description</th>
                      <th>Trail</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($data as $row):
                    ?>
                      <tr>
                        <td><?php echo $row['keyctr']; ?></td>

                        <td><?php echo $row['description']; ?></td>
                        <td><?php echo $row['trail']; ?></td>
                        <td>
                          <button class="btn btn-primary edit-btn" data-id="<?php echo $row['keyctr']; ?>">
                            Edit
                          </button>
                          <form method="POST" action="delete_description.php" class="d-inline">
                            <input type="hidden" name="keyctr" value="<?php echo $row['keyctr']; ?>">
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
          <!--End Page Content-->
        </div>
      </div>
    </div>
  </div>

  <div id="editDescriptionModalContainer"></div>
  <script>
    $(document).ready(function() {
      $('#open-add-modal').click(function() {
        $('#addAreaDescriptionModal').modal('show');
      });

      $('.delete-btn').click(function(e) {
        e.preventDefault();
        var form = $(this).closest('form');
        if (confirm("Are you sure you want to delete this description?")) {
          if (form.length) form[0].submit();
        }
      });

      var successMessage = "<?php echo $successMessage; ?>";
      if (successMessage) {
        alert(successMessage);
      }
    });


    $(document).on('click', '.edit-btn', function() {
      var keyctr = $(this).data('id');

      if (!keyctr) {
        alert('Error: Missing keyctr!');
        return;
      }

      $.ajax({
        url: 'edit_description.php',
        type: 'GET',
        data: {
          keyctr: keyctr
        },
        success: function(response) {
          $('#editDescriptionModalContainer').html(response);
          $('#editAreaDescriptionModal').modal('show');
        },
        error: err => {
          console.error(err);
          alert('Error retrieving data.');
        }
      });
    });
  </script>

  <?php include_once 'add_description.php' ?>
</body>


</html>