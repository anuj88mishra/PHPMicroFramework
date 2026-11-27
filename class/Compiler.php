<?php
require_once BASE_DIR . "class/Conn.php";

class Compiler {
    private $conn;

    public function __construct() {
        $this->conn = new Conn();
    }

    public function compile($moduleID) {
        $module = $this->conn->SQLFetchRow("SELECT * FROM crud_modules WHERE id = ?", $moduleID);
        if (!$module) {
            return ["status" => false, "message" => ERR['NOT_FOUND']];
        }

        $configData = json_decode($module['config'], true);
        $fields = $configData['fields'] ?? [];
        $permissions = $configData['permissions'] ?? [];
        $customActions = $configData['custom_actions'] ?? [];
        $tableName = $module['table_name'];
        $moduleName = $module['module_name'];
        $defaultWhere = trim($module['default_where'] ?? '');
        $defaultSort = trim($module['default_sort'] ?? '');

        $colMetadata = $this->conn->getTableColumns($tableName);
        $autoCols = [];
        foreach ($colMetadata as $col) {
            if (isset($col['Extra']) && stripos($col['Extra'], 'auto_increment') !== false) {
                $autoCols[] = $col['Field'];
            } elseif (isset($col['Key']) && $col['Key'] == 'PRI' && stripos($col['Type'], 'int') !== false) {
                $autoCols[] = $col['Field'];
            }
        }

        $actualColumns = array_column($colMetadata, 'Field');
        $selectFields = array_keys(array_filter($fields, function($f) { return isset($f['show_table']); }));
        $queryFields = $selectFields;
        if (in_array('id', $actualColumns) && !in_array('id', $selectFields)) {
            $queryFields = array_merge(['id'], $selectFields);
        }

        // Build Joins and Select Columns
        $selectCols = [];
        $searchCols = [];
        $joinsSql = "";
        foreach ($queryFields as $f) {
            if (isset($fields[$f]['join_table']) && !empty($fields[$f]['join_table']) && !empty($fields[$f]['join_display'])) {
                $jTable = $fields[$f]['join_table'];
                $jKey = $fields[$f]['join_key'] ?? 'id';
                $jDisplay = $fields[$f]['join_display'];
                $alias = $jTable . "_" . $f;
                $joinsSql .= " LEFT JOIN $jTable AS $alias ON $tableName.$f = $alias.$jKey ";
                $selectCols[] = "$tableName.$f";
                $selectCols[] = "$alias.$jDisplay AS {$f}_display";
                if (in_array($f, $selectFields) && ($fields[$f]['type'] ?? '') !== 'file') {
                    $searchCols[] = "$tableName.$f";
                    $searchCols[] = "$alias.$jDisplay";
                }
            } else {
                $selectCols[] = "$tableName.$f";
                if (in_array($f, $selectFields) && ($fields[$f]['type'] ?? '') !== 'file') {
                    $searchCols[] = "$tableName.$f";
                }
            }
        }
        $selectSql = "SELECT " . implode(', ', $selectCols) . " FROM $tableName $joinsSql";

        $filteredFields = array_filter(array_keys($fields), function($k) use ($autoCols) {
            return !in_array($k, $autoCols);
        });

        $insertSql = "INSERT INTO $tableName (" . implode(', ', $filteredFields) . ") VALUES (" . implode(', ', array_fill(0, count($filteredFields), '?')) . ")";
        $insertParam = implode('~', $filteredFields);

        $setClause = implode(' = ?, ', $filteredFields) . ' = ?';
        $updateSql = "";
        $updateParam = "";
        if (in_array('id', $actualColumns)) {
            $updateSql = "UPDATE $tableName SET $setClause WHERE id = ?";
            $updateParam = implode('~', $filteredFields) . "~edit_id";
        }

        $virtualColumns = $configData['virtual_columns'] ?? [];
        $varVirtualColumns = var_export($virtualColumns, true);

        $varAutoCols = var_export($autoCols, true);
        
        // Generate FORM HTML during compile-time
        $hasFileField = false;
        foreach ($fields as $key => $val) {
            if (!in_array($key, $autoCols) && ($val['type'] ?? '') === 'file') {
                $hasFileField = true;
                break;
            }
        }
        $formHtml = "<form method='POST'" . ($hasFileField ? " enctype='multipart/form-data'" : "") . ">";
        $formHtml .= "<div class='card mb-5'><div class='card-header'><p class='card-header-title'>Manage $moduleName</p></div><div class='card-content'>";
        
        foreach ($fields as $key => $val) {
            if (in_array($key, $autoCols)) continue;
            $type = $val['type'] ?? 'text';
            $label = $val['label'] ?? $key;
            
            $validationAttrs = "";
            if (!empty($val['validation'])) {
                $validation_str = $val['validation'];
                preg_match_all('/(\w+)(?:=[\'"]([^\'"]*)[\'"]|)?/', $validation_str, $matches, PREG_SET_ORDER);
                foreach ($matches as $m) {
                    $attr_name = $m[1];
                    $attr_val = (isset($m[2]) && $m[2] !== "") ? $m[2] : $attr_name;
                    $validationAttrs .= " " . htmlspecialchars($attr_name, ENT_QUOTES) . "='" . htmlspecialchars($attr_val, ENT_QUOTES) . "'";
                }
            }

            $formHtml .= "<div class='field'><label class='label'>$label</label><div class='control'>";
            if ($type == 'textarea') {
                $formHtml .= "<textarea class='textarea' name='$key'$validationAttrs><?= htmlspecialchars(\$currentData['$key'] ?? '') ?></textarea>";
            } elseif ($type == 'select') {
                $formHtml .= "<div class='select is-fullwidth'><select name='$key'$validationAttrs>";
                $options_def = $val['options'] ?? '';
                if (stripos($options_def, 'select') === 0) {
                    // Dynamic options need to be fetched at runtime in the generated file
                    $escapedSqlDef = addslashes($options_def);
                    $formHtml .= "<?php 
                        \$sqlOpt = \"$escapedSqlDef\";
                        foreach (\$_GET as \$gk => \$gv) {
                            if (is_scalar(\$gv)) \$sqlOpt = str_replace('{'.\$gk.'}', addslashes((string)\$gv), \$sqlOpt);
                        }
                        if (isset(\$_SESSION['USER'])) \$sqlOpt = str_replace(['{USER}', '{UPDATE_USER}'], addslashes((string)\$_SESSION['USER']), \$sqlOpt);
                        \$sqlOpt = str_replace(['{DATE}', '{UPDATE_DATE}'], date('Y-m-d'), \$sqlOpt);
                        \$sqlOpt = str_replace(['{DATETIME}', '{UPDATE_DATETIME}'], date('Y-m-d H:i:s'), \$sqlOpt);
                        \$sqlOpt = preg_replace(\"/'\\{[a-zA-Z0-9_\\-]+\\}'/\", \"''\", \$sqlOpt);
                        \$sqlOpt = preg_replace('/\\{[a-zA-Z0-9_\\-]+\\}/', \"''\", \$sqlOpt);

                        \$optData = \$conn->SQLCursor(\$sqlOpt);
                        if (\$optData) {
                            foreach (\$optData as \$row) {
                                \$keys = array_keys(\$row);
                                \$val = \$row[\$keys[0]];
                                \$lbl = \$row[\$keys[1]] ?? \$val;
                                \$sel = (isset(\$currentData['$key']) && (string)\$currentData['$key'] === (string)\$val) ? 'selected' : '';
                                echo \"<option value='\$val' \$sel>\$lbl</option>\";
                            }
                        }
                    ?>";
                } else {
                    foreach (explode(',', $options_def) as $opt) {
                        $opt = trim($opt);
                        if ($opt === '' && $options_def === '') continue;
                        if (str_contains($opt, ':')) {
                            list($optVal, $optLbl) = explode(':', $opt, 2);
                            $optVal = trim($optVal);
                            $optLbl = trim($optLbl);
                        } else {
                            $optVal = $opt;
                            $optLbl = $opt;
                        }
                        $formHtml .= "<option value='$optVal' <?= (isset(\$currentData['$key']) && (string)\$currentData['$key'] === '$optVal') ? 'selected' : '' ?>>$optLbl</option>";
                    }
                }
                $formHtml .= "</select></div>";
            } else {
                $formHtml .= "<input class='input' type='$type' name='$key' value='<?= htmlspecialchars(\$currentData['$key'] ?? '') ?>'$validationAttrs>";
            }
            $formHtml .= "</div></div>";
        }
        $formHtml .= "<div class='field is-grouped'><div class='control'><button type='submit' name='submit' class='button is-link'>Save $moduleName</button></div></div>";
        $formHtml .= "</div></div></form>";

        $generatedCode = "<?php
if (file_exists(__DIR__.'/../../template/headerAuth.php')) {
    require_once __DIR__.'/../../template/headerAuth.php';
} else {
    require_once __DIR__.'/../template/headerAuth.php';
}
require_once BASE_DIR.'class/Conn.php';

\$conn = new Conn();
\$moduleID = " . (int)$moduleID . ";
\$autoCols = $varAutoCols;
\$permissions = " . var_export($permissions, true) . ";
\$customActions = " . var_export($customActions, true) . ";
\$configData = " . var_export($configData, true) . ";
\$isEditing = isset(\$_GET['edit']) && isset(\$permissions['allow_edit']);
\$isAdding = isset(\$_GET['add']) && isset(\$permissions['allow_add']);

// RBAC Check
if (empty(\$_SESSION['ROLE_IDS'])) {
    \$_SESSION['NOTIFYMESSAGE'] = ERR['ACCESS_DENIED'];
    \$_SESSION['NOTIFYCLASS'] = 'notification is-danger';
    header(\"Location: \" . BASE_URL . \"index.php\");
    exit();
}
\$roleIds = \$_SESSION['ROLE_IDS'];
\$placeholders = implode(',', array_fill(0, count(\$roleIds), '?'));
\$authCheck = \$conn->SQLFetch(\"SELECT count(1) FROM role_modules WHERE module_id = ? AND role_id IN (\$placeholders)\", \$moduleID . \"~\" . implode('~', \$roleIds));

if (\$authCheck == 0) {
    \$_SESSION['NOTIFYMESSAGE'] = ERR['ACCESS_DENIED'];
    \$_SESSION['NOTIFYCLASS'] = 'notification is-danger';
    header(\"Location: \" . BASE_URL . \"index.php\");
    exit();
}

echo \"<div class='level'><div class='level-left'><h1 class='title'>$moduleName</h1></div>\";
if (isset(\$permissions['allow_add']) && !\$isEditing && !\$isAdding) {
    echo \"<div class='level-right'><a href='\" . basename(__FILE__) . \"?add' class='button is-primary'>Add New</a></div>\";
}
echo \"</div>\";

if (\$isAdding || \$isEditing) {
    \$backParams = \$_GET; unset(\$backParams['add'], \$backParams['edit'], \$backParams['delete']);
    \$backUrl = basename(__FILE__) . (!empty(\$backParams) ? '?' . http_build_query(\$backParams) : '');
    if (isset(\$_POST['submit'])) {
        // Handle MD5 for password fields
        foreach (" . var_export($fields, true) . " as \$k => \$v) {
            if ((\$v['type'] ?? '') == 'password' && !empty(\$_POST[\$k])) {
                \$_POST[\$k] = md5(\$_POST[\$k]);
            }
        }

        if (\$isAdding) {
            foreach (\$configData['fields'] ?? [] as \$fk => \$fv) {
                if ((\$fv['type'] ?? '') == 'file') {
                    \$_POST[\$fk] = '';
                    if (isset(\$_FILES[\$fk]) && \$_FILES[\$fk]['error'] == UPLOAD_ERR_OK) {
                        \$uploadDir = BASE_DIR . 'uploads/';
                        if (!is_dir(\$uploadDir)) mkdir(\$uploadDir, 0755, true);
                        \$filename = time() . '_' . basename(\$_FILES[\$fk]['name']);
                        if (move_uploaded_file(\$_FILES[\$fk]['tmp_name'], \$uploadDir . \$filename)) {
                            \$_POST[\$fk] = 'uploads/' . \$filename;
                        }
                    }
                }
            }
            \$sql = \"" . addslashes($insertSql) . "\";
            \$paramString = \"" . addslashes($insertParam) . "\";
            \$actualParams = [];
            foreach (explode('~', \$paramString) as \$p) \$actualParams[] = \$_POST[\$p] ?? '';
            \$res = \$conn->ExecSQL(\$sql, \$actualParams);
            if (\$res) {
                \$_SESSION['NOTIFYMESSAGE'] = ERR['SAVE_SUCCESS'];
                \$_SESSION['NOTIFYCLASS'] = 'notification is-success';
                if (class_exists('HtmlClass')) HtmlClass::redirect(\$backUrl);
                header('Location: ' . \$backUrl);
                exit();
            }
        } else {
            \$editId = \$_GET['edit'];
            \$currentData = \$conn->SQLFetchRow(\"SELECT * FROM $tableName WHERE id = ?\", \$editId);
            foreach (" . var_export($fields, true) . " as \$k => \$v) {
                if ((\$v['type'] ?? '') == 'password' && empty(\$_POST[\$k])) {
                    \$_POST[\$k] = \$currentData[\$k] ?? '';
                }
            }
            foreach (\$configData['fields'] ?? [] as \$fk => \$fv) {
                if ((\$fv['type'] ?? '') == 'file') {
                    if (isset(\$_FILES[\$fk]) && \$_FILES[\$fk]['error'] == UPLOAD_ERR_OK) {
                        \$uploadDir = BASE_DIR . 'uploads/';
                        if (!is_dir(\$uploadDir)) mkdir(\$uploadDir, 0755, true);
                        \$filename = time() . '_' . basename(\$_FILES[\$fk]['name']);
                        if (move_uploaded_file(\$_FILES[\$fk]['tmp_name'], \$uploadDir . \$filename)) {
                            \$_POST[\$fk] = 'uploads/' . \$filename;
                        }
                    } else {
                        \$_POST[\$fk] = \$currentData[\$fk] ?? '';
                    }
                }
            }
            \$sql = \"" . addslashes($updateSql) . "\";
            \$paramString = \"" . addslashes($updateParam) . "\";
            \$actualParams = [];
            foreach (explode('~', \$paramString) as \$p) {
                if (\$p == 'edit_id') \$actualParams[] = \$editId;
                else \$actualParams[] = \$_POST[\$p] ?? '';
            }
            \$res = \$conn->ExecSQL(\$sql, \$actualParams);
            if (\$res) {
                \$_SESSION['NOTIFYMESSAGE'] = ERR['UPDATE_SUCCESS'];
                \$_SESSION['NOTIFYCLASS'] = 'notification is-success';
                if (class_exists('HtmlClass')) HtmlClass::redirect(\$backUrl);
                header('Location: ' . \$backUrl);
                exit();
            }
        }
    }
    
    if (\$isEditing) {
        \$editId = \$_GET['edit'];
        \$currentData = \$conn->SQLFetchRow(\"SELECT * FROM $tableName WHERE id = ?\", \$editId);
    }
    ?>
    $formHtml
    <div class='mt-4'><a href='<?= htmlspecialchars(\$backUrl) ?>' class='button is-light'>Back to List</a></div>
    <?php
} else {
    // 1. Pagination & Search Logic
    \$pg = \$_GET['pg'] ?? 1; \$limit = 20; \$offset = (\$pg - 1) * \$limit;
    \$srch = \$_GET['srch'] ?? '';
    \$sqlWhere = ''; \$srchParams = [];
    if (\$srch) {
        \$searchCols = " . var_export($searchCols, true) . ";
        if (!empty(\$searchCols)) {
            \$sqlWhere = \" WHERE ( \";
            foreach (\$searchCols as \$idx => \$sc) {
                (\$idx == 0) ? '' : \$sqlWhere .= \" OR \";
                \$sqlWhere .= \"CAST(\$sc AS CHAR) LIKE ?\";
                \$srchParams[] = '%'.\$srch.'%';
            }
            \$sqlWhere .= \" ) \";
        }
    }
    
    \$selectSql = \"" . addslashes($selectSql) . "\";
    \$joinsSql = \"" . addslashes($joinsSql) . "\";
    \$defaultWhere = \"" . addslashes($defaultWhere) . "\";
    \$defaultSort = \"" . addslashes($defaultSort) . "\";

    if (\$defaultWhere) {
        foreach (\$_GET as \$k => \$v) {
            if (is_scalar(\$v)) {
                \$defaultWhere = str_replace('{'.\$k.'}', addslashes((string)\$v), \$defaultWhere);
            }
        }
        if (isset(\$_SESSION['USER'])) {
            \$defaultWhere = str_replace('{USER}', addslashes((string)\$_SESSION['USER']), \$defaultWhere);
        }
        \$defaultWhere = str_replace('{DATE}', date('Y-m-d'), \$defaultWhere);
        \$defaultWhere = str_replace('{DATETIME}', date('Y-m-d H:i:s'), \$defaultWhere);
        \$defaultWhere = preg_replace(\"/'\\{[a-zA-Z0-9_\\-]+\\}'/\", \"''\", \$defaultWhere);
        \$defaultWhere = preg_replace('/\\{[a-zA-Z0-9_\\-]+\\}/', \"''\", \$defaultWhere);

        if (\$sqlWhere) \$sqlWhere = str_replace(\"WHERE\", \"WHERE (\$defaultWhere) AND \", \$sqlWhere);
        else \$sqlWhere = \" WHERE \$defaultWhere \";
    }
    
    // Sort logic
    \$sort = \$_GET['sort'] ?? '';
    \$order = \$_GET['order'] ?? 'ASC';
    \$sqlOrder = '';
    if (\$sort) {
        \$cleanSort = preg_replace('/[^a-zA-Z0-9_.]/', '', \$sort);
        if (strpos(\$cleanSort, '.') === false) \$cleanSort = '$tableName.' . \$cleanSort;
        \$cleanOrder = strtoupper(\$order) === 'DESC' ? 'DESC' : 'ASC';
        \$sqlOrder = \" ORDER BY \$cleanSort \$cleanOrder \";
    } elseif (\$defaultSort) {
        \$sqlOrder = \" ORDER BY \$defaultSort \";
    }

    \$data = \$conn->SQLCursor(\$selectSql . \$sqlWhere . \$sqlOrder . \" LIMIT \$limit OFFSET \$offset\", implode('~', \$srchParams));
    \$totalCount = \$conn->SQLFetch(\"SELECT count(1) FROM $tableName \" . \$joinsSql . \$sqlWhere, implode('~', \$srchParams));

    ?>
    <div class='box is-light mt-4'><form method='GET' class='field has-addons'><div class='control is-expanded'><input class='input' type='text' name='srch' placeholder='Search...' value='<?= htmlspecialchars(\$srch) ?>'></div><div class='control'><button class='button is-info' type='submit'>Search</button></div></form></div>
    <div class='table-container'><table class='table is-fullwidth is-striped'><thead><tr>
        <?php foreach (" . var_export($selectFields, true) . " as \$sf) echo \"<th>\".ucfirst(\$sf).\"</th>\"; ?>
        <th>Actions</th></tr></thead><tbody>
        <?php 
        \$rootRel = file_exists(__DIR__ . '/../../template/headerAuth.php') ? '../../' : '../';
        if (\$data): foreach (\$data as \$row): ?>
            <tr>
                <?php foreach (" . var_export($selectFields, true) . " as \$sf): 
                    \$val = \$row[\$sf . '_display'] ?? \$row[\$sf] ?? '';
                    \$template = \$configData['fields'][\$sf]['display_override'] ?? '';
                    if (!empty(\$template)) {
                        \$val = \$template;
                        foreach (\$row as \$k => \$v) \$val = str_replace('{'.\$k.'}', (string)\$v, (string)\$val);
                        echo \"<td>\$val</td>\";
                    } elseif ((\$configData['fields'][\$sf]['type'] ?? '') === 'file' && !empty(\$val)) {
                        \$fileUrl = preg_match('#^(https?://|/)#i', \$val)
                            ? \$val
                            : \$rootRel . implode('/', array_map('rawurlencode', explode('/', ltrim(\$val, '/'))));
                        \$fileName = basename(\$val);
                        echo \"<td><a href=\\\"\" . htmlspecialchars(\$fileUrl, ENT_QUOTES) . \"\\\" target=\\\"_blank\\\" download=\\\"\" . htmlspecialchars(\$fileName, ENT_QUOTES) . \"\\\"><i class=\\\"fas fa-download mr-1\\\"></i>\" . htmlspecialchars(\$fileName) . \"</a></td>\";
                    } else {
                        echo \"<td>\" . htmlspecialchars(\$val) . \"</td>\";
                    }
                endforeach; ?>
                <td><div class='buttons'>
                    <?php if (isset(\$permissions['allow_edit'])): ?><a href='?edit=<?= \$row['id'] ?>' class='button is-small is-link is-light'>Edit</a><?php endif; ?>
                    <?php if (isset(\$permissions['allow_delete'])): ?><a href='?delete=<?= \$row['id'] ?>' class='button is-small is-danger is-light' onclick='return confirm(\"Del?\")'>Del</a><?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; else: echo \"<tr><td colspan='10'>No records.</td></tr>\"; endif; ?>
    </tbody></table></div>
    <?php
}

if (!empty(\$configData['custom_php'])) {
    \$customPhp = trim(\$configData['custom_php']);
    \$cleanPhp = preg_replace('/^<\\?(php)?/i', '', \$customPhp);
    \$cleanPhp = preg_replace('/\\?>$/', '', \$cleanPhp);
    try {
        eval(\$cleanPhp);
    } catch (\\Throwable \$e) {
        if (defined('DEBUG') && DEBUG) {
            echo \"<div class='notification is-danger'>Custom PHP Error: \" . htmlspecialchars(\$e->getMessage()) . \"</div>\";
        }
    }
}

if (!empty(\$configData['custom_js'])) echo \"<script>\" . \$configData['custom_js'] . \"</script>\";
require_once BASE_DIR.'template/footer.php';
";

        $filename = "fast_mod_" . $moduleID . ".php";
        $targetDir = BASE_DIR . "view/compiled_views/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
        
        if (file_put_contents($targetDir . $filename, $generatedCode)) {
            $this->conn->ExecSQL("UPDATE crud_modules SET is_compiled = 1, use_fast_page = 1 WHERE id = ?", $moduleID);
            return ["status" => true, "filename" => "compiled_views/" . $filename];
        } else {
            return ["status" => false, "message" => ERR['COMPILE_FAILED']];
        }
    }
}
