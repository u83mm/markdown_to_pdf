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
