<?php
include __DIR__."/../template/headerAuth.php";
include BASE_DIR."class/Gen.php";

$conn = new Conn();
$gen = new Gen();


$editID = $_GET['id'] ?? null;
$moduleData = null;
if ($editID) {
    $moduleData = $conn->SQLFetchRow("SELECT * FROM crud_modules WHERE id = ?", $editID);
    if ($moduleData) {
        $tableName = $moduleData['table_name'];
        $moduleConfig = json_decode($moduleData['config'], true);
        $step = 2; // Jump straight to config
    }
}

$step = $_GET['step'] ?? ($step ?? 1);
$tableName = $_GET['table'] ?? ($tableName ?? "");

// Handle Step 3: Saving the Module
if (isset($_POST['save_module'])) {
    $module_name = $_POST['module_name'];
    $config = [
        'fields' => $_POST['fields'],
        'permissions' => $_POST['permissions'] ?? [],
        'custom_actions' => $_POST['custom_actions'] ?? [],
        'virtual_columns' => $_POST['virtual_columns'] ?? [],
        'custom_js' => $_POST['custom_js'] ?? '',
        'custom_php' => $_POST['custom_php'] ?? ''
    ];
    $default_where = $_POST['default_where'] ?? '';
    $default_sort = $_POST['default_sort'] ?? '';
    $config_json = json_encode($config);

    if ($editID) {
        $conn->ExecSQL("UPDATE crud_modules SET module_name = ?, table_name = ?, default_where = ?, default_sort = ?, config = ?, is_compiled = 0 WHERE id = ?", $module_name."~".$tableName."~".$default_where."~".$default_sort."~".$config_json."~".$editID);
        $_SESSION['NOTIFYMESSAGE'] = ERR['MODULE_UPDATED'];
    } else {
        $conn->ExecSQL("INSERT INTO crud_modules (module_name, table_name, default_where, default_sort, config) VALUES (?, ?, ?, ?, ?)", $module_name."~".$tableName."~".$default_where."~".$default_sort."~".$config_json);
        $newModuleID = $conn->SQLFetch("SELECT last_insert_id()");
        
        // Auto-assign Administrator role to new module
        $adminRole = $conn->SQLFetch("SELECT id FROM roles WHERE role_name = 'Administrator'");
        if ($adminRole) {
            $conn->ExecSQL("INSERT INTO role_modules (role_id, module_id) VALUES (?, ?)", "$adminRole~$newModuleID");
        }
        
        $_SESSION['NOTIFYMESSAGE'] = ERR['MODULE_CREATED'];
    }
    $_SESSION['NOTIFYCLASS'] = $gen->notifySuccessClass;
    header("Location: crud_list.php");
    exit();
}

?>

<div class="level">
    <div class="level-left"><h1 class="title">CRUD Builder Wizards</h1></div>
</div>

<?php if ($step == 1): ?>
    <!-- SELECT TABLE -->
    <div class="<?= $gen->boxClass ?>">
        <h2 class="subtitle">Step 1: Choose a database table</h2>
        <div class="buttons">
            <?php 
            $tables = $conn->getTables();
            foreach ($tables as $t):
                $t_name = $t[array_key_first($t)];
            ?>
                <a href="crud_builder.php?step=2&table=<?= $t_name ?>" class="button is-link is-light is-outlined"><?= $t_name ?></a>
            <?php endforeach; ?>
        </div>
    </div>

<?php elseif ($step == 2): ?>
    <!-- CONFIGURE FIELDS -->
    <div class="<?= $gen->boxClass ?>">
        <h2 class="subtitle">Step 2: Configure fields for table <strong><?= $tableName ?></strong></h2>
        <form method="POST">
            <div class="<?= $gen->fieldGroupClass ?>">
                <label class="<?= $gen->labelClass ?>">Module Public Name (Internal alias)</label>
                <div class="<?= $gen->fieldControlClass ?>"><input class="<?= $gen->fieldInputClass ?>" type="text" name="module_name" placeholder="User Management" value="<?= $moduleData['module_name'] ?? '' ?>" required></div>
            </div>

            <div class="columns">
                <div class="column">
                    <div class="<?= $gen->fieldGroupClass ?>">
                        <label class="<?= $gen->labelClass ?>">Default Filter (WHERE clause)</label>
                        <div class="<?= $gen->fieldControlClass ?>"><input class="<?= $gen->fieldInputClass ?>" type="text" name="default_where" placeholder="status='active' or product_id = {prod_id}" value="<?= htmlspecialchars($moduleData['default_where'] ?? '') ?>"></div>
                        <p class="help">Static filter or dynamic GET wildcards like <code>product_id = {prod_id}</code>. Session constants like <code>{USER}</code>, <code>{DATE}</code> are also supported.</p>
                    </div>
                </div>
                <div class="column">
                    <div class="<?= $gen->fieldGroupClass ?>">
                        <label class="<?= $gen->labelClass ?>">Default Sort (ORDER BY clause)</label>
                        <div class="<?= $gen->fieldControlClass ?>"><input class="<?= $gen->fieldInputClass ?>" type="text" name="default_sort" placeholder="id DESC" value="<?= $moduleData['default_sort'] ?? '' ?>"></div>
                    </div>
                </div>
            </div>

            <div class="<?= $gen->fieldGroupClass ?>">
                <label class="<?= $gen->labelClass ?>">Permissions</label>
                <div class="<?= $gen->fieldControlClass ?>">
                    <label class="<?= $gen->checkboxClass ?> mr-3"><input type="checkbox" name="permissions[allow_add]" <?= (!isset($moduleConfig) || isset($moduleConfig['permissions']['allow_add'])) ? 'checked' : '' ?>> Allow Add</label>
                    <label class="<?= $gen->checkboxClass ?> mr-3"><input type="checkbox" name="permissions[allow_edit]" <?= (!isset($moduleConfig) || isset($moduleConfig['permissions']['allow_edit'])) ? 'checked' : '' ?>> Allow Edit</label>
                    <label class="<?= $gen->checkboxClass ?>"><input type="checkbox" name="permissions[allow_delete]" <?= (!isset($moduleConfig) || isset($moduleConfig['permissions']['allow_delete'])) ? 'checked' : '' ?>> Allow Delete</label>
                </div>
            </div>

            <hr>
            <h3 class="subtitle is-5">Field Configuration</h3>
            <table class="<?= $gen->tblClass ?>">
                <thead>
                    <tr><th>Column</th><th>Display Label</th><th>Input Type</th><th>Default/Options</th><th>Validation Rules</th><th>Display Override</th><th>Join Table (Optional)</th><th>Join Key</th><th>Join Display Col</th><th>Show?</th></tr>
                </thead>
                <tbody>
                    <?php 
                    $columns = $conn->getTableColumns($tableName);
                    foreach ($columns as $c):
                        $cName = $c['Field'];
                        $fCfg = $moduleConfig['fields'][$cName] ?? null;
                    ?>
                        <tr>
                            <td>
                                <?= $cName ?>
                                <?php if (isset($c['Extra']) && stripos($c['Extra'], 'auto_increment') !== false): ?>
                                    <br><span class="tag is-info is-light is-small">Auto-Inc</span>
                                <?php elseif (isset($c['Key']) && $c['Key'] == 'PRI'): ?>
                                    <br><span class="tag is-info is-light is-small">Primary Key</span>
                                <?php endif; ?>
                            </td>
                            <td><input class="input is-small" type="text" name="fields[<?= $cName ?>][label]" value="<?= $fCfg['label'] ?? $cName ?>"></td>
                            <td>
                                <div class="select is-small">
                                    <select name="fields[<?= $cName ?>][type]">
                                        <?php 
                                        $types = ["text", "number", "email", "tel", "date", "password", "textarea", "select", "file"];
                                        foreach($types as $t): 
                                            $sel = (isset($fCfg['type']) && $fCfg['type'] == $t) ? 'selected' : '';
                                        ?>
                                            <option value="<?= $t ?>" <?= $sel ?>><?= ucfirst($t) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </td>
                            <td><input class="input is-small" type="text" name="fields[<?= $cName ?>][options]" value="<?= $fCfg['options'] ?? '' ?>" placeholder="e.g. {USER} or SELECT id, name FROM tbl WHERE cat_id={cat_id}" title="Default value, select CSV, or SQL query with dynamic {param} wildcards"></td>
                            <td><input class="input is-small" type="text" name="fields[<?= $cName ?>][validation]" value="<?= $fCfg['validation'] ?? '' ?>" placeholder="e.g. pattern='[0-9]{10}'" title="HTML5 validation attributes"></td>
                            <td><input class="input is-small" type="text" name="fields[<?= $cName ?>][display_override]" value="<?= $fCfg['display_override'] ?? '' ?>" placeholder="e.g. <a href='...'>{<?= $cName ?>}</a>" title="Custom dynamic values using curly braces {column_name}"></td>
                            <td><input class="input is-small" type="text" name="fields[<?= $cName ?>][join_table]" value="<?= $fCfg['join_table'] ?? '' ?>" placeholder="e.g. roles"></td>
                            <td><input class="input is-small" type="text" name="fields[<?= $cName ?>][join_key]" value="<?= $fCfg['join_key'] ?? '' ?>" placeholder="e.g. id"></td>
                            <td><input class="input is-small" type="text" name="fields[<?= $cName ?>][join_display]" value="<?= $fCfg['join_display'] ?? '' ?>" placeholder="e.g. role_name"></td>
                            <td><label class="checkbox"><input type="checkbox" name="fields[<?= $cName ?>][show_table]" <?= (!isset($fCfg) || isset($fCfg['show_table'])) ? 'checked' : '' ?>> Yes</label></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <hr>
            <h3 class="subtitle is-5">Virtual Columns (Additional Custom Columns)</h3>
            <p class="is-size-7 mb-2">Define columns that don't exist in the database. These are display-only.</p>
            <div id="virtual-columns-container">
                <?php 
                $vCols = $moduleConfig['virtual_columns'] ?? []; 
                foreach($vCols as $idx => $v):
                ?>
                <div class="<?= $gen->fieldGroupClass ?> is-grouped mt-2">
                    <div class="<?= $gen->fieldControlClass ?>" style="width: 150px;"><input class="<?= $gen->fieldInputClass ?> <?= $gen->buttonSmallClass ?>" type="text" name="virtual_columns[<?= $idx ?>][label]" value="<?= $v['label'] ?? '' ?>" placeholder="Column Label"></div>
                    <div class="<?= $gen->fieldControlClass ?> is-expanded"><input class="<?= $gen->fieldInputClass ?> <?= $gen->buttonSmallClass ?>" type="text" name="virtual_columns[<?= $idx ?>][template]" value="<?= $v['template'] ?? '' ?>" placeholder="Display Template (e.g., <a href='view.php?id={id}'>V</a>)"></div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="<?= $gen->buttonClass ?> <?= $gen->buttonSmallClass ?> <?= $gen->buttonInfoClass ?> is-light mt-2" onclick="addVirtualColumn()">+ Add Virtual Column</button>

            <hr>
            <h3 class="subtitle is-5">Custom Row Actions (Optional)</h3>
            <p class="is-size-7 mb-2">Actions can trigger JS (e.g., <code>alert('{id}')</code>) or point to PHP scripts (e.g., <code>process.php?id={id}&status={status}</code>). You can use any column name inside curly braces <code>{column_name}</code> as a placeholder.</p>
            <div id="custom-actions-container">
                <?php 
                $cActions = $moduleConfig['custom_actions'] ?? [[]]; 
                foreach($cActions as $idx => $act):
                ?>
                <div class="field is-grouped <?= $idx > 0 ? 'mt-2' : '' ?>">
                    <div class="control is-expanded"><input class="input is-small" type="text" name="custom_actions[<?= $idx ?>][label]" value="<?= $act['label'] ?? '' ?>" placeholder="Action Label (e.g., Print)"></div>
                    <div class="control is-expanded"><input class="input is-small" type="text" name="custom_actions[<?= $idx ?>][trigger]" value="<?= $act['trigger'] ?? '' ?>" placeholder="JS or URL (e.g., print.php?id={id})"></div>
                    <div class="control">
                        <div class="select is-small">
                            <select name="custom_actions[<?= $idx ?>][type]">
                                <option value="url" <?= (isset($act['type']) && $act['type'] == 'url') ? 'selected' : '' ?>>URL/Link</option>
                                <option value="js" <?= (isset($act['type']) && $act['type'] == 'js') ? 'selected' : '' ?>>JavaScript</option>
                            </select>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="<?= $gen->buttonClass ?> <?= $gen->buttonSmallClass ?> <?= $gen->buttonInfoClass ?> is-light mt-2" onclick="addCustomAction()">+ Add Another Action</button>

            <script>
            let actionCount = <?= count($cActions) ?>;
            function addCustomAction() {
                const container = document.getElementById('custom-actions-container');
                const div = document.createElement('div');
                div.className = '<?= $gen->fieldGroupClass ?> is-grouped mt-2';
                div.innerHTML = `
                    <div class=\"<?= $gen->fieldControlClass ?> is-expanded\"><input class=\"<?= $gen->fieldInputClass ?> <?= $gen->buttonSmallClass ?>\" type=\"text\" name=\"custom_actions[${actionCount}][label]\" placeholder=\"Label\"></div>
                    <div class=\"<?= $gen->fieldControlClass ?> is-expanded\"><input class=\"<?= $gen->fieldInputClass ?> <?= $gen->buttonSmallClass ?>\" type=\"text\" name=\"custom_actions[${actionCount}][trigger]\" placeholder=\"Trigger\"></div>
                    <div class=\"<?= $gen->fieldControlClass ?>\">
                        <div class=\"select <?= $gen->buttonSmallClass ?>\">
                            <select name=\"custom_actions[${actionCount}][type]\">
                                <option value=\"url\">URL/Link</option>
                                <option value=\"js\">JavaScript</option>
                            </select>
                        </div>
                    </div>
                `;
                container.appendChild(div);
                actionCount++;
            }

            let vColCount = <?= count($vCols ?? []) ?>;
            function addVirtualColumn() {
                const container = document.getElementById('virtual-columns-container');
                const div = document.createElement('div');
                div.className = '<?= $gen->fieldGroupClass ?> is-grouped mt-2';
                div.innerHTML = `
                    <div class=\"<?= $gen->fieldControlClass ?>\" style=\"width: 150px;\"><input class=\"<?= $gen->fieldInputClass ?> <?= $gen->buttonSmallClass ?>\" type=\"text\" name=\"virtual_columns[${vColCount}][label]\" placeholder=\"Label\"></div>
                    <div class=\"<?= $gen->fieldControlClass ?> is-expanded\"><input class=\"<?= $gen->fieldInputClass ?> <?= $gen->buttonSmallClass ?>\" type=\"text\" name=\"virtual_columns[${vColCount}][template]\" placeholder=\"Template (e.g. {id})\"></div>
                `;
                container.appendChild(div);
                vColCount++;
            }
            </script>

            <hr>
            <h3 class="subtitle is-5">Custom Module PHP</h3>
            <p class="is-size-7 mb-2">Write any module-specific PHP logic here. It will be executed on the server when the module view is rendered.</p>
            <textarea class="textarea is-family-code is-size-7" name="custom_php" rows="8" placeholder="// Custom server-side PHP logic (e.g. data processing, additional validations, hooks, custom HTML)&#10;// echo '<div class=&quot;notification is-info&quot;>Custom notice</div>';"><?= htmlspecialchars($moduleConfig['custom_php'] ?? '') ?></textarea>

            <hr>
            <h3 class="subtitle is-5">Custom Module JavaScript</h3>
            <p class="is-size-7 mb-2">Write any module-specific JS here. It will be injected before the closing <code>&lt;/body&gt;</code> tag.</p>
            <textarea class="textarea is-family-code is-size-7" name="custom_js" rows="8" placeholder="document.querySelector('[name=my_field]').addEventListener('change', (e) => { ... });"><?= htmlspecialchars($moduleConfig['custom_js'] ?? '') ?></textarea>

            <div class="buttons mt-6">
                <button type="submit" name="save_module" class="<?= $gen->buttonPrimaryClass ?> is-fullwidth"><?= $editID ? 'Update Module Definition' : 'Save and Generate CRUD Module' ?></button>
                <a href="<?= $editID ? 'crud_list.php' : 'crud_builder.php?step=1' ?>" class="<?= $gen->buttonClass ?> is-white is-fullwidth mt-2">Back</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php include __DIR__."/../template/footer.php"; ?>
