<?php

namespace App\Services;

use App\Models\ProjectDocument;
use DOMDocument;
use DOMElement;
use DOMNode;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;

class DocxExporterService
{
    public function generate(ProjectDocument $document): string
    {
        $document->load(['project', 'chapters']);

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(12);
        $phpWord->getSettings()->setUpdateFields(true);

        $phpWord->setDefaultParagraphStyle([
            'alignment' => Jc::BOTH,
            'lineHeight' => 1.5,
            'spaceAfter' => Converter::pointToTwip(6),
        ]);

        // Chapter & Section Heading Styles (14pt Times New Roman Bold)
        $phpWord->addTitleStyle(1, [
            'name' => 'Times New Roman',
            'size' => 14,
            'bold' => true,
            'color' => '000000',
        ], [
            'alignment' => Jc::LEFT,
            'spaceBefore' => Converter::pointToTwip(12),
            'spaceAfter' => Converter::pointToTwip(8),
            'lineHeight' => 1.5,
        ]);

        $phpWord->addTitleStyle(2, [
            'name' => 'Times New Roman',
            'size' => 13,
            'bold' => true,
            'color' => '000000',
        ], [
            'alignment' => Jc::LEFT,
            'spaceBefore' => Converter::pointToTwip(8),
            'spaceAfter' => Converter::pointToTwip(4),
            'lineHeight' => 1.5,
        ]);

        $phpWord->addTitleStyle(3, [
            'name' => 'Times New Roman',
            'size' => 12,
            'bold' => true,
            'color' => '000000',
        ], [
            'alignment' => Jc::LEFT,
            'spaceBefore' => Converter::pointToTwip(6),
            'spaceAfter' => Converter::pointToTwip(4),
            'lineHeight' => 1.5,
        ]);

        $sectionStyle = [
            'paperSize' => 'A4',
            'marginTop' => Converter::inchToTwip(1.0),
            'marginBottom' => Converter::inchToTwip(1.0),
            'marginLeft' => Converter::inchToTwip(1.0),
            'marginRight' => Converter::inchToTwip(1.0),
        ];

        $chapters = $document->chapters->sortBy('sort_order')->values();

        foreach ($chapters as $idx => $chapter) {
            $section = $phpWord->addSection($sectionStyle);

            // Header & Footer on content pages (skip cover page #1 for cleaner academic look)
            if ($idx > 0) {
                $header = $section->addHeader();
                $header->addText(
                    $document->header_text ?: $document->title,
                    ['name' => 'Times New Roman', 'size' => 10, 'italic' => true, 'color' => '444444'],
                    ['alignment' => Jc::RIGHT]
                );

                $footer = $section->addFooter();
                $footerRun = $footer->addTextRun(['alignment' => Jc::LEFT]);
                $footerRun->addText(
                    ($document->footer_text ?: 'SL IT Solutions — Final Year Project Report') . '   |   ',
                    ['name' => 'Times New Roman', 'size' => 10, 'color' => '444444']
                );
                if ($document->show_page_numbers) {
                    $footer->addPreserveText(
                        'Page {PAGE} of {NUMPAGES}',
                        ['name' => 'Times New Roman', 'size' => 10, 'color' => '444444'],
                        ['alignment' => Jc::RIGHT]
                    );
                }
            }

            if (stripos($chapter->title, 'Table of Contents') !== false) {
                $section->addTitle('TABLE OF CONTENTS', 1);
                $section->addTOC(
                    ['name' => 'Times New Roman', 'size' => 12],
                    ['tabLeader' => \PhpOffice\PhpWord\Style\TOC::TAB_LEADER_DOT],
                    1,
                    2
                );
                $section->addTextBreak(1);
                // Fallback chapter index table for viewers that don't auto-update Word fields
                $tocTable = $section->addTable(['borderSize' => 4, 'borderColor' => '999999', 'cellMargin' => 80]);
                $tocTable->addRow();
                $tocTable->addCell(1500)->addText('S.No', ['bold' => true, 'name' => 'Times New Roman', 'size' => 11]);
                $tocTable->addCell(7500)->addText('Section / Chapter Title', ['bold' => true, 'name' => 'Times New Roman', 'size' => 11]);
                foreach ($chapters as $cIdx => $cItem) {
                    $tocTable->addRow();
                    $tocTable->addCell(1500)->addText((string) ($cIdx + 1), ['name' => 'Times New Roman', 'size' => 11]);
                    $tocTable->addCell(7500)->addText($cItem->title, ['name' => 'Times New Roman', 'size' => 11]);
                }
                continue;
            }

            // Ensure chapter heading is registered for Word TOC when body lacks <h1>
            $html = (string) $chapter->content_html;
            if (!preg_match('/<h1\b/i', $html) && $idx > 0) {
                $section->addTitle($chapter->title, 1);
            }

            $this->appendHtmlToSection($section, $html);
        }

        $tempPath = storage_path('app/private/tmp_doc_' . $document->id . '_' . uniqid() . '.docx');
        if (!is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tempPath);

        return $tempPath;
    }

    private function appendHtmlToSection($section, string $html): void
    {
        if (trim($html) === '') {
            return;
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $root = $dom->getElementById('root');
        if (!$root) {
            $section->addText(strip_tags($html), ['name' => 'Times New Roman', 'size' => 12]);
            return;
        }

        foreach ($root->childNodes as $node) {
            $this->processNode($section, $node);
        }
    }

    private function processNode($section, DOMNode $node): void
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            $text = trim($node->textContent);
            if ($text !== '') {
                $section->addText($text, ['name' => 'Times New Roman', 'size' => 12], ['alignment' => Jc::BOTH, 'lineHeight' => 1.5]);
            }
            return;
        }

        if (!$node instanceof DOMElement) {
            return;
        }

        $tag = strtolower($node->tagName);

        if ($node->getAttribute('data-page-break') === 'true' || $tag === 'hr') {
            $section->addPageBreak();
            return;
        }

        if ($tag === 'h1') {
            $section->addTitle(trim($node->textContent), 1);
            return;
        }
        if ($tag === 'h2') {
            $section->addTitle(trim($node->textContent), 2);
            return;
        }
        if ($tag === 'h3') {
            $section->addTitle(trim($node->textContent), 3);
            return;
        }

        if ($tag === 'ul' || $tag === 'ol') {
            $listStyle = $tag === 'ol'
                ? \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER
                : \PhpOffice\PhpWord\Style\ListItem::TYPE_BULLET_FILLED;
            foreach ($node->childNodes as $li) {
                if ($li instanceof DOMElement && strtolower($li->tagName) === 'li') {
                    $section->addListItem(
                        trim($li->textContent),
                        0,
                        ['name' => 'Times New Roman', 'size' => 12],
                        $listStyle,
                        ['alignment' => Jc::BOTH, 'lineHeight' => 1.5]
                    );
                }
            }
            return;
        }

        if ($tag === 'table') {
            $table = $section->addTable([
                'borderSize' => 6,
                'borderColor' => '000000',
                'cellMargin' => 80,
            ]);
            foreach ($node->getElementsByTagName('tr') as $tr) {
                $table->addRow();
                foreach ($tr->childNodes as $cell) {
                    if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['th', 'td'], true)) {
                        $isHeader = strtolower($cell->tagName) === 'th';
                        $table->addCell(2400)->addText(
                            trim($cell->textContent),
                            ['name' => 'Times New Roman', 'size' => 11, 'bold' => $isHeader],
                            ['alignment' => Jc::LEFT, 'lineHeight' => 1.25]
                        );
                    }
                }
            }
            $section->addTextBreak(1);
            return;
        }

        if ($tag === 'img') {
            $this->embedImage($section, $node->getAttribute('src'));
            return;
        }

        if ($tag === 'div') {
            $align = $this->detectAlignment($node);
            foreach ($node->childNodes as $child) {
                if ($child instanceof DOMElement && in_array(strtolower($child->tagName), ['p', 'h1', 'h2', 'h3', 'table', 'ul', 'ol'], true)) {
                    $this->processNode($section, $child);
                } elseif ($child->nodeType === XML_TEXT_NODE && trim($child->textContent) !== '') {
                    $section->addText(trim($child->textContent), ['name' => 'Times New Roman', 'size' => 12], ['alignment' => $align, 'lineHeight' => 1.5]);
                } elseif ($child instanceof DOMElement) {
                    $this->processNode($section, $child);
                }
            }
            return;
        }

        if ($tag === 'p') {
            // Check if paragraph wraps an image
            $imgs = $node->getElementsByTagName('img');
            if ($imgs->length > 0) {
                foreach ($imgs as $img) {
                    $this->embedImage($section, $img->getAttribute('src'));
                }
                return;
            }
            $align = $this->detectAlignment($node);
            $textRun = $section->addTextRun(['alignment' => $align, 'lineHeight' => 1.5, 'spaceAfter' => Converter::pointToTwip(6)]);
            $this->appendInlineNodes($textRun, $node, []);
            return;
        }

        // Generic fallback
        $text = trim($node->textContent);
        if ($text !== '') {
            $section->addText($text, ['name' => 'Times New Roman', 'size' => 12], ['alignment' => Jc::BOTH, 'lineHeight' => 1.5]);
        }
    }

    private function appendInlineNodes($textRun, DOMNode $node, array $style): void
    {
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $content = $child->textContent;
                if ($content !== '') {
                    $textRun->addText($content, array_merge(['name' => 'Times New Roman', 'size' => 12], $style));
                }
            } elseif ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if ($tag === 'br') {
                    $textRun->addTextBreak();
                    continue;
                }
                $nextStyle = $style;
                if (in_array($tag, ['strong', 'b'], true)) {
                    $nextStyle['bold'] = true;
                }
                if (in_array($tag, ['em', 'i'], true)) {
                    $nextStyle['italic'] = true;
                }
                if ($tag === 'u') {
                    $nextStyle['underline'] = 'single';
                }
                $this->appendInlineNodes($textRun, $child, $nextStyle);
            }
        }
    }

    private function detectAlignment(DOMElement $el): string
    {
        $style = strtolower($el->getAttribute('style'));
        if (str_contains($style, 'text-align:center') || str_contains($style, 'text-align: center')) {
            return Jc::CENTER;
        }
        if (str_contains($style, 'text-align:right') || str_contains($style, 'text-align: right')) {
            return Jc::RIGHT;
        }
        if (str_contains($style, 'text-align:left') || str_contains($style, 'text-align: left')) {
            return Jc::LEFT;
        }

        return Jc::BOTH;
    }

    private function embedImage($section, string $src): void
    {
        if ($src === '') {
            return;
        }
        $localPath = null;
        if (preg_match('/\/api\/documents\/images\/([a-zA-Z0-9._-]+)/', $src, $matches)) {
            $candidate = storage_path('app/private/document_images/' . $matches[1]);
            if (file_exists($candidate)) {
                $localPath = $candidate;
            }
        }
        if ($localPath && @getimagesize($localPath)) {
            $section->addImage($localPath, [
                'width' => 400,
                'alignment' => Jc::CENTER,
            ]);
        }
    }
}
