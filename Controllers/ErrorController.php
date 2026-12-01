<?php
class ErrorController extends BaseController
{
    public function notFound(): void
    {
        http_response_code(404);
        $this->render('errors/error', ['pageTitle' => 'Not found', 'activeNav' => '', 'code' => 404,
                                       'message' => 'The page you are looking for does not exist.']);
    }
    public function forbidden(): void
    {
        http_response_code(403);
        $this->render('errors/error', ['pageTitle' => 'Not allowed', 'activeNav' => '', 'code' => 403,
                                       'message' => 'Your account does not have permission to do that.']);
    }
}
