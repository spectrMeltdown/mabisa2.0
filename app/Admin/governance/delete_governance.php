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

        $stmt = $pdo->prepare("DELETE FROM maintenance_governance WHERE keyctr = :keyctr");
        $stmt->execute(['keyctr' => $keyctr]);

        $pdo->commit();
        $log->userLog('Deleted a Governance Entry with ID: ' . $keyctr);
        $_SESSION['success'] = "Governance entry deleted successfully!";
        header('Location: index.php');
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        logError($e);
        $_SESSION['error'] = "The governance entry could not be deleted.";
        header('Location: index.php');
        exit();
    }
}
