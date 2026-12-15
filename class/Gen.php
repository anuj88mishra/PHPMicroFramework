<?php
require_once BASE_DIR."class/Conn.php";
class Gen extends HtmlClass{
    protected $conn;
    public $sql;
    public $param;
    public $fields;
    public $tblId;
    public $html;
    /* List specific attributes */
    public $limit;
    public $offset;
    public $withSrch;
    public $sortBy;
    public $sortOrder;

    public $tableName;
    public $searchColumns;
    public $sortColumnMap;

    public $formTitle;
    public $formEnctype;
    public $ret;
    
    public function __construct() {
        parent::__construct();
        $this->conn = new Conn();
        $this->sql = "";
        $this->param = "";
        $this->fields = [];
        $this->tblId = "";
        $this->html = "";
        
        $this->limit = 20;
        $this->offset = 0;
        $this->withSrch = 1;
        $this->sortBy = "";
        $this->sortOrder = "ASC";
        $this->tableName = "";
        $this->searchColumns = [];
        $this->sortColumnMap = [];
        $this->formTitle = "Add/ Edit";
        $this->formEnctype = "";
        $this->ret = null;
    }
    public function __destruct() {
        parent::__destruct();
        $this->conn = null;
        $this->sql = null;
        $this->param = null;
        $this->fields = null;
        $this->tblId = null;
        $this->html = null;
        
        $this->limit = null;
        $this->offset = null;
        $this->withSrch = null;
        $this->formTitle = null;
        $this->formEnctype = null;
        $this->ret = null;
    }
    public function preTran() { 
        /* provision for overriding */ 
    }
    public function postTran() { 
        /* provision for overriding */ 
    }
    public function preNotify() { 
        /* provision for overriding */ 
    }
    public function view() {
        if (empty($this->sql) || empty($this->param) || empty($this->fields)) {
            return $this->html . ERR['PARAMERR']; 
        }
        $tblData = $this->conn->SQLFetchRow($this->sql, $this->param);
        if($tblData === 0) { 
            return $this->html . "<br />" . ERR['SQLERR'];
        }
        if (empty($tblData)) {
            return $this->html . "<br />" . ERR['NOT_FOUND'];
        }
        $this->html .= "<div class='".$this->divClass."'>";
        $this->html .= "<table class='$this->tblClass' id='$this->tblId'><tbody>";
        foreach ($this->fields as $col => $caption) {
            $this->html .= "<tr><th>$caption</th><td>$tblData[$col]</td></tr>";
        }
        $this->html .= "</tbody></table>";
        $this->html .= "</div>";
        return $this->html;
    }
    public function table() {
        if (empty($this->sql) || empty($this->fields)) { return $this->html . ERR['PARAMERR']; }
        $srch = ""; $srch2 = ""; $pg = 1; $sqlWhere = ""; $i = 0;
        if (isset($_GET['pg'])) {
            $pg = $_GET['pg'];
            if ((int)$pg == 1) {
                $this->offset = 0;
            } else {
                $this->offset = ((int)$pg - 1) * (int)$this->limit;
            }
        }
        if (!is_numeric($this->limit) || !is_numeric($this->offset)) { return $this->html."Invalid limit or offset provided"; }
        // Prepare search strings
        $srch = $_GET['srch'] ?? "";
        $searchData = $this->getSearchSql($srch);
        $sqlWhere = $searchData['where'];
        $srch2 = $searchData['params'];

        if ($this->withSrch) {
            // Make Search Box
            $this->html .= "<form class='$this->searchFormClass' action='' method='get'>";
            // Maintain other GET parameters (like id for dynamic_view.php)
            foreach ($_GET as $key => $val) {
                if ($key == 'srch' || $key == 'pg') continue;
                $this->html .= "<input type='hidden' name='$key' value='".htmlspecialchars($val)."'/>";
            }
            $this->html .= "<div class='$this->searchControlClass'><input name='srch' id='srch' class='$this->searchInputClass' placeholder='Search' value='".htmlspecialchars($srch)."'/></div>";
            $this->html .= "<div class='$this->searchButtonControlClass'><button type='submit' id='searchButton' aria-label='Search Button' class='$this->searchButtonClass'>Search</button></div>";
            $this->html .= '</form>';
        }

        // Prepare Order By
        $sort = $_GET['sort'] ?? $this->sortBy;
        $order = $_GET['order'] ?? $this->sortOrder;
        $sqlOrder = $this->getSortSql($sort, $order);

        //Get array from SQL
        $tblData = $this->conn->SQLCursor($this->sql.$sqlWhere.$sqlOrder." LIMIT $this->limit OFFSET $this->offset", $this->param.$srch2);
        if($tblData === 0) { return $this->html . "<br />" . ERR['SQLERR']; }
        
        $fullCnt = $this->conn->SQLFetch(preg_replace('/select [\w, ()"\'<>=.\/?*|]* from /', 'SELECT count(1) FROM ', strtolower($this->sql.$sqlWhere)), $this->param.$srch2);
        if (empty($tblData)) { return $this->html . "<br />" . ERR['NOT_FOUND']; }
        $this->html .= "Total records: $fullCnt<br />";
        $this->html .= "<div class='$this->divClass'>";
        $this->html .= "<table class='$this->tblClass' id='$this->tblId'><thead><tr>";
        
        // Build Base URL for sorting links
        $urlParams = $_GET;
        unset($urlParams['sort'], $urlParams['order'], $urlParams['pg']);
        $baseUrl = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH) . "?" . http_build_query($urlParams);

        foreach ($this->fields as $col => $caption) {
            $newOrder = ($this->sortBy == $col && $this->sortOrder == 'ASC') ? 'desc' : 'asc';
            $sortLink = $baseUrl . "&sort=$col&order=$newOrder";
            $icon = "";
            if ($this->sortBy == $col) {
                $icon = $this->sortOrder == 'ASC' ? " <i class='fas fa-sort-up'></i>" : " <i class='fas fa-sort-down'></i>";
            }
            $this->html .= "<th><a href='$sortLink' class='has-text-dark'>$caption$icon</a></th>";
        }
        $this->html .= "</tr></thead>";
        $this->html .= "<tbody>";
        foreach ($tblData as $oKey => $row) {
            $this->html .= "<tr>";
            foreach ($this->fields as $col=>$caption) {
                $this->html .= "<td>$row[$col]</td>";
            }
            $this->html .= "</tr>";
        }
        $this->html .= "</tbody></table>";
        $this->html .= "</div>"; //End tableDiv
        // Pagination
        // echo "limit=$this->limit, offset=$this->offset";
        $BASE_DIR = ( isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']=='on' ? 'https' : 'http' ) . '://' .  $_SERVER['HTTP_HOST'];
        $url = $BASE_DIR . parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
        $max_page = Util::C_CEIL((int)$fullCnt,$this->limit)/(int)$this->limit;
        
        if ($fullCnt > $this->limit) {
            $this->html .= "<nav class='$this->pageControlClass' role='navigation' aria-label='pagination'><ul class='$this->pageListClass'>";
            // First Page
            if ((int)$this->offset > 0) {
                $this->html .= "<li><a class='$this->pageLinkClass' href='".$url."?pg=1&srch=$srch"."'>First</a></li>";
            }
            // Prev Pages
            $this->html .= (int)$pg-3>0?"<li><a class='$this->pageEllipsesClass' href='#'>&hellip;</a></li>":"";
            $this->html .= (int)$pg-2>0?"<li><a class='$this->pageLinkClass' href='".$url."?pg=".($pg-2)."&srch=$srch'>".($pg-2)."</a></li>":"";
            $this->html .= (int)$pg-1>0?"<li><a class='$this->pageLinkClass' href='".$url."?pg=".($pg-1)."&srch=$srch'>".($pg-1)."</a></li>":"";
            // Current Page
            $this->html .= "<li><a class='$this->pageCurrentClass' href='#'>$pg</a></li>";
            // Next Pages
            $this->html .= (int)$pg+1<=$max_page?"<li><a class='$this->pageLinkClass' href='".$url."?pg=".($pg+1)."&srch=$srch'>".($pg+1)."</a></li>":"";
            $this->html .= (int)$pg+2<=$max_page?"<li><a class='$this->pageLinkClass' href='".$url."?pg=".($pg+2)."&srch=$srch'>".($pg+2)."</a></li>":"";
            $this->html .= (int)$pg+3<=$max_page?"<li><a class='$this->pageEllipsesClass' href='#'>&hellip;</a></li>":"";
            // Last Page
            if ((int)$this->offset <= ((int)$fullCnt - (int)$this->limit)) {
                $this->html .= "<li><a class='$this->pageLinkClass' href='".$url.'?pg='.$max_page."&srch=$srch"."'>Last</a></li>";
            }
            $this->html .= '</ul></nav>';
        }
        return $this->html;
    }
    public function form() {
        if (empty($this->fields)) {
            return $this->html . ERR['PARAMERR']; 
        }

        /* Process submission */
        if (isset($_POST['submit'])) {
            $this->preTran();
            if ($this->param) {
                $this->param = explode('~', $this->param);
                foreach ($this->param as $key => $value) {
                    $this->param[$key] = $_POST[$value] ?? '';
                }
                /* exit(implode('~',$this->param)); */
                if ($this->sql) {
                    $this->ret = $this->conn->ExecSQL($this->sql, $this->param);
                    if ($this->ret) { 
                        $this->notifyClass = $this->notifySuccessClass;
                        $this->notifyMessage = ERR['SAVE_SUCCESS'];
                    } else {
                        $this->notifyClass = $this->notifyDangerClass;
                        $this->notifyMessage = !empty($_SESSION['FERROR']) ? $_SESSION['FERROR'] : ERR['SQLERR'];
                        unset($_SESSION['FERROR']);
                    }
                }
            }
            if (empty($this->notifyMessage)) {
                if (!empty($_SESSION['FERROR'])) {
                    $this->notifyClass = $this->notifyDangerClass;
                    $this->notifyMessage = $_SESSION['FERROR'];
                    unset($_SESSION['FERROR']);
                } elseif (!empty($_SESSION['NFERROR'])) {
                    $this->notifyClass = $this->notifyDangerClass . " is-light";
                    $this->notifyMessage = $_SESSION['NFERROR'];
                    unset($_SESSION['NFERROR']);
                }
            }
            $this->preNotify();
            if ($this->notifyMessage) {
                $this->html .= "<div class='$this->notifyClass'><button class='delete'></button>$this->notifyMessage</div>";
            }
            $this->postTran();
        }
        /* Generate Form */
        $this->html .= "<div class='$this->cardClass'>";
        $this->html .= "<div class='$this->cardHeaderClass'>";
        $this->html .= "<div class='$this->cardHeaderTitleClass'>$this->formTitle</div>";
        $this->html .= "</div>"; /*End Card Header */
        $this->html .= "<div class='$this->cardContentClass'>";
        $this->html .= "<form class='".$this->tblClass."' id='".$this->tblId."' method='POST' action='".(isset($this->fields['actions']['submit']['link'])?$this->fields['actions']['submit']['link']:"#")."' ".(empty($this->formEnctype)?"":"enctype='".$this->formEnctype."'").">";
        foreach ($this->fields as $key => $value) {
            if ($key == "actions") continue;
            if (empty($value['type'])) { $this->html .= "<div class='$this->fieldGroupClass'>" . ERR['REQVAL'] . "</div>"; continue; }
            if (!in_array($value['type'],["text", "email", "tel", "date", "datetime-local", "password", "month", "week", "number", "textarea", "select", "file"])) { 
                $this->html .= "<div class='$this->fieldGroupClass'>" . ERR['BADSQL'] . "</div>"; 
                continue; 
            }
            if ($value['type'] == "datetime") $value["type"] = "datetime-local";
            if (empty($value['label_class'])) $value['label_class'] = "";
            if (empty($value['control_class'])) $value['control_class'] = "";
            $this->html .= "<div class='$this->fieldGroupClass'><label class='label $value[label_class]' for='$key'>".(isset($value['label'])?$value['label']:$key).(isset($value['req'])?'*':'')."</label><div class='$this->fieldControlClass'>";
            if (in_array($value['type'],["text", "email", "tel", "date", "datetime-local", "password", "month", "week", "number", "file"])) {
                $this->html .= "<input class='$this->fieldInputClass $value[control_class]' type='".$value['type']."' id='$key' name='$key' ";
                if (!empty($value['attributes'])) {
                    foreach ($value['attributes'] as $attKey => $attValue) {
                        $this->html .= "$attKey= '$attValue' ";
                    }
                }
                $this->html .= " />";
            } elseif ($value['type'] == "textarea") {
                $textVal = $value['attributes']['value'] ?? $value['value'] ?? '';
                $attrs = $value['attributes'] ?? [];
                unset($attrs['value']);
                $this->html .= "<textarea class='$this->fieldInputClass $value[control_class]' id='$key' name='$key' ";
                if (!empty($attrs)) {
                    foreach ($attrs as $attKey => $attValue) {
                        $this->html .= "$attKey= '$attValue' ";
                    }
                }
                $this->html .= ">" . htmlspecialchars($textVal) . "</textarea>";
            } elseif ($value['type'] == "select" ) {
                $selectedVal = $value['attributes']['value'] ?? $value['value'] ?? null;
                $attrs = $value['attributes'] ?? [];
                unset($attrs['value']);
                $this->html .= "<div class='select is-fullwidth $value[control_class]'><select id='$key' name='$key' ";
                if (!empty($attrs)) {
                    foreach ($attrs as $attKey => $attValue) {
                        $this->html .= "$attKey= '$attValue' ";
                    }
                }
                $this->html .= ">";
                if (!empty($value['options'])) {
                    foreach ($value['options'] as $sKey => $sVal) {
                        $optLabel = is_array($sVal) ? $sVal[0] : $sVal;
                        $isSelected = false;
                        if ($selectedVal !== null) {
                            $isSelected = ((string)$selectedVal === (string)$sKey);
                        } elseif (is_array($sVal)) {
                            $isSelected = true;
                        }
                        $selAttr = $isSelected ? "selected='selected' " : "";
                        $this->html .= "<option value='$sKey' $selAttr>$optLabel</option>";
                    }
                }
                $this->html .= "</select></div>";
            }
            $this->html .= "</div></div>"; /* End Control and Group Div */
        }
        if (isset($this->fields['actions'])) {
            $this->html .= "<div class='field is-grouped'>";
            foreach ($this->fields['actions'] as $key => $value) {
                if (empty($value['type'])) { $this->html .= "<div class='$this->fieldGroupClass'>Blank type for control!</div>"; continue; }
                if (!in_array($value['type'],["submit", "link", "button"])) { $this->html .= "<div class='$this->fieldGroupClass'>Type of control $value[type] not yet implemented!</div>"; continue; }
                $this->html .= "<div class='$this->fieldGroupClass'>";
                if ($value['type'] == "submit") {
                    $this->html .= "<input class='$this->buttonClass ".(isset($value['class'])?$value['class']:"")."' type='".$value['type']."' id='$key' name='$key' value='$value[label]'/>";
                } elseif ($value['type'] == "link") {
                    $this->html .= "<a class='$this->buttonClass ".(isset($value['class'])?$value['class']:"")."' href='$value[link]'>$value[label]</a>";
                } elseif ($value['type'] == "button") {
                    $this->html .= "<button class='$this->buttonClass ".(isset($value['class'])?$value['class']:"")."' onclick='".(isset($value['proc'])?$value['proc']:"")."'>$value[label]</button>";
                }
                $this->html .= "</div>";
            }
            $this->html .= "</div>";
        }
        $this->html .= "</form>";
        $this->html .= "</div></div>"; /* End Card Content and Card Div */
        return $this->html;
    }

    /**
     * Qualify an unqualified column name with $this->tableName when set
     */
    protected function qualifyColumn($col) {
        if (!empty($this->tableName) && strpos($col, '.') === false) {
            return $this->tableName . '.' . $col;
        }
        return $col;
    }

    /**
     * Generate Search SQL and parameters
     */
    public function getSearchSql($srch) {
        $sqlWhere = ""; $params = []; $i = 0;
        if (!empty($srch)) {
            $colsToSearch = !empty($this->searchColumns) ? $this->searchColumns : array_keys($this->fields);
            foreach ($colsToSearch as $col) {
                if ($col == 'actions' || strpos($col, 'v_') === 0) continue;
                if (isset($this->fields[$col]) && is_array($this->fields[$col]) && isset($this->fields[$col]['type']) && $this->fields[$col]['type'] == 'file') continue;
                $qualifiedCol = $this->qualifyColumn($col);
                $params[] = $srch;
                if ($i++ == 0 ) {
                    $sqlWhere .= " WHERE ( ";
                } else {
                    $sqlWhere .= " OR ";
                }
                
                if (defined('DB_DRIVER') && DB_DRIVER == 'mysql') {
                    $sqlWhere .= "CAST($qualifiedCol AS CHAR) LIKE CONCAT('%', ?, '%')";
                } else {
                    $sqlWhere .= "CAST($qualifiedCol AS VARCHAR) ILIKE '%' || ? || '%'";
                }
            }
            if ($i > 0) $sqlWhere .= ")";
        }
        return ['where' => $sqlWhere, 'params' => implode('~', $params)];
    }

    /**
     * Generate Sort SQL
     */
    public function getSortSql($sort, $order = 'ASC') {
        if (empty($sort)) return "";
        $this->sortBy = $sort;
        $this->sortOrder = strtoupper($order) == 'DESC' ? 'DESC' : 'ASC';
        
        // Basic validation: ensure sort column exists in fields keys or is 'id'
        if (!isset($this->fields[$sort]) && $sort != 'id') return "";
        if (strpos($sort, 'v_') === 0) return "";

        $mappedSort = $this->sortColumnMap[$sort] ?? $this->qualifyColumn($sort);
        $cleanSort = preg_replace('/[^a-zA-Z0-9_.]/', '', $mappedSort);
        return " ORDER BY $cleanSort $this->sortOrder";
    }
}
