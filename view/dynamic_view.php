<?php
include __DIR__."/../template/headerAuth.php";
include BASE_DIR."class/Gen.php";

$conn = new Conn();

$moduleID = $_GET['id'] ?? null;
if (!$moduleID) {
    header("Location: crud_list.php");
    exit();
}

// RBAC Check: Ensure user has a role that is mapped to this module
if (empty($_SESSION['ROLE_IDS'])) {
    $_SESSION['NOTIFYMESSAGE'] = ERR['ACCESS_DENIED'];
    $_SESSION['NOTIFYCLASS'] = $gen->notifyDangerClass;
    header("Location: " . BASE_URL . "index.php");
    exit();
}

$roleIds = $_SESSION['ROLE_IDS'];
$placeholders = implode(',', array_fill(0, count($roleIds), '?'));
$authCheck = $conn->SQLFetch("SELECT count(1) FROM role_modules WHERE module_id = ? AND role_id IN ($placeholders)", $moduleID . "~" . implode('~', $roleIds));

if ($authCheck == 0) {
    $_SESSION['NOTIFYMESSAGE'] = ERR['ACCESS_DENIED'];
    $_SESSION['NOTIFYCLASS'] = $gen->notifyDangerClass;
    header("Location: " . BASE_URL . "index.php");
    exit();
}

// Fetch Module Configuration
$module = $conn->SQLFetchRow("SELECT * FROM crud_modules WHERE id = ?", $moduleID);
if (!$module) {
    echo ERR['NOT_FOUND'];
    include __DIR__."/../template/footer.php";
    exit();
}

$configData = json_decode($module['config'], true);
$fields = $configData['fields'] ?? [];
$permissions = $configData['permissions'] ?? [];
$customActions = $configData['custom_actions'] ?? [];
$tableName = $module['table_name'];

$gen = new Gen();

// 1. Prepare Table Query
$colMetadata = $conn->getTableColumns($tableName);
$autoCols = [];
$actualColumns = [];
foreach ($colMetadata as $col) {
    $actualColumns[] = $col['Field'];
    if (isset($col['Extra']) && stripos($col['Extra'], 'auto_increment') !== false) {
        $autoCols[] = $col['Field'];
    } elseif (isset($col['Key']) && $col['Key'] == 'PRI' && stripos($col['Type'], 'int') !== false) {
        $autoCols[] = $col['Field'];
    }
}

$selectFields = array_keys(array_filter($fields, function($f) { return isset($f['show_table']); }));
// We need the primary key for actions, assuming 'id' if not selected
$queryFields = $selectFields;
if (in_array('id', $actualColumns) && !in_array('id', $selectFields)) {
    $queryFields = array_merge(['id'], $selectFields);
}

// 1.1 Build Joins and Select Columns
$selectCols = [];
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
    } else {
        $selectCols[] = "$tableName.$f";
    }
}

$selectSql = "SELECT " . implode(', ', $selectCols) . " FROM $tableName $joinsSql";
$gen->sql = $selectSql;
$gen->fields = [];
foreach ($selectFields as $sf) {
    // Check if label exists, else use column name
    $gen->fields[$sf] = $fields[$sf]['label'] ?? $sf;
}

$virtualColumns = $moduleConfig['virtual_columns'] ?? [];
foreach ($virtualColumns as $vc) {
    if (!empty($vc['label'])) {
        $gen->fields['v_'.md5($vc['label'])] = $vc['label'];
    }
}

$gen->formTitle = "Manage " . $module['module_name'];
$insertFields = array_filter(array_keys($fields), function($k) use ($autoCols) {
    return !in_array($k, $autoCols);
});

$gen->sql = "INSERT INTO $tableName (" . implode(', ', $insertFields) . ") VALUES (" . implode(', ', array_fill(0, count($insertFields), '?')) . ")";
$gen->param = implode('~', $insertFields);

// Map field types for Gen::form()
$isEditing = isset($_GET['edit']) && isset($permissions['allow_edit']);
$isAdding = isset($_GET['add']) && isset($permissions['allow_add']);

if ($isAdding || $isEditing) {
    $gen->fields = []; // Reset fields to avoid scalar leftovers from table headers
}

foreach ($fields as $key => $val) {
    if (in_array($key, $autoCols)) continue;
    
    if ($val['type'] == 'file') {
        $gen->formEnctype = "multipart/form-data";
    }

    $gen->fields[$key] = [
        "type" => $val['type'],
        "label" => $val['label'],
        "attributes" => []
    ];

    // Add validation rules from config
    if (!empty($val['validation'])) {
        $validation_str = $val['validation'];
        // Parse key='value' or standalone key
        preg_match_all('/(\w+)(?:=[\'"]([^\'"]*)[\'"]|)?/', $validation_str, $matches, PREG_SET_ORDER);
        foreach ($matches as $m) {
            $attr_name = $m[1];
            $attr_val = (isset($m[2]) && $m[2] !== "") ? $m[2] : $attr_name;
            $gen->fields[$key]['attributes'][$attr_name] = $attr_val;
        }
    }

    $options_def = $val['options'] ?? '';
    if (!empty($options_def)) {
        if ($val['type'] == 'select') {
            if (stripos($options_def, 'select') === 0) {
                // Execute SQL query for options
                $optData = $conn->SQLCursor($options_def);
                $optArr = [];
                if (is_array($optData)) {
                    foreach($optData as $row) {
                        $keys = array_keys($row);
                        if (count($keys) >= 2) {
                            $optArr[$row[$keys[0]]] = $row[$keys[1]];
                        } else {
                            $optArr[$row[$keys[0]]] = $row[$keys[0]];
                        }
                    }
                }
                $gen->fields[$key]['options'] = $optArr;
            } else {
                // CSV options
                $optArr = [];
                foreach(explode(',', $options_def) as $e) {
                    $e = trim($e);
                    $optArr[$e] = $e;
                }
                $gen->fields[$key]['options'] = $optArr;
            }
        } else {
            // Text defaults
            $def = $options_def;
            if ($def === '{USER}' || $def === '{UPDATE_USER}') $def = $_SESSION['USER'] ?? '';
            elseif ($def === '{DATE}' || $def === '{UPDATE_DATE}') $def = date('Y-m-d');
            elseif ($def === '{DATETIME}' || $def === '{UPDATE_DATETIME}') $def = date('Y-m-d H:i:s');
            
            if ($isAdding) {
                $gen->fields[$key]['attributes']['value'] = $def;
                if (stripos($options_def, '{UPDATE_') !== false || stripos($options_def, '{USER}') !== false || stripos($options_def, '{DATE}') !== false) {
                    $gen->fields[$key]['attributes']['readonly'] = 'readonly';
                }
            } elseif ($isEditing && stripos($options_def, '{UPDATE_') !== false) {
                // Force update value on edit
                $gen->fields[$key]['attributes']['value'] = $def;
                $gen->fields[$key]['attributes']['readonly'] = 'readonly';
            }
        }
    }
}

// Add Submit Button
if ($isAdding || $isEditing) {
    $gen->fields['actions'] = [
        "submit" => [
            "type" => "submit",
            "label" => "Save " . ($module['module_name'] ?? 'Record'),
            "class" => $gen->buttonPrimaryClass
        ]
    ];
}

echo "<div class='level'>";
echo "<div class='level-left'><h1 class='title'>{$module['module_name']}</h1></div>";
if (isset($permissions['allow_add']) && !$isEditing && !$isAdding) {
    echo "<div class='level-right'><a href='dynamic_view.php?id=$moduleID&add' class='" . $gen->buttonPrimaryClass . "'>Add New</a></div>";
}
echo "</div>";

if ($isAdding) {
    if (isset($_POST['submit'])) {
        foreach ($fields as $k => $v) {
            if ($v['type'] == 'password' && !empty($_POST[$k])) {
                $_POST[$k] = md5($_POST[$k]);
            }
        }
        foreach ($fields as $key => $val) {
            if ($val['type'] == 'file') {
                if (isset($_FILES[$key]) && $_FILES[$key]['error'] == UPLOAD_ERR_OK) {
                    $uploadDir = __DIR__ . "/../uploads/";
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $filename = time() . "_" . basename($_FILES[$key]['name']);
                    if (move_uploaded_file($_FILES[$key]['tmp_name'], $uploadDir . $filename)) {
                        $_POST[$key] = "uploads/" . $filename;
                    }
                }
            }
        }
    }
    echo $gen->form();
    echo "<div class='mt-4'><a href='dynamic_view.php?id=$moduleID' class='" . $gen->buttonLightClass . "'>Back to List</a></div>";
} elseif ($isEditing) {
    // 3. Prepare Form Config for Updating
    $editId = $_GET['edit'];
    
    // Fetch current data for the form
    $currentData = $conn->SQLFetchRow("SELECT * FROM $tableName WHERE id = ?", $editId);
    
    // Create the UPDATE query
    $updateFields = $insertFields; // Use the same filtered fields as insertion
    $setClause = implode(' = ?, ', $updateFields) . ' = ?';
    $gen->sql = "UPDATE $tableName SET $setClause WHERE id = ?";
    
    // The param string tells Gen.php which $_POST fields to map to the ? placeholders
    $gen->param = implode('~', $updateFields) . "~edit_id";

    // Add hidden field for the ID so it is submitted with the form
    $gen->fields['edit_id'] = [
        "type" => "text",
        "label" => "ID (Hidden)",
        "attributes" => ["value" => $editId, "readonly" => "readonly", "style" => "display:none;"]
    ];

    // Pre-populate the form attributes with current data
    foreach ($fields as $key => $val) {
        if (in_array($key, $autoCols)) continue;
        if (!isset($gen->fields[$key]['attributes']['readonly'])) {
            if (isset($currentData[$key])) {
                 $gen->fields[$key]['attributes']['value'] = $currentData[$key];
            }
        }
    }
    
    // File upload intercept for editing
    if (isset($_POST['submit'])) {
        foreach ($fields as $k => $v) {
            if ($v['type'] == 'password') {
                if (!empty($_POST[$k])) {
                    $_POST[$k] = md5($_POST[$k]);
                } else {
                    // Prevent overwriting with empty password on edit
                    $_POST[$k] = $currentData[$k] ?? '';
                }
            }
        }
        foreach ($fields as $key => $val) {
            if ($val['type'] == 'file') {
                if (isset($_FILES[$key]) && $_FILES[$key]['error'] == UPLOAD_ERR_OK) {
                    $uploadDir = __DIR__ . "/../uploads/";
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $filename = time() . "_" . basename($_FILES[$key]['name']);
                    if (move_uploaded_file($_FILES[$key]['tmp_name'], $uploadDir . $filename)) {
                        $_POST[$key] = "uploads/" . $filename;
                    }
                } else {
                    // Retain old file path if no new file is uploaded
                    $_POST[$key] = $currentData[$key] ?? '';
                }
            }
        }
    }
    
    $gen->formTitle = "Edit " . $module['module_name'];
    echo $gen->form();
    echo "<div class='mt-4'><a href='dynamic_view.php?id=$moduleID' class='" . $gen->buttonLightClass . "'>Cancel & Back to List</a></div>";

} else {
    // 1. Handle Pagination
    $pg = $_GET['pg'] ?? 1;
    $limit = $gen->limit;
    $offset = ($pg - 1) * $limit;

    // 2. Handle Search & Default Filter
    $srch = $_GET['srch'] ?? "";
    $defaultWhere = trim($module['default_where'] ?? '');
    $searchData = $gen->getSearchSql($srch);
    $sqlWhere = $searchData['where'];
    $srchParams = $searchData['params'];

    if (!empty($defaultWhere)) {
        if (!empty($sqlWhere)) {
            $sqlWhere = str_replace("WHERE", "WHERE ($defaultWhere) AND ", $sqlWhere);
        } else {
            $sqlWhere = " WHERE $defaultWhere ";
        }
    }

    // 3. Handle Sorting & Default Sort
    $sort = $_GET['sort'] ?? "";
    $order = $_GET['order'] ?? "ASC";
    $defaultSort = trim($module['default_sort'] ?? '');
    $sqlOrder = $gen->getSortSql($sort, $order);
    if (empty($sqlOrder) && !empty($defaultSort)) {
        $sqlOrder = " ORDER BY $defaultSort ";
    }

    // 4. Final Query Execution
    $finalSql = $selectSql . $sqlWhere . $sqlOrder . " LIMIT $limit OFFSET $offset";
    $tableData = $conn->SQLCursor($finalSql, $srchParams);
    if ($tableData === 0) $tableData = [];

    // 5. Total Count for Pagination
    $countSql = "SELECT count(1) FROM $tableName $joinsSql " . $sqlWhere;
    $totalCount = $conn->SQLFetch($countSql, $srchParams);

    // Render Search Form
    ?>
    <div class="<?= $gen->boxClass ?> is-light mt-4">
        <form method="GET" action="" class="<?= $gen->searchFormClass ?>">
            <?php foreach ($_GET as $key => $val): if ($key == 'srch' || $key == 'pg') continue; ?>
                <input type="hidden" name="<?= htmlspecialchars($key) ?>" value="<?= htmlspecialchars($val) ?>">
            <?php endforeach; ?>
            <div class="<?= $gen->searchControlClass ?>">
                <input class="<?= $gen->searchInputClass ?>" type="text" name="srch" placeholder="Search records..." value="<?= htmlspecialchars($srch) ?>">
            </div>
            <div class="<?= $gen->searchButtonControlClass ?>">
                <button class="<?= $gen->searchButtonClass ?>" type="submit">Search</button>
            </div>
            <?php if (!empty($srch)): ?>
                <div class="<?= $gen->searchButtonControlClass ?>">
                    <a href="dynamic_view.php?id=<?= $moduleID ?>" class="<?= $gen->clearButtonClass ?>">Clear</a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <div class="<?= $gen->tblContainerClass ?>">
        <table class="<?= $gen->tblClass ?>">
            <thead>
                <tr>
                    <?php 
                    $urlParams = $_GET;
                    unset($urlParams['sort'], $urlParams['order'], $urlParams['pg']);
                    $baseUrl = "dynamic_view.php?" . http_build_query($urlParams);

                    foreach ($gen->fields as $col => $caption): 
                        $newOrder = ($sort == $col && strtoupper($order) == 'ASC') ? 'desc' : 'asc';
                        $sortLink = $baseUrl . "&sort=$col&order=$newOrder";
                        $icon = "";
                        if ($sort == $col) {
                            $icon = strtoupper($order) == 'ASC' ? " <i class='fas fa-sort-up'></i>" : " <i class='fas fa-sort-down'></i>";
                        }
                    ?>
                        <th><a href="<?= $sortLink ?>" class="has-text-dark"><?= is_array($caption) ? $caption['label'] : $caption ?><?= $icon ?></a></th>
                    <?php endforeach; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tableData)): ?>
                    <tr><td colspan="<?= count($gen->fields) + 1 ?>" class="has-text-centered py-6">No records found.</td></tr>
                <?php else: ?>
                    <?php foreach ($tableData as $row): ?>
                        <tr>
                            <?php foreach ($selectFields as $sf): 
                                $val = $row[$sf . '_display'] ?? $row[$sf] ?? '';
                                $template = $fields[$sf]['display_override'] ?? '';
                                if (!empty($template)) {
                                    $val = $template;
                                    foreach ($row as $k => $v) $val = str_replace('{'.$k.'}', $v, $val);
                                    echo "<td>$val</td>";
                                } else {
                                    echo "<td>" . htmlspecialchars($val) . "</td>";
                                }
                            endforeach; ?>
                            
                            <?php foreach ($virtualColumns as $vc): 
                                $val = $vc['template'] ?? '';
                                foreach ($row as $k => $v) $val = str_replace('{'.$k.'}', (string)$v, (string)$val);
                                echo "<td>$val</td>";
                            endforeach; ?>

                            <td>
                                <div class="buttons">
                                    <?php if (isset($permissions['allow_edit']) && isset($row['id'])): ?>
                                        <a href="dynamic_view.php?id=<?= $moduleID ?>&edit=<?= $row['id'] ?>" class="<?= $gen->buttonClass ?> <?= $gen->buttonSmallClass ?> <?= $gen->buttonLinkClass ?> is-light">Edit</a>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($permissions['allow_delete']) && isset($row['id'])): ?>
                                        <a href="dynamic_view.php?id=<?= $moduleID ?>&delete=<?= $row['id'] ?>" class="<?= $gen->buttonClass ?> <?= $gen->buttonSmallClass ?> <?= $gen->buttonDangerClass ?> is-light" onclick="return confirm('Delete record?')">Del</a>
                                    <?php endif; ?>

                                    <?php foreach ($customActions as $action): 
                                        if (empty($action['label'])) continue;
                                        $trigger = $action['trigger'];
                                        foreach ($row as $col_name => $col_val) {
                                            $trigger = str_replace('{'.$col_name.'}', $col_val, $trigger);
                                        }
                                        if ($action['type'] == 'js'):
                                    ?>
                                        <button class="<?= $gen->buttonClass ?> <?= $gen->buttonSmallClass ?> <?= $gen->buttonInfoClass ?> is-light" onclick="<?= $trigger ?>"><?= $action['label'] ?></button>
                                    <?php else: ?>
                                        <a href="<?= $trigger ?>" class="<?= $gen->buttonClass ?> <?= $gen->buttonSmallClass ?> <?= $gen->buttonInfoClass ?> is-light"><?= $action['label'] ?></a>
                                    <?php endif; endforeach; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php
    // Pagination Controls
    if ($totalCount > $limit):
        $max_page = ceil($totalCount / $limit);
        ?>
        <nav class="<?= $gen->pageControlClass ?>" role="navigation" aria-label="pagination">
            <ul class="<?= $gen->pageListClass ?>">
                <?php 
                $pgParams = $_GET;
                unset($pgParams['pg']);
                $basePgUrl = "dynamic_view.php?" . http_build_query($pgParams);

                // Prev/First
                if ($pg > 1): ?>
                    <li><a class="<?= $gen->pageLinkClass ?>" href="<?= $basePgUrl ?>&pg=1">First</a></li>
                    <li><a class="<?= $gen->pageLinkClass ?>" href="<?= $basePgUrl ?>&pg=<?= $pg - 1 ?>">&laquo;</a></li>
                <?php endif;

                // Current & Neighborhood
                for ($i = max(1, $pg - 2); $i <= min($max_page, $pg + 2); $i++): ?>
                    <li><a class="<?= $i == $pg ? $gen->pageCurrentClass : $gen->pageLinkClass ?>" href="<?= $basePgUrl ?>&pg=<?= $i ?>"><?= $i ?></a></li>
                <?php endfor;

                // Next/Last
                if ($pg < $max_page): ?>
                    <li><a class="<?= $gen->pageLinkClass ?>" href="<?= $basePgUrl ?>&pg=<?= $pg + 1 ?>">&raquo;</a></li>
                    <li><a class="<?= $gen->pageLinkClass ?>" href="<?= $basePgUrl ?>&pg=<?= $max_page ?>">Last</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    <?php endif; ?>
    <?php
}

if (!empty($configData['custom_js'])) {
    echo "<script>" . $configData['custom_js'] . "\</script\>";
}
include __DIR__."/../template/footer.php";
?>
