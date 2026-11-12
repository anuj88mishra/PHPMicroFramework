<?php
class HtmlClass
{
    public $divClass;
    public $tblClass;
    public $tblContainerClass;
    public $searchFormClass;
    public $searchControlClass;
    public $searchInputClass;
    public $searchButtonControlClass;
    public $searchButtonClass;
    public $clearButtonClass;
    // Pagination Classes
    public $pageControlClass;
    public $pageListClass;
    public $pageLinkClass;
    public $pageEllipsesClass;
    public $pageCurrentClass;
    // Add/Update specific attributes
    public $notifyClass;
    public $notifySuccessClass;
    public $notifyDangerClass;
    public $notifyInfoClass;
    public $notifyMessage;
    public $fieldGroupClass;
    public $fieldControlClass;
    public $fieldInputClass;
    public $labelClass;
    public $checkboxClass;
    public $buttonClass;
    public $buttonPrimaryClass;
    public $buttonLinkClass;
    public $buttonDangerClass;
    public $buttonInfoClass;
    public $buttonLightClass;
    public $buttonSmallClass;
    // Cards
    public $cardClass;
    public $cardHeaderClass;
    public $cardHeaderTitleClass;
    public $cardContentClass;
    public $cardFooterClass;
    public $cardFooterItemClass;
    public $boxClass;

    public function __construct() {
        $this->divClass = "tableDiv";
        $this->tblClass = "table is-fullwidth is-striped is-hoverable";
        $this->tblContainerClass = "table-container";
        $this->searchFormClass = "field has-addons";
        $this->searchControlClass = "control is-expanded";
        $this->searchInputClass = "input";
        $this->searchButtonControlClass = "control";
        $this->searchButtonClass = "button is-info";
        $this->clearButtonClass = "button is-light";
        $this->pageControlClass = "pagination is-centered mt-4";
        $this->pageListClass = "pagination-list";
        $this->pageLinkClass = "pagination-link";
        $this->pageEllipsesClass = "pagination-ellipses";
        $this->pageCurrentClass = "pagination-link is-current";
        $this->notifyClass = "notification";
        $this->notifySuccessClass = "notification is-success";
        $this->notifyDangerClass = "notification is-danger";
        $this->notifyInfoClass = "notification is-info";
        $this->fieldGroupClass = "field";
        $this->fieldControlClass = "control";
        $this->fieldInputClass = "input";
        $this->labelClass = "label";
        $this->checkboxClass = "checkbox";
        $this->buttonClass = "button";
        $this->buttonPrimaryClass = "button is-primary";
        $this->buttonLinkClass = "button is-link";
        $this->buttonDangerClass = "button is-danger";
        $this->buttonInfoClass = "button is-info";
        $this->buttonLightClass = "button is-light";
        $this->buttonSmallClass = "is-small";
        $this->cardClass = "card";
        $this->cardHeaderClass = "card-header";
        $this->cardHeaderTitleClass = "card-header-title";
        $this->cardContentClass = "card-content";
        $this->cardFooterClass = "card-footer";
        $this->cardFooterItemClass = "card-footer-item";
        $this->boxClass = "box";
    }
    public function __destruct() {
        $this->divClass = null;
        $this->tblClass = null;
        $this->searchFormClass = null;
        $this->searchControlClass = null;
        $this->searchInputClass = null;
        $this->searchButtonControlClass = null;
        $this->searchButtonClass = null;
        $this->pageControlClass = null;
        $this->pageListClass = null;
        $this->pageLinkClass = null;
        $this->pageEllipsesClass = null;
        $this->pageCurrentClass = null;
        $this->notifyClass = null;
        $this->notifyMessage = null;
        $this->fieldGroupClass = null;
        $this->fieldControlClass = null;
        $this->fieldInputClass = null;
        $this->buttonClass = null;
        $this->cardHeaderClass = null;
        $this->cardHeaderTitleClass = null;
        $this->cardContentClass = null;
        $this->cardFooterClass = null;
        $this->cardFooterItemClass = null;
    }

    /**
     * Render and clear any queued session notifications or errors as Bulma alert markup.
     */
    public static function flushSessionNotifications() {
        $html = "";
        if (isset($_SESSION['NOTIFYMESSAGE']) && $_SESSION['NOTIFYMESSAGE'] !== '') {
            $notifyClass = $_SESSION['NOTIFYCLASS'] ?? 'notification is-info';
            $notifyMessage = $_SESSION['NOTIFYMESSAGE'];
            $html .= "<div class='$notifyClass'><button class='delete'></button>$notifyMessage</div>";
            unset($_SESSION['NOTIFYCLASS'], $_SESSION['NOTIFYMESSAGE']);
        }
        if (isset($_SESSION['FERROR']) && $_SESSION['FERROR'] !== '') {
            $notifyMessage = $_SESSION['FERROR'];
            $html .= "<div class='notification is-danger'><button class='delete'></button>$notifyMessage</div>";
            unset($_SESSION['FERROR']);
        }
        if (isset($_SESSION['NFERROR']) && $_SESSION['NFERROR'] !== '') {
            $notifyMessage = $_SESSION['NFERROR'];
            $html .= "<div class='notification is-danger is-light'><button class='delete'></button>$notifyMessage</div>";
            unset($_SESSION['NFERROR']);
        }
        return $html;
    }

    /**
     * Redirect to the given URL, clearing app output buffers when headers are still unsent.
     */
    public static function redirect($url) {
        if (!headers_sent()) {
            $baseLevel = $GLOBALS['__appObBaseLevel'] ?? null;
            if ($baseLevel !== null) {
                while (ob_get_level() > $baseLevel) {
                    ob_end_clean();
                }
            }
            header("Location: " . $url);
            exit();
        }
        echo "<script>window.location.href = " . json_encode($url) . ";</script>";
        echo "<noscript><meta http-equiv='refresh' content='0;url=" . htmlspecialchars($url, ENT_QUOTES) . "'></noscript>";
        exit();
    }
}
