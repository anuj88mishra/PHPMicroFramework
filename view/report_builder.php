<?php
include __DIR__."/../template/headerAuth.php";
include BASE_DIR."class/Gen.php";

$conn = new Conn();
$gen = new Gen();

// Handle deletion
if (isset($_GET['delete'])) {
    $report = $conn->SQLFetchRow("SELECT report_name FROM reports WHERE id = ?", $_GET['delete']);
    if ($report) {
        $baseName = preg_replace('/[^a-z0-9_\-]/i', '_', strtolower($report['report_name'])) . ".php";
        @unlink(BASE_DIR . "view/reports/" . $baseName);
        @unlink(BASE_DIR . "view/compiled_reports/rep_" . $baseName);
        $conn->ExecSQL("DELETE FROM reports WHERE id = ?", $_GET['delete']);
        $_SESSION['NOTIFYMESSAGE'] = "Report Deleted";
        $_SESSION['NOTIFYCLASS'] = $gen->notifyWarningClass;
    }
    header("Location: report_builder.php");
    exit();
}

$editID = $_GET['id'] ?? null;
$reportData = null;
if ($editID) {
    $reportData = $conn->SQLFetchRow("SELECT * FROM reports WHERE id = ?", $editID);
    if ($reportData) {
        $reportConfig = json_decode($reportData['config'], true);
    }
}

if (isset($_POST['save_report']) || isset($_GET['compile'])) {
    if (isset($_GET['compile'])) {
        $r_id = $_GET['compile'];
        $reportData = $conn->SQLFetchRow("SELECT * FROM reports WHERE id = ?", $r_id);
        if (!$reportData) exit("Report not found");
        $report_name = $reportData['report_name'];
        $query = $reportData['report_query'];
        $config = json_decode($reportData['config'], true);
        $isCompiling = true;
    } else {
        $report_name = $_POST['report_name'];
        $query = $_POST['report_query'];
        $config = [
            'custom_actions' => $_POST['custom_actions'] ?? [],
            'fields' => $_POST['fields'] ?? []
        ];
        $isCompiling = false;
        $config_json = json_encode($config);
        $conn->ExecSQL("INSERT INTO reports (report_name, report_query, config) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE report_query = VALUES(report_query), config = VALUES(config)", $report_name."~".$query."~".$config_json);
    }
    
    $baseName = preg_replace('/[^a-z0-9_\-]/i', '_', strtolower($report_name)) . ".php";
    
    if ($isCompiling) {
        // FAST COMPILED VERSION
        $filename = "rep_" . $baseName;
        $targetDir = BASE_DIR . "view/compiled_reports/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
        
        // Preparation of the static code
        $varConfig = var_export($config, true);
        $varQuery = var_export($query, true);
        $varName = var_export($report_name, true);
        
        $generatedCode = "<?php
require_once __DIR__.'/../../template/headerAuth.php';
require_once BASE_DIR.'class/Conn.php';
\$conn = new Conn();
\$config = $varConfig;
\$rawQuery = $varQuery;
\$report_name = $varName;

foreach (\$_GET as \$k => \$v) \$rawQuery = str_replace('{'.\$k.'}', (string)\$v, \$rawQuery);
\$rawQuery = preg_replace('/\{[a-zA-Z0-9_\-]+\}/', '', \$rawQuery); // Strip unreplaced placeholders
\$pg = \$_GET['pg'] ?? 1; \$limit = 20; \$offset = (\$pg - 1) * \$limit;
\$data = \$conn->SQLCursor(\"SELECT * FROM (\$rawQuery) AS sub LIMIT \$limit OFFSET \$offset\");
\$total = \$conn->SQLFetch(\"SELECT count(1) FROM (\$rawQuery) AS c\");

echo \"<div class='level'><div class='level-left'><h1 class='title'>\$report_name (Fast)</h1></div><div class='level-right'><a href='../report_builder.php' class='button is-light'>Back</a></div></div>\";
echo \"<div class='table-container'><table class='table is-fullwidth is-striped'><thead><tr>\";
\$fields = \$config['fields'] ?? [];
if (empty(\$fields) && !empty(\$data)) foreach (array_keys(\$data[0]) as \$k) \$fields[\$k] = ucfirst(\$k);
foreach (\$fields as \$k => \$label) echo \"<th>\$label</th>\";
echo \"<th>Actions</th></tr></thead><tbody>\";
if (\$data) {
    foreach (\$data as \$row) {
        echo \"<tr>\";
        foreach (\$fields as \$k => \$label) echo \"<td>\" . htmlspecialchars(\$row[\$k] ?? '') . \"</td>\";
        echo \"<td><div class='buttons'>\";
        foreach (\$config['custom_actions'] ?? [] as \$act) {
            \$trig = (string)(\$act['trigger'] ?? ''); foreach (\$row as \$rk => \$rv) \$trig = str_replace('{'.\$rk.'}', (string)(\$rv ?? ''), \$trig);
            echo \"<a href='\$trig' class='button is-small is-info is-light'>\$act[label]</a>\";
        }
        echo \"</div></td></tr>\";
    }
} else echo \"<tr><td colspan='20'>No data found.</td></tr>\";
echo \"</tbody></table></div>\";
require_once BASE_DIR.'template/footer.php';";
        file_put_contents($targetDir . $filename, $generatedCode);
        $conn->ExecSQL("UPDATE reports SET is_compiled = 1 WHERE report_name = ?", $report_name);
        $_SESSION['NOTIFYMESSAGE'] = "Report Compiled Successfully!";
    } else {
        // DYNAMIC VERSION
        $filename = $baseName;
        $targetDir = BASE_DIR . "view/reports/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
        
        $varConfig = var_export($config, true);
        $varQuery = var_export($query, true);
        $varName = var_export($report_name, true);
        
        $generatedCode = "<?php
require_once __DIR__.'/../../template/headerAuth.php';
require_once BASE_DIR.'class/Gen.php';
\$conn = new Conn(); \$gen = new Gen();
\$config = $varConfig; \$rawQuery = $varQuery; \$report_name = $varName;

foreach (\$_GET as \$k => \$v) \$rawQuery = str_replace('{'.\$k.'}', (string)\$v, \$rawQuery);
\$rawQuery = preg_replace('/\{[a-zA-Z0-9_\-]+\}/', '', \$rawQuery); // Strip unreplaced placeholders
\$srch = \$_GET['srch'] ?? ''; \$pg = \$_GET['pg'] ?? 1; \$limit = \$gen->limit; \$offset = (\$pg-1)*\$limit;
\$gen->fields = \$config['fields'];
if (empty(\$gen->fields)) {
    \$md = \$conn->SQLCursor(\"SELECT * FROM (\$rawQuery) AS s LIMIT 1\");
    if (\$md) foreach (array_keys(\$md[0]) as \$col) \$gen->fields[\$col] = ucfirst(\$col);
}
\$searchData = \$gen->getSearchSql(\$srch);
\$data = \$conn->SQLCursor(\"SELECT * FROM (\$rawQuery) AS f \" . \$searchData['where'] . \" LIMIT \$limit OFFSET \$offset\", \$searchData['params']);
\$total = \$conn->SQLFetch(\"SELECT count(1) FROM (\$rawQuery) AS c \" . \$searchData['where'], \$searchData['params']);

echo \"<div class='level'><div class='level-left'><h1 class='title'>\$report_name (Dynamic)</h1></div><div class='level-right'><a href='../report_builder.php' class='button is-light'>Back</a></div></div>\";
?>
<div class='box is-light'><form method='GET' class='field has-addons'><div class='control is-expanded'><input class='input' type='text' name='srch' value='<?= htmlspecialchars(\$srch) ?>' placeholder='Search...'></div><div class='control'><button class='button is-info' type='submit'>Go</button></div></form></div>
<div class='table-container'><table class='table is-fullwidth is-striped'><thead><tr>
<?php foreach (\$gen->fields as \$k => \$l) echo \"<th>\$l</th>\"; ?>
<th>Actions</th></tr></thead><tbody>
<?php if (\$data): foreach (\$data as \$row): ?>
<tr><?php foreach (\$gen->fields as \$k => \$l) echo \"<td>\".htmlspecialchars(\$row[\$k]??'').\"</td>\"; ?>
<td><div class='buttons'>
<?php foreach (\$config['custom_actions'] ?? [] as \$act): \$t = (string)(\$act['trigger'] ?? ''); foreach (\$row as \$rk => \$rv) \$t = str_replace('{'.\$rk.'}', (string)(\$rv ?? ''), \$t); ?>
<a href='<?= \$t ?>' class='button is-small is-info is-light'><?= \$act['label'] ?></a>
<?php endforeach; ?></div></td></tr>
<?php endforeach; else: echo \"<tr><td colspan='20'>No data</td></tr>\"; endif; ?>
</tbody></table></div>
<?php require_once BASE_DIR.'template/footer.php'; ?>";
        file_put_contents($targetDir . $filename, $generatedCode);
        $_SESSION['NOTIFYMESSAGE'] = "Dynamic Report Generated!";
    }
    
    $_SESSION['NOTIFYCLASS'] = "notification is-success";
    header("Location: report_builder.php");
    exit();
}

?>

<div class="level">
    <div class="level-left"><h1 class="title">Report Builder</h1></div>
    <?php if ($editID): ?>
        <div class="level-right"><a href="report_builder.php" class="<?= $gen->buttonClass ?> is-light">Create New Report</a></div>
    <?php endif; ?>
</div>

<div class="<?= $gen->boxClass ?>">
    <form method="POST">
        <div class="<?= $gen->fieldGroupClass ?>">
            <label class="<?= $gen->labelClass ?>">Report Name</label>
            <div class="<?= $gen->fieldControlClass ?>">
                <input class="<?= $gen->fieldInputClass ?>" type="text" name="report_name" placeholder="Sales Analysis" value="<?= $reportData['report_name'] ?? '' ?>" required <?= $editID ? 'readonly' : '' ?>>
                <?php if ($editID): ?><p class="help">Report name cannot be changed once created.</p><?php endif; ?>
            </div>
        </div>

        <div class="<?= $gen->fieldGroupClass ?>">
            <label class="<?= $gen->labelClass ?>">SQL Query</label>
            <p class="is-size-7 mb-2">You can use <code>{GET_VAR}</code> to inject parameters from the URL. Example: <code>SELECT * FROM users WHERE role_id = {rid}</code></p>
            <div class="<?= $gen->fieldControlClass ?>">
                <textarea class="textarea" name="report_query" rows="5" placeholder="SELECT u.name, r.role_name FROM users u JOIN roles r ON u.role_id = r.id" required="<?= $reportData['report_query'] ?? '' ?>"><?= $reportData['report_query'] ?? '' ?></textarea>
            </div>
        </div>

        <h3 class="subtitle is-6 mt-4">Custom Row Actions</h3>
        <div id="custom-actions-container">
            <?php 
            $actions = $reportConfig['custom_actions'] ?? [[]];
            foreach($actions as $idx => $act):
            ?>
            <div class="<?= $gen->fieldGroupClass ?> is-grouped <?= $idx > 0 ? 'mt-2' : '' ?>">
                <div class="<?= $gen->fieldControlClass ?> is-expanded"><input class="<?= $gen->fieldInputClass ?> is-small" type="text" name="custom_actions[<?= $idx ?>][label]" value="<?= $act['label'] ?? '' ?>" placeholder="Action Label"></div>
                <div class="<?= $gen->fieldControlClass ?> is-expanded"><input class="<?= $gen->fieldInputClass ?> is-small" type="text" name="custom_actions[<?= $idx ?>][trigger]" value="<?= $act['trigger'] ?? '' ?>" placeholder="URL or JS (e.g. details.php?id={id})"></div>
                <div class="<?= $gen->fieldControlClass ?>">
                    <div class="select is-small">
                        <select name="custom_actions[<?= $idx ?>][type]">
                            <option value="url" <?= (isset($act['type']) && $act['type'] == 'url') ? 'selected' : '' ?>>URL</option>
                            <option value="js" <?= (isset($act['type']) && $act['type'] == 'js') ? 'selected' : '' ?>>JavaScript</option>
                        </select>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="<?= $gen->buttonClass ?> is-small is-info is-light mt-2" onclick="addCustomAction()">+ Add Action</button>

        <div class="buttons mt-6">
            <button type="submit" name="save_report" class="<?= $gen->buttonPrimaryClass ?> is-fullwidth"><?= $editID ? 'Update Report' : 'Generate Report File' ?></button>
        </div>
    </form>
</div>

<script>
let actionCount = <?= count($actions) ?>;
function addCustomAction() {
    const container = document.getElementById('custom-actions-container');
    const div = document.createElement('div');
    div.className = '<?= $gen->fieldGroupClass ?> is-grouped mt-2';
    div.innerHTML = `
        <div class="<?= $gen->fieldControlClass ?> is-expanded"><input class="<?= $gen->fieldInputClass ?> is-small" type="text" name="custom_actions[${actionCount}][label]" placeholder="Action Label"></div>
        <div class="<?= $gen->fieldControlClass ?> is-expanded"><input class="<?= $gen->fieldInputClass ?> is-small" type="text" name="custom_actions[${actionCount}][trigger]" placeholder="URL or JS"></div>
        <div class="<?= $gen->fieldControlClass ?>">
            <div class="select is-small">
                <select name="custom_actions[${actionCount}][type]">
                    <option value="url">URL</option>
                    <option value="js">JavaScript</option>
                </select>
            </div>
        </div>
    `;
    container.appendChild(div);
    actionCount++;
}
</script>

<hr>
<h3 class="subtitle">Generated Reports</h3>
<div class="columns is-multiline">
    <?php 
    $reports = $conn->SQLCursor("SELECT * FROM reports ORDER BY created_at DESC");
    if ($reports):
        foreach ($reports as $r):
            $baseName = preg_replace('/[^a-z0-9_\-]/i', '_', strtolower($r['report_name'])) . ".php";
    ?>
    <div class="column is-4">
        <div class="card">
            <div class="card-content">
                <p class="title is-5"><?= htmlspecialchars($r['report_name']) ?></p>
                <div class="buttons mt-4">
                    <a href="reports/<?= $baseName ?>" class="button is-small is-link">View (Dynamic)</a>
                    <?php if ($r['is_compiled']): ?>
                        <a href="compiled_reports/rep_<?= $baseName ?>" class="button is-small is-success">View (Fast)</a>
                    <?php else: ?>
                        <a href="report_builder.php?compile=<?= $r['id'] ?>" class="button is-small is-primary is-light">Compile</a>
                    <?php endif; ?>
                    <a href="report_builder.php?id=<?= $r['id'] ?>" class="button is-small is-warning is-light">Edit</a>
                    <a href="report_builder.php?delete=<?= $r['id'] ?>" class="button is-small is-danger is-light" onclick="return confirm('Ensure you want to delete this report?')">Delete</a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; else: ?>
    <div class="column is-12"><p class="notification is-light">No reports created yet.</p></div>
    <?php endif; ?>
</div>

<?php include __DIR__."/../template/footer.php"; ?>
