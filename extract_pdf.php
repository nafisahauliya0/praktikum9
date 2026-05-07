<?php
// Try to extract text from PDF using a simple approach
$pdfFile = 'C:/xampp/htdocs/Soal 4901 (1).pdf';
$content = file_get_contents($pdfFile);

// Method: Look for BT/ET text blocks in decompressed streams
preg_match_all('/stream(.*?)endstream/s', $content, $streams);

$allText = [];
foreach ($streams[1] as $stream) {
    $stream = trim($stream);
    
    // Try to decompress
    $decoded = @gzuncompress($stream);
    if (!$decoded) {
        $decoded = @gzinflate($stream);
    }
    if (!$decoded) {
        // Try removing first 2 bytes (zlib header)
        $decoded = @gzinflate(substr($stream, 2));
    }
    
    if ($decoded) {
        // Look for text in BT...ET blocks
        preg_match_all('/BT\s*(.*?)\s*ET/s', $decoded, $btBlocks);
        foreach ($btBlocks[1] as $block) {
            // Extract text from Tj
            preg_match_all('/\((.*?)\)\s*Tj/s', $block, $tj);
            foreach ($tj[1] as $t) {
                $allText[] = $t;
            }
            // Extract text from TJ arrays
            preg_match_all('/\[(.*?)\]\s*TJ/s', $block, $tjArr);
            foreach ($tjArr[1] as $arr) {
                preg_match_all('/\((.*?)\)/', $arr, $inner);
                $allText[] = implode('', $inner[1]);
            }
        }
    }
}

// Output unique text lines
$output = implode("\n", $allText);
// Clean up
$output = preg_replace('/\n{3,}/', "\n\n", $output);
echo $output;
