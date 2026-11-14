<?php

require_once __DIR__ . "/BaseController.php";
require_once __DIR__ . "/../config/conn.php";
require_once __DIR__ . "/../functions/asset.php";

class AssetsController extends BaseController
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
        $search = trim($_GET["search"] ?? "");
        $type = trim($_GET["type"] ?? "");
        $status = trim($_GET["status"] ?? "");

        $assets = getAllAssets($this->conn, $search, $type, $status);
        $assetTypes = getAssetTypes($this->conn);
        $assetStatuses = getAssetStatuses($this->conn);
        $totalAssets = getTotalAssets($this->conn);
        $totalFiltered = count($assets);

        $this->render("assets", [
            "activePage" => "assets.php",
            "search" => $search,
            "type" => $type,
            "status" => $status,
            "assets" => $assets,
            "assetTypes" => $assetTypes,
            "assetStatuses" => $assetStatuses,
            "totalAssets" => $totalAssets,
            "totalFiltered" => $totalFiltered,
        ]);
    }
}
