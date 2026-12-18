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

        $stmt = $pdo->prepare("DELETE FROM maintenance_area_mininumreqs WHERE keyctr = ?");
        if ($stmt->execute([$keyctr]) && $stmt->rowCount() > 0) {
            $pdo->commit();
            $log->userLog('Deleted a Minimum Requirement with ID: ' . $keyctr);
            $_SESSION['success'] = "Minimum Requirement deleted successfully!";
        } else {
            $pdo->rollBack();
            $_SESSION['error'] = "Failed to delete: No matching record found.";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        logError($e);
        $_SESSION['error'] = "The minimum requirement could not be deleted.";
    }

    header("Location: index.php");
    exit;
}
