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
}
