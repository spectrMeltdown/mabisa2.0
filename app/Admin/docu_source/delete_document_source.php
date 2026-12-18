<?php
require_once '../../../core/db/db.php';
include_once '../../api/audit_log.php';
require_once __DIR__ . '/../common/endpoint.php';
$log = new Audit_log($pdo);
endpointRequirePost();
endpointRequire($pdo, 'criteria_delete');
startPhpSession();

$keyctr = $_POST['keyctr'];

try {
    $pdo->beginTransaction();

    $sql = "DELETE FROM maintenance_document_source WHERE keyctr = :keyctr";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['keyctr' => $keyctr]);

    $pdo->commit();
    $log->userLog('Deleted a Document Source with ID:' . $keyctr);
    $_SESSION['success'] = "Document Source deleted successfully!";
} catch (Exception $e) {
    $pdo->rollBack();
    logError($e);
    $_SESSION['error'] = "The document source could not be deleted.";
}

header('Location: index.php');
exit();
