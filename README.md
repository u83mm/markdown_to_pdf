# MARKDOWN TO PDF
### La Arquitectura de la Solución
Para que nuestra aplicación sea sólida, seguiremos estos pasos:
<p>1- <strong>Gestión de Dependencias:</strong> Usaremos <code>erusev/parsedown</code> (para convertir MD a HTML) y <code>dompdf/dompdf</code> (para convertir HTML a PDF).</p>
<p>2- <strong>Tipado Estricto:</strong> Garantizaremos la integridad de los datos.</p>
<p>3- <strong>Lógica Desacoplada:</strong> Crearemos una clase de servicio para la conversión.</p>

<hr/>

#### Paso 1: Configuración con Composer
Primero, inicializa tu proyecto y descarga las herramientas necesarias:
```bash
composer require erusev/parsedown dompdf/dompdf
```

#### Paso 2: El Conversor de Markdown (La Lógica)
Aquí aplicaremos <strong>PHP 8.2+</strong>, usando una `readonly class` para nuestro servicio. Esto asegura que el servicio sea inmutable y limpio.

```bash
<?php
declare(strict_types=1);

namespace Application\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Parsedown;

final readonly class MarkdownToPdfConverter
{
    private Parsedown $parsedown;

    public function __construct()
    {
        $this->parsedown = new Parsedown();
    }

    /**
     * @param string $markdownContent Original content
     * @param string|null $cssPath Path to CSS file 
     * Convert Markdown content to a binary string of PDF
     */
    public function convert(string $markdownContent, ?string $cssPath = null): string
    {
        // 1.- Convert Markdown to HTML
        $htmlContent = $this->parsedown->text($markdownContent);
        $cssContent = ($cssPath && file_exists($cssPath)) ? file_get_contents($cssPath) : "";
        $generatedAt = (new \DateTimeImmutable())->format('d/m/Y H:i');

        $fullHtml = "
            <!DOCTYPE html>
            <html>
                <head>
                    <meta charset='UTF-8'>
                    <style>
                        $cssContent
                        .footer { 
                            text-align: right; 
                            font-size: 0.8rem; 
                            color: #95a5a6; 
                            border-top: 1px solid #eee; 
                            margin-top: 20px; 
                            padding-top: 10px;
                        }
                    </style>
                </head>
                <body>
                    $htmlContent
                    <div class='footer'>
                        Documento generado automáticamente el $generatedAt
                    </div>
                </body>
            </html>";

        // 2.- Setup Dompdf
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Arial');        

        $dompdf = new Dompdf($options);        

        $dompdf->loadHtml($fullHtml);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}

```

#### Paso 3: El Punto de Entrada (HomeControler.php)
```bash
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
```

#### Paso 4: The form
```bash
<form action="#" method="post" enctype="multipart/form-data">
    <label for="md_file">Select your .md file</label>
    <input type="file" name="md_file" id="md_file" accept=".md" required>
    <button type="submit">Convert and Donwload</button>
</form>
```

#### Paso 5: The CSS style
```bash
body { 
    font-family: sans-serif; 
    line-height: 1.6; 
    color: #333;
    word-wrap: break-word;
    overflow-wrap: break-word;    
}

h1 {
    color: #2980b9;
    border-bottom: 2px solid #2980b9;
    padding-bottom: 10px;
}
        
code { 
    background: #f4f4f4; 
    padding: 3px 6px; 
    border-radius: 4px; 
}
            
pre { 
    background: #f4f4f4; 
    padding: 10px; 
    border: 1px solid #ddd; 
}

pre, code {
    white-space: pre-wrap;
    word-wrap: break-word;
    word-break: break-all;  
}

blockquote {
    border-left: 5px solid #2980b9;
    padding-left: 15px;
    color: #7f8c8d;
    font-style: italic;
} 
```