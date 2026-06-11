<?php
// app/Helpers/SimplePDF.php

namespace App\Helpers;

class SimplePDF {
    private $objects = [];
    private $offsets = [];
    private $pages = [];
    private $fontObjId;

    public function __construct() {
        // Reserve object 1 for Catalog, 2 for Pages
        $this->objects[1] = null;
        $this->objects[2] = null;
    }

    private function newObject($data) {
        $id = count($this->objects) + 1;
        $this->objects[$id] = $data;
        return $id;
    }

    private function escape($txt) {
        if (function_exists('iconv')) {
            $txt = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $txt);
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $txt);
    }

    /**
     * Generate PDF binary content.
     *
     * @param string $title Page title
     * @param array $columns Format: ['db_field' => ['label' => 'Display Label', 'width' => char_width]]
     * @param array $rows Array of associative arrays representing DB rows
     * @return string PDF content
     */
    public function generate($title, $columns, $rows) {
        // Create Courier Font object (monospace is crucial for tabular reports)
        $this->fontObjId = $this->newObject("<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>");

        $rowsPerPage = 60;
        $chunks = array_chunk($rows, $rowsPerPage);
        if (empty($chunks)) {
            $chunks = [[]]; // At least one empty page
        }

        $totalPageCount = count($chunks);
        $generatedAt = date('Y-m-d H:i:s');

        // We need to keep track of content object IDs and page object IDs
        $pageIds = [];

        foreach ($chunks as $pageIndex => $pageRows) {
            $stream = "BT\n";
            $stream .= "/F1 8.5 Tf\n";
            $stream .= "11 TL\n";
            $stream .= "40 790 Td\n";
            
            // Header: Title
            $stream .= "(" . $this->escape($title) . ") Tj T*\n";
            // Header: Date Generated
            $stream .= "(Generated: " . $this->escape($generatedAt) . ") Tj T*\n";
            // Header: Divider
            $stream .= "(" . str_repeat('=', 100) . ") Tj T*\n";
            $stream .= "T*\n"; // empty line

            // Column Headers
            $headerLine = "";
            foreach ($columns as $field => $meta) {
                $w = $meta['width'];
                $label = $meta['label'];
                $headerLine .= str_pad(substr($label, 0, $w - 1), $w);
            }
            // Pad or truncate headerLine to exactly 100 characters
            $headerLine = str_pad(substr($headerLine, 0, 100), 100);
            $stream .= "(" . $this->escape($headerLine) . ") Tj T*\n";
            $stream .= "(" . str_repeat('-', 100) . ") Tj T*\n";

            // Data Rows
            foreach ($pageRows as $row) {
                $rowLine = "";
                foreach ($columns as $field => $meta) {
                    $w = $meta['width'];
                    // Fallback for user relationships
                    $val = '';
                    if (isset($row[$field])) {
                        $val = (string)$row[$field];
                    }
                    $rowLine .= str_pad(substr($val, 0, $w - 1), $w);
                }
                $rowLine = str_pad(substr($rowLine, 0, 100), 100);
                $stream .= "(" . $this->escape($rowLine) . ") Tj T*\n";
            }
            $stream .= "ET\n";

            // Footer text block
            $stream .= "BT\n";
            $stream .= "/F1 8.5 Tf\n";
            $stream .= "40 30 Td\n";
            $stream .= "(Page " . ($pageIndex + 1) . " of " . $totalPageCount . ") Tj\n";
            $stream .= "ET";

            // Content Stream Object
            $contentId = $this->newObject("<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream");

            // Page Object (will be saved in catalog kids later)
            // Page object placeholder (we'll overwrite or resolve references)
            $pageIds[] = $contentId;
        }

        // Now create Page objects pointing to their content streams
        $createdPageObjIds = [];
        foreach ($pageIds as $cId) {
            $pageId = $this->newObject("<< /Type /Page /Parent 2 0 R /Resources << /Font << /F1 {$this->fontObjId} 0 R >> >> /Contents $cId 0 R /MediaBox [0 0 595.28 841.89] >>");
            $createdPageObjIds[] = $pageId;
        }

        // Update Catalog and Pages objects
        $kids = "[";
        foreach ($createdPageObjIds as $pId) {
            $kids .= "$pId 0 R ";
        }
        $kids = rtrim($kids) . "]";

        $this->objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $this->objects[2] = "<< /Type /Pages /Kids $kids /Count " . count($createdPageObjIds) . " >>";

        // Build PDF file content
        $output = "%PDF-1.4\n";
        foreach ($this->objects as $id => $data) {
            $this->offsets[$id] = strlen($output);
            $output .= "$id 0 obj\n$data\nendobj\n";
        }

        // Xref
        $xrefOffset = strlen($output);
        $output .= "xref\n";
        $output .= "0 " . (count($this->objects) + 1) . "\n";
        $output .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($this->objects); $i++) {
            $output .= sprintf("%010d 00000 n \n", $this->offsets[$i]);
        }

        $output .= "trailer\n";
        $output .= "<< /Size " . (count($this->objects) + 1) . " /Root 1 0 R >>\n";
        $output .= "startxref\n";
        $output .= $xrefOffset . "\n";
        $output .= "%%EOF\n";

        return $output;
    }
}
