<?php
require_once 'includes/config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? $_POST['username'] : '';
    $withdrawalId = isset($_POST['withdrawal_id']) ? $_POST['withdrawal_id'] : '';
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $popupMessage = trim($_POST['admin_message'] ?? '');

    if ($username && $withdrawalId && $action) {
        if ($action === 'hold') {
            $userData = getUserData($username);
            if ($userData && isset($userData['withdrawals'])) {
                foreach ($userData['withdrawals'] as &$w) {
                    if ($w['id'] === $withdrawalId) {
                        $w['status'] = 'pending';
                        if (!empty($popupMessage)) {
                            $w['admin_message'] = $popupMessage;
                        }
                        break;
                    }
                }
                saveUserData($username, $userData);

                if (!empty($popupMessage)) {
                    addUserNotification($username, 'Withdrawal Update',
                        'Your withdrawal request has been updated. Check your withdraw history for details.');
                }
            }
        } else {
            $status = ($action === 'approve') ? 'approved' : 'rejected';
            $amount = 0;

            $userData = getUserData($username);
            if ($userData && isset($userData['withdrawals'])) {
                foreach ($userData['withdrawals'] as &$w) {
                    if ($w['id'] === $withdrawalId) {
                        $w['status'] = $status;
                        $w['processed_at'] = date('Y-m-d H:i:s');
                        $amount = $w['amount'];
                        if (!empty($popupMessage)) {
                            $w['admin_message'] = $popupMessage;
                        }
                        if ($status === 'rejected') {
                            $userData['coins'] += $w['coins_used'];
                        }
                        break;
                    }
                }
                saveUserData($username, $userData);
            }

            if ($amount > 0) {
                $statusText = ($status === 'approved') ? 'approved' : 'rejected';
                addUserNotification($username, 'Withdrawal ' . ucfirst($statusText),
                    'Your withdrawal request of ' . $amount . ' has been ' . $statusText . '. Check your withdraw history for details.');
            }
        }
    }
}

header('Location: admin.php?tab=withdrawals&success=withdrawal_processed');
exit;
