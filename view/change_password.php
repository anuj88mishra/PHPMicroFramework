<?php
include __DIR__ . "/../template/headerAuth.php";
include BASE_DIR . "class/Gen.php";

$conn = new Conn();
$gen = new Gen();

$userId = $_SESSION['USER_ID'] ?? null;
$userCd = $_SESSION['USER'] ?? null;

if (!$userId && $userCd) {
    $userId = $conn->SQLFetch("SELECT id FROM users WHERE usr_cd = ?", [$userCd]);
}

if (!$userId) {
    $_SESSION['NOTIFYMESSAGE'] = "User session invalid. Please log in again.";
    $_SESSION['NOTIFYCLASS'] = "notification is-danger";
    HtmlClass::redirect(BASE_URL . "login/index.php");
}

if (isset($_POST['change_password'])) {
    $currentPass = trim($_POST['current_password'] ?? '');
    $newPass = trim($_POST['new_password'] ?? '');
    $confirmPass = trim($_POST['confirm_password'] ?? '');

    // Validation
    if (empty($currentPass) || empty($newPass) || empty($confirmPass)) {
        $_SESSION['NOTIFYMESSAGE'] = "All password fields are required.";
        $_SESSION['NOTIFYCLASS'] = "notification is-danger";
        HtmlClass::redirect("change_password.php");
    }

    if (strlen($newPass) < 6) {
        $_SESSION['NOTIFYMESSAGE'] = "New password must be at least 6 characters long.";
        $_SESSION['NOTIFYCLASS'] = "notification is-danger";
        HtmlClass::redirect("change_password.php");
    }

    if ($newPass !== $confirmPass) {
        $_SESSION['NOTIFYMESSAGE'] = "New password and confirmation password do not match.";
        $_SESSION['NOTIFYCLASS'] = "notification is-danger";
        HtmlClass::redirect("change_password.php");
    }

    if ($currentPass === $newPass) {
        $_SESSION['NOTIFYMESSAGE'] = "New password cannot be the same as your current password.";
        $_SESSION['NOTIFYCLASS'] = "notification is-warning";
        HtmlClass::redirect("change_password.php");
    }

    // Verify current password against database
    $userRow = $conn->SQLFetchRow("SELECT id, usr_passwd FROM users WHERE id = ? AND usr_passwd = md5(?)", [$userId, $currentPass]);
    if (!$userRow) {
        $_SESSION['NOTIFYMESSAGE'] = "Current password is incorrect.";
        $_SESSION['NOTIFYCLASS'] = "notification is-danger";
        HtmlClass::redirect("change_password.php");
    }

    // Update password
    $res = $conn->ExecSQL("UPDATE users SET usr_passwd = md5(?) WHERE id = ?", [$newPass, $userId]);
    if ($res) {
        $_SESSION['NOTIFYMESSAGE'] = "Your password has been changed successfully!";
        $_SESSION['NOTIFYCLASS'] = "notification is-success";
        HtmlClass::redirect("change_password.php");
    } else {
        $_SESSION['NOTIFYMESSAGE'] = "Failed to update password. Please try again.";
        $_SESSION['NOTIFYCLASS'] = "notification is-danger";
        HtmlClass::redirect("change_password.php");
    }
}
?>

<div class="columns is-centered mt-4">
    <div class="column is-6">
        <div class="card">
            <header class="card-header">
                <p class="card-header-title">
                    <i class="fas fa-key mr-2 has-text-primary"></i> Change Password
                </p>
            </header>
            <div class="card-content">
                <div class="notification is-light mb-4">
                    <p class="is-size-7">Logged in as: <strong><?= htmlspecialchars($_SESSION['USER_NAME'] ?? $_SESSION['USER']) ?></strong> (<code><?= htmlspecialchars($_SESSION['USER']) ?></code>)</p>
                </div>

                <form method="POST" action="change_password.php">
                    <div class="field">
                        <label class="label">Current Password *</label>
                        <div class="control has-icons-left">
                            <input class="input" type="password" name="current_password" id="current_password" required placeholder="Enter your current password">
                            <span class="icon is-small is-left">
                                <i class="fas fa-lock"></i>
                            </span>
                        </div>
                    </div>

                    <div class="field">
                        <label class="label">New Password *</label>
                        <div class="control has-icons-left">
                            <input class="input" type="password" name="new_password" id="new_password" required minlength="6" placeholder="Enter new password (min. 6 characters)">
                            <span class="icon is-small is-left">
                                <i class="fas fa-key"></i>
                            </span>
                        </div>
                        <p class="help">Password must be at least 6 characters long.</p>
                    </div>

                    <div class="field">
                        <label class="label">Confirm New Password *</label>
                        <div class="control has-icons-left">
                            <input class="input" type="password" name="confirm_password" id="confirm_password" required minlength="6" placeholder="Re-enter new password">
                            <span class="icon is-small is-left">
                                <i class="fas fa-check-circle"></i>
                            </span>
                        </div>
                    </div>

                    <div class="field mb-5">
                        <div class="control">
                            <button type="button" class="button is-small is-ghost p-0" onclick="togglePasswordVisibility()">
                                <i class="fas fa-eye mr-1" id="toggleIcon"></i> <span id="toggleText">Show Passwords</span>
                            </button>
                        </div>
                    </div>

                    <div class="buttons">
                        <button type="submit" name="change_password" class="button is-primary is-medium is-fullwidth">
                            <i class="fas fa-save mr-2"></i> Update Password
                        </button>
                        <a href="<?= BASE_URL ?>index.php" class="button is-light is-fullwidth mt-2">
                            Cancel & Return to Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function togglePasswordVisibility() {
    const fields = ['current_password', 'new_password', 'confirm_password'];
    const icon = document.getElementById('toggleIcon');
    const text = document.getElementById('toggleText');
    const isPassword = document.getElementById(fields[0]).type === 'password';

    fields.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.type = isPassword ? 'text' : 'password';
    });

    if (isPassword) {
        icon.className = 'fas fa-eye-slash mr-1';
        text.innerText = 'Hide Passwords';
    } else {
        icon.className = 'fas fa-eye mr-1';
        text.innerText = 'Show Passwords';
    }
}
</script>

<?php include __DIR__ . "/../template/footer.php"; ?>
