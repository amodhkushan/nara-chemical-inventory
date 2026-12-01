<?php
abstract class BaseController
{
    protected function render(string $view, array $data = []): void
    {
        $data['user'] = Auth::user();
        extract($data, EXTR_SKIP);
        require APP_ROOT . '/Views/layout/header.php';
        require APP_ROOT . "/Views/$view.php";
        require APP_ROOT . '/Views/layout/footer.php';
    }

    protected function requireRole(string $level): void { RoleMiddleware::require($level); }

    protected function currentUserId(): int { return (int) Auth::user()['id']; }

    protected function notFound(): void { (new ErrorController)->notFound(); exit; }

    /** Show validation messages and bounce back to a form, keeping what the user typed. */
    protected function backWithErrors(array $errors, string $to): void
    {
        foreach ($errors as $e) flash('danger', $e);
        remember_input($_POST);
        redirect($to);
    }

    protected function failUnexpected(Throwable $e, string $to): void
    {
        error_log('[chemical-inventory] ' . $e->getMessage());
        flash('danger', 'Could not save. ' . (config('app.debug') ? $e->getMessage() : 'Please try again or contact the administrator.'));
        remember_input($_POST);
        redirect($to);
    }
}
