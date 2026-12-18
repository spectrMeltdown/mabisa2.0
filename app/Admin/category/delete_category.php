<?php
include_once '../../../core/db/db.php';
include_once '../../api/audit_log.php';
require_once __DIR__ . '/../common/endpoint.php';
$log = new Audit_log($pdo);
endpointRequirePost();
endpointRequire($pdo, 'criteria_delete');
startPhpSession();

if (isset($_POST['code'])) {
    $code = $_POST['code'];

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("DELETE FROM maintenance_category WHERE code = ?");

        if ($stmt->execute([$code])) {

            $pdo->commit();
            $log->userLog('Deleted a Category with Code: ' . $code);
            $_SESSION['success'] = "Category deleted successfully!";
        } else {
            $pdo->rollBack();
            $_SESSION['error'] = "Failed to delete category.";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        logError($e);
        $_SESSION['error'] = "The category could not be deleted.";
    }


    header("Location: index.php");
    exit;
} else {
    $_SESSION['error'] = "Invalid request!";
    header("Location: index.php");
    exit;
}
