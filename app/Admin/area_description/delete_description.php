<?php
include_once '../../../core/db/db.php';
include_once '../../api/audit_log.php';
require_once __DIR__ . '/../common/endpoint.php';
$log = new Audit_log($pdo);
endpointRequirePost();
endpointRequire($pdo, 'criteria_delete');
startPhpSession();

if (isset($_POST['keyctr'])) {
    $keyctr = $_POST['keyctr'];

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("DELETE FROM maintenance_area_description WHERE keyctr = :keyctr");
        $stmt->execute(['keyctr' => $keyctr]);

        $pdo->commit();

        $log->userLog('Deleted an Area Description with id:' . $keyctr);
        $_SESSION['success'] = "Description deleted successfully!";
    } catch (Exception $e) {
        $pdo->rollBack();
        logError($e);
        $_SESSION['error'] = "The description could not be deleted.";
    }

    header('Location: index.php');
    exit();
} else {
    echo "Invalid request!";
}
