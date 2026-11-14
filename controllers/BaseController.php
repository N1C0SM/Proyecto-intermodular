<?php

class BaseController
{
    /**
     * Escapa un valor para 출력 HTML seguro.
     */
    public static function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
    }

    /**
     * Comprueba si la petición actual es POST.
     */
    protected function isPost(): bool
    {
        return ($_SERVER["REQUEST_METHOD"] ?? "") === "POST";
    }

    /**
     * Inicia la sesión si no ha sido iniciada todavía.
     */
    protected function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Obtiene el usuario autenticado actualmente en sesión.
     */
    public static function getAuthUser(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        return $_SESSION["user"] ?? [
            'id' => 1,
            'name' => 'Nicolás San Marcos',
            'email' => 'admin@vulnfollowup.com',
            'role' => 'admin',
            'role_label' => 'Administrador',
            'avatar' => 'NS',
            'color' => 'purple'
        ];
    }

    /**
     * Comprueba si el usuario tiene uno de los roles autorizados.
     */
    protected function hasRole(string ...$roles): bool
    {
        $user = self::getAuthUser();
        $userRole = $user["role"] ?? "viewer";
        return in_array($userRole, $roles, true);
    }

    /**
     * Obtiene o genera el token CSRF actual.
     */
    protected function getCsrfToken(): string
    {
        $this->startSession();

        if (empty($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }

        return $_SESSION["csrf_token"];
    }

    /**
     * Valida el token CSRF recibido por POST.
     */
    protected function validateCsrfToken(?string $token): bool
    {
        $this->startSession();

        if (empty($token) || empty($_SESSION["csrf_token"])) {
            return false;
        }

        return hash_equals($_SESSION["csrf_token"], $token);
    }

    /**
     * Renderiza una vista pasando un conjunto de variables.
     */
    protected function render(string $view, array $data = []): void
    {
        // Función global helper e() disponible en las vistas
        if (!function_exists('e')) {
            function e($value): string {
                return BaseController::e($value);
            }
        }

        extract($data);

        $viewFile = __DIR__ . "/../views/" . $view . ".php";

        if (!file_exists($viewFile)) {
            http_response_code(404);
            exit("Vista no encontrada: " . htmlspecialchars($view));
        }

        require $viewFile;
    }
}
