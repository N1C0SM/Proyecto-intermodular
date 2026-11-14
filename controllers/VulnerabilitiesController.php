<?php

require_once __DIR__ . "/BaseController.php";
require_once __DIR__ . "/../config/conn.php";
require_once __DIR__ . "/../functions/vulnerabilty.php";

class VulnerabilitiesController extends BaseController
{
    private mysqli $conn;

    public function __construct(?mysqli $conn = null)
    {
        if ($conn !== null) {
            $this->conn = $conn;
        } else {
            global $conn;
            $this->conn = $conn;
        }
    }

    public function index(): void
    {
        $this->render("vulnerabilities", [
            "activePage" => "vulnerabilities.php",
        ]);
    }
}
