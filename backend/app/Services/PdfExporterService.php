<?php

namespace App\Services;

use App\Models\ProjectDocument;
use Barryvdh\DomPDF\Facade\Pdf;

class PdfExporterService
{
    public function generate(ProjectDocument $document): string
    {
        $document->load(['project', 'chapters']);
        $chapters = $document->chapters->sortBy('sort_order')->values();

        $html = $this->buildAcademicHtml($document, $chapters);

        $pdf = Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'Times-Roman');

        $tempPath = storage_path('app/private/tmp_doc_' . $document->id . '_' . uniqid() . '.pdf');
        if (!is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        file_put_contents($tempPath, $pdf->output());

        return $tempPath;
    }

    private function buildAcademicHtml(ProjectDocument $document, $chapters): string
    {
        $headerText = e($document->header_text ?: $document->title);
        $footerText = e($document->footer_text ?: 'SL IT Solutions — Final Year Project Documentation');
        $showPages = (bool) $document->show_page_numbers;

        // Build automatic Table of Contents list
        $tocRows = '';
        foreach ($chapters as $idx => $ch) {
            $tocRows .= '<tr><td>' . ($idx + 1) . '</td><td>' . e($ch->title) . '</td><td style="text-align:right;">Section ' . ($idx + 1) . '</td></tr>';
        }

        $bodyHtml = '';
        foreach ($chapters as $idx => $ch) {
            $content = (string) $ch->content_html;
            // Rewrite internal image API paths to absolute local filesystem paths for DomPDF
            $content = preg_replace_callback(
                '/src=["\'][^"\']*\/api\/documents\/images\/([a-zA-Z0-9._-]+)["\']/i',
                function ($matches) {
                    $file = storage_path('app/private/document_images/' . $matches[1]);
                    return file_exists($file) ? 'src="' . $file . '"' : 'src=""';
                },
                $content
            );

            $content = str_replace(
                '<div class="sl-page-break" data-page-break="true">--- PAGE BREAK ---</div>',
                '<div class="page-break"></div>',
                $content
            );

            if (stripos($ch->title, 'Table of Contents') !== false) {
                $content = '<h1 style="text-align:center;">TABLE OF CONTENTS</h1>'
                    . '<table class="toc-table"><thead><tr><th>S.No</th><th>Chapter / Section Title</th><th style="text-align:right;">Ref</th></tr></thead><tbody>'
                    . $tocRows
                    . '</tbody></table>';
            }

            $pageBreakClass = $idx > 0 ? 'chapter-page' : '';
            $bodyHtml .= '<div class="' . $pageBreakClass . '">' . $content . '</div>';
        }

        $pageNumberCss = $showPages ? '"Page " counter(page) " of " counter(pages)' : '""';

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<style>
  @page {
    size: A4 portrait;
    margin: 25.4mm;
    @top-right {
      content: "{$headerText}";
      font-family: "Times New Roman", Times, serif;
      font-size: 9pt;
      color: #444444;
    }
    @bottom-left {
      content: "{$footerText}";
      font-family: "Times New Roman", Times, serif;
      font-size: 9pt;
      color: #444444;
    }
    @bottom-right {
      content: {$pageNumberCss};
      font-family: "Times New Roman", Times, serif;
      font-size: 9pt;
      color: #444444;
    }
  }
  @page :first {
    @top-right { content: ""; }
    @bottom-left { content: "SL IT Solutions — Academic Documentation Portal"; }
    @bottom-right { content: ""; }
  }
  body {
    font-family: "Times New Roman", Times, serif;
    font-size: 12pt;
    line-height: 1.5;
    color: #000000;
    margin: 0;
  }
  .chapter-page {
    page-break-before: always;
  }
  .page-break {
    page-break-after: always;
  }
  h1 {
    font-size: 14pt;
    font-weight: bold;
    margin-top: 0;
    margin-bottom: 10pt;
  }
  h2 {
    font-size: 13pt;
    font-weight: bold;
    margin-top: 10pt;
    margin-bottom: 6pt;
  }
  h3 {
    font-size: 12pt;
    font-weight: bold;
    margin-top: 8pt;
    margin-bottom: 4pt;
  }
  p, li {
    text-align: justify;
    margin-bottom: 6pt;
  }
  table {
    width: 100%;
    border-collapse: collapse;
    margin: 10pt 0;
    font-size: 11pt;
  }
  table th, table td {
    border: 1px solid #000000;
    padding: 5px 8px;
    text-align: left;
  }
  table th {
    background-color: #f0f0f0;
    font-weight: bold;
  }
  img {
    max-width: 90%;
    height: auto;
    display: block;
    margin: 8pt auto;
  }
</style>
</head>
<body>
{$bodyHtml}
</body>
</html>
HTML;
    }
}
