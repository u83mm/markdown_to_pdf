<?php
declare(strict_types=1);

namespace Application\Core;

final class ErrorHandler
{
    public static function handle(\Throwable $th, ?object $controllerInstance = null): void
    {        
        $error_message = [
            'Error' => $th->getMessage()
        ];

        if(isset($_SESSION['role']) && $_SESSION['role'] === 'ROLE_ADMIN') {
            $error_message = [
                'Message'   => $th->getMessage(),
                'Path'      => $th->getFile(),
                'Line'      => $th->getLine(),
                'Trace'     => $th->getTraceAsString()
            ];
        }

        if($controllerInstance) {
            $controllerInstance->render('error_view.twig', [
                'menus' => $controllerInstance->showNavLinks(),
                'error_message' => $error_message,
            ]);
        }
        else {
            // If building the controller fails we show a generic message
            echo "<h2>Critical Error</h2><pre>" . print_r($error_message, true) . "</pre>";
            exit;
        }        
    }
}
?>
