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

        $stmt = $pdo->prepare("DELETE FROM maintenance_criteria_version WHERE keyctr = ?");

        if ($stmt->execute([$keyctr])) {
            $pdo->commit();
            $log->userLog('Deleted a Version with ID: ' . $keyctr);
            $_SESSION['success'] = "Criteria version deleted successfully!";
        } else {
            $pdo->rollBack();
            $_SESSION['error'] = "Failed to delete criteria version.";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        logError($e);
        $_SESSION['error'] = "The criteria version could not be deleted.";
    }

    header('Location: index.php');
    exit();
} else {
    $_SESSION['error'] = "Invalid request!";
    header('Location: index.php');
    exit();
}
