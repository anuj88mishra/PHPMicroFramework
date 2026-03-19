<?php
const DB_DRIVER = 'mysql';
const DB_HOST = 'localhost';
const DB_NAME = 'test_crud';
const DB_USER = 'root';
const DB_PASS = '';
const BASE_URL = 'http://localhost:8000/';
const BASE_DIR = __DIR__ . '/';
const SITE_TITLE = "PHPMicroFramework - Test";
const SITE_DESC = "Low-code Framework with CRUD Builder and Menu Editor";
const DEBUG = true;
const SECURE = true;


//Error Key Values
const ERR = [
    "BADCON" => "Error Establishing Connection with DB",
    "UNCLEANSQL" => "Please check the query, it seems malicious",
    "PARAMERR" => "Please check the parameter string provided",
    "SQLERR" => "Please check the query. Error: ",
    "BADSQL" => "Malformed query, please check the query provided",
    "REQVAL" => "A required value is missing!",
    "AUTH_FAILED" => "Invalid username or password.",
    "ACCESS_DENIED" => "You do not have permission to access this page.",
    "NOT_FOUND" => "The requested record was not found.",
    "SAVE_SUCCESS" => "Record saved successfully!",
    "UPDATE_SUCCESS" => "Record updated successfully!",
    "DELETE_SUCCESS" => "Record deleted successfully!",
    "MODULE_CREATED" => "CRUD Module created successfully!",
    "MODULE_UPDATED" => "CRUD Module updated successfully!",
    "COMPILE_SUCCESS" => "Fast Page generated successfully!",
    "COMPILE_FAILED" => "Failed to generate Fast Page."
];