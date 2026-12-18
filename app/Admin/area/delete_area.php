<?php
include_once '../../../core/db/db.php';
include_once '../../api/audit_log.php';
require_once __DIR__ . '/../common/endpoint.php';
startPhpSession();

$log = new Audit_log($pdo);
endpointRequirePost();
endpointRequire($pdo, 'criteria_delete');

if (isset($_POST['keyctr'])) {
    $keyctr = $_POST['keyctr'];

    try {
        $pdo->beginTransaction();

        $stmt1 = $pdo->prepare("DELETE FROM maintenance_area_description WHERE keyctr = :keyctr");
        $stmt1->execute(['keyctr' => $keyctr]);

        $stmt2 = $pdo->prepare("DELETE FROM maintenance_area WHERE keyctr = :keyctr");
        $stmt2->execute(['keyctr' => $keyctr]);

        $pdo->commit();
        $log->userLog('Deleted an Area with id: ' . $keyctr);

        $_SESSION['success'] = "Area deleted successfully!";
    } catch (PDOException $e) {
        $pdo->rollBack();
        logError($e);
        $_SESSION['error'] = "The area could not be deleted.";
    }
} else {
    $_SESSION['error'] = "Invalid request!";
}

header('Location: index.php');
exit();
