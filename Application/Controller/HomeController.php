<?php

    declare(strict_types = 1);

    namespace Application\Controller;

    use Application\Core\Controller;
    use Application\Services\MarkdownToPdfConverter;

    class HomeController extends Controller
    {        
        public function __construct(
            private MarkdownToPdfConverter $converter
        )
        {

        }

        public function index()
        {         
            if($_SERVER['REQUEST_METHOD'] === 'POST') {
                $file = $_FILES['md_file'] ?? null;

                // Validate data
                if(!$file || $file['error']!== UPLOAD_ERR_OK) {
                    throw new \Exception("Error Processing Request. Code: " . ($file['error']) ?? 'No file.', 1);                    
                }

                if(strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) != 'md') {
                    throw new \Exception("File format not alowed", 1);                    
                }

                // We receive a file or content
                $markdownInput = file_get_contents($file['tmp_name']);

                if(!$markdownInput) throw new \Exception("We can't read the file", 1);
                                
                $pdfBinary = $this->converter->convert($markdownInput, SITE_ROOT . "/css/pdf-style.css");

                // Prepare download
                $safeName = pathinfo($file['name'], PATHINFO_FILENAME) . 'pdf';

                // Headers HTTP to donwload
                header('Content-Type: application/pdf');
                header("Content-Disposition: attachment; filename=$safeName");
                header('Cache-Control: private, max-age=0, must-revalidate');
                header('Pragma: public');

                echo $pdfBinary;
                exit();               
            }

            $this->render('main_view.twig', [
                'menus'     =>  $this->showNavLinks(), 
                'session'   =>  $_SESSION,
                'active'    =>  'home',                
            ]);
            
            // Reset session messages
            $this->clearSessionMessages();                                             
        }
    }    
?>