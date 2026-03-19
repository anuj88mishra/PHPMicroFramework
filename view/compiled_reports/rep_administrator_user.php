<?php
require_once __DIR__.'/../../template/headerAuth.php';
require_once BASE_DIR.'class/Gen.php';

$conn = new Conn();
$config = array (
  'custom_actions' => 
  array (
    0 => 
    array (
      'label' => 'Test',
      'trigger' => 'alert(\'Tuinya\'+{id});',
      'type' => 'js',
    ),
  ),
  'fields' => 
  array (
  ),
);
$rawQuery = 'SELECT * FROM users WHERE id = {id}';
$report_name = 'Administrator User';
$gen = new Gen();

// Replace placeholders in query with GET variables
foreach ($_GET as $key => $val) {
    $rawQuery = str_replace('{'.$key.'}', (string)$val, $rawQuery);
}

$srch = $_GET['srch'] ?? '';
$sort = $_GET['sort'] ?? '';
$order = $_GET['order'] ?? 'ASC';
$pg = $_GET['pg'] ?? 1;
$limit = $gen->limit;
$offset = ($pg - 1) * $limit;

// Wrapping current query for metadata discovery
$metaData = $conn->SQLCursor("SELECT * FROM ($rawQuery) AS subQuery LIMIT 0");
$discoveredFields = [];
if (is_array($metaData) && !empty($metaData)) {
    $discoveredFields = array_keys($metaData[0]);
} else {
    // Fallback: execute for 1 row if LIMIT 0 fails to give keys in some drivers
    $metaData = $conn->SQLCursor("SELECT * FROM ($rawQuery) AS subQuery LIMIT 1");
    if (is_array($metaData) && !empty($metaData)) $discoveredFields = array_keys($metaData[0]);
}

// Determine fields from query result if not configured
$fields = $config['fields'];
if (empty($fields)) {
    foreach ($discoveredFields as $col) {
        $fields[$col] = ucfirst(str_replace('_', ' ', $col));
    }
}
$gen->fields = $fields;

$searchData = $gen->getSearchSql($srch);
$sqlWhere = $searchData['where'];
$srchParams = $searchData['params'];

$sqlOrder = $gen->getSortSql($sort, $order);

$totalSql = "SELECT count(1) FROM ($rawQuery) AS countQuery " . $sqlWhere;
$totalCount = $conn->SQLFetch($totalSql, $srchParams);

$dataSql = "SELECT * FROM ($rawQuery) AS finalSub " . $sqlWhere . $sqlOrder . " LIMIT $limit OFFSET $offset";
$data = $conn->SQLCursor($dataSql, $srchParams);
if ($data === 0) $data = [];

echo "<div class='level'>";
echo "<div class='level-left'><h1 class='title'>" . htmlspecialchars($report_name) . "</h1></div>";
echo "<div class='level-right'><a href='../report_builder.php' class='" . $gen->buttonLightClass . "'>Back to Builder</a></div>";
echo "</div>";

?>
<div class='<?= $gen->boxClass ?> is-light mt-4'>
    <form method="GET" action="" class='<?= $gen->searchFormClass ?>'>
        <?php foreach ($_GET as $key => $val): if ($key == 'srch' || $key == 'pg') continue; ?>
            <input type="hidden" name="<?= htmlspecialchars($key) ?>" value="<?= htmlspecialchars($val) ?>">
        <?php endforeach; ?>
        <div class='<?= $gen->searchControlClass ?>'>
            <input class='<?= $gen->searchInputClass ?>' type="text" name="srch" placeholder="Search records..." value="<?= htmlspecialchars($srch) ?>">
        </div>
        <div class='<?= $gen->searchButtonControlClass ?>'>
            <button class='<?= $gen->searchButtonClass ?>' type="submit">Search</button>
        </div>
    </form>
</div>

<div class='<?= $gen->tblContainerClass ?>'>
    <table class='<?= $gen->tblClass ?>'>
        <thead>
            <tr>
                <?php 
                foreach ($fields as $col => $label): 
                    $newOrder = ($sort == $col && strtoupper($order) == 'ASC') ? 'desc' : 'asc';
                    $icon = ($sort == $col) ? (strtoupper($order) == 'ASC' ? " <i class='fas fa-sort-up'></i>" : " <i class='fas fa-sort-down'></i>") : "";
                    $sortUrl = basename(__FILE__) . '?' . http_build_query(array_merge($_GET, ['sort'=>$col, 'order'=>$newOrder, 'pg'=>1]));
                ?>
                    <th><a href="<?= $sortUrl ?>" class="has-text-dark"><?= $label ?><?= $icon ?></a></th>
                <?php endforeach; ?>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data)): ?>
                <tr><td colspan="<?= count($fields) + 1 ?>" class="has-text-centered py-6">No data found.</td></tr>
            <?php else: ?>
                <?php foreach ($data as $row): ?>
                    <tr>
                        <?php foreach ($fields as $col => $label): ?>
                            <td><?= htmlspecialchars($row[$col] ?? '') ?></td>
                        <?php endforeach; ?>
                        <td>
                            <div class="buttons">
                                <?php foreach ($config['custom_actions'] as $act): 
                                    if (empty($act['label'])) continue;
                                    $trigger = $act['trigger'];
                                    foreach ($row as $k => $v) $trigger = str_replace('{'.$k.'}', $v, $trigger);
                                    if ($act['type'] == 'js'): ?>
                                        <button class="<?= $gen->buttonClass ?> <?= $gen->buttonSmallClass ?> <?= $gen->buttonInfoClass ?> is-light" onclick="<?= htmlspecialchars($trigger) ?>"><?= $act['label'] ?></button>
                                    <?php else: ?>
                                        <a href="<?= htmlspecialchars($trigger) ?>" class="<?= $gen->buttonClass ?> <?= $gen->buttonSmallClass ?> <?= $gen->buttonInfoClass ?> is-light"><?= $act['label'] ?></a>
                                <?php endif; endforeach; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($totalCount > $limit): 
    $max_page = ceil($totalCount / $limit); ?>
    <nav class="<?= $gen->pageControlClass ?>">
        <ul class="<?= $gen->pageListClass ?>">
            <?php for ($i = max(1, $pg - 2); $i <= min($max_page, $pg + 2); $i++): 
                $pgUrl = basename(__FILE__) . '?' . http_build_query(array_merge($_GET, ['pg' => $i])); ?>
                <li><a class="<?= $gen->pageLinkClass ?> <?= $i == $pg ? 'is-current' : '' ?>" href="<?= $pgUrl ?>"><?= $i ?></a></li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>

<?php include __DIR__.'/../../template/footer.php'; ?>
