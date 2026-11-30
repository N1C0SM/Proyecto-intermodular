<?php

require_once __DIR__ . "/BaseController.php";

class AuthController extends BaseController
{

    public static array $demoRoles = [
        'admin' => [
            'id' => 1,
            'name' => 'Nicolás San Marcos',
            'email' => 'admin@vulnfollowup.com',
            'role' => 'admin',
            'role_label' => 'Administrador',
            'avatar' => 'NS',
            'color' => 'purple',
            'badge' => 'Control total',
            'description' => 'Acceso completo a usuarios, configuración, auditoría, activos y vulnerabilidades.'
        ],
        'analyst' => [
            'id' => 3,
            'name' => 'Carlos Rodríguez',
            'email' => 'analista@vulnfollowup.com',
            'role' => 'analyst',
            'role_label' => 'Analista de Seguridad',
            'avatar' => 'CR',
            'color' => 'blue',
            'badge' => 'Gestión técnica',
            'description' => 'Gestión y remediación de vulnerabilidades, activos tecnológicos e importación de datos.'
        ],
        'viewer' => [
            'id' => 8,
            'name' => 'Elena Torres',
            'email' => 'viewer@vulnfollowup.com',
            'role' => 'viewer',
            'role_label' => 'Visualizador',
            'avatar' => 'ET',
            'color' => 'green',
            'badge' => 'Solo lectura',
            'description' => 'Monitorización y consulta de métricas, auditoría de eventos y paneles ejecutivos.'
        ]
    ];

    public function login(): void
    {
        $this->startSession();

        // Acceso rápido por URL (ej: login.php?role=analyst)
        $quickRole = $_GET["role"] ?? "";
        if (isset(self::$demoRoles[$quickRole])) {
            $_SESSION["user"] = self::$demoRoles[$quickRole];
            $_SESSION["success_flash"] = "Has iniciado sesión como " . self::$demoRoles[$quickRole]["role_label"] . ".";
            header("Location: dashboard.php");
            exit;
        }

        $errorMessage = "";
        $successMessage = "";

        if (isset($_GET["logout"])) {
            $successMessage = "Has cerrado sesión correctamente.";
        }

        if ($this->isPost()) {
            $csrfToken = $_POST["csrf_token"] ?? null;
            if (!$this->validateCsrfToken($csrfToken)) {
                $errorMessage = "La solicitud no es válida. Recarga la página.";
            } else {
                $role = $_POST["role"] ?? "admin";
                $email = trim($_POST["email"] ?? "");
                $password = trim($_POST["password"] ?? "");

                if (isset(self::$demoRoles[$role])) {
                    $selectedUser = self::$demoRoles[$role];
                    if ($email !== "") {
                        $selectedUser["email"] = $email;
                    }
                    $_SESSION["user"] = $selectedUser;
                    header("Location: dashboard.php");
                    exit;
                } else {
                    $errorMessage = "Por favor, selecciona un rol válido.";
                }
            }
        }

        $csrfToken = $this->getCsrfToken();

        $this->render("login", [
            "csrfToken" => $csrfToken,
            "demoRoles" => self::$demoRoles,
            "errorMessage" => $errorMessage,
            "successMessage" => $successMessage,
            "currentUser" => $_SESSION["user"] ?? null
        ]);
    }

    public function logout(): void
    {
        $this->startSession();
        unset($_SESSION["user"]);
        header("Location: login.php?logout=1");
        exit;
    }
}
