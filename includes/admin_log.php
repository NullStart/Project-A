<?php
/**
 * records administrator operations and their affected data.
 * stores previous and updated values for administrative auditing.
 */

require_once __DIR__ . '/admin.php';

/**
 * records an administrator operation using the current transaction.
 */
function logAdminAction($conn, $action, $target_type, $target_id,
                        $old_data = null, $new_data = null, $reason = null){

    $admin_id = getUserId();

    if (!$admin_id){
        throw new RuntimeException('Invalid administrator session.');
    }

    $old_json = $old_data === null
        ? null
        : json_encode($old_data, JSON_THROW_ON_ERROR);

    $new_json = $new_data === null
        ? null
        : json_encode($new_data, JSON_THROW_ON_ERROR);

    $sql = "INSERT INTO admin_logs (
                admin_id,
                action,
                target_type,
                target_id,
                old_data,
                new_data,
                reason
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt, "ississs",
        $admin_id,
        $action,
        $target_type,
        $target_id,
        $old_json,
        $new_json,
        $reason
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}