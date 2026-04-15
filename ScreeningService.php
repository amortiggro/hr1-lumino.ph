<?php
$autoloadPath = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
} else {
    // If autoloader is missing, PDF parsing will fail gracefully in the try-catch block of job_apply
}

class ScreeningService
{
    /**
     * Evaluate a resume against job qualifications.
     *
     * @param string $qualifications The job qualifications text.
     * @param string $resumePath The absolute path to the uploaded resume file.
     * @return array ['score' => int, 'feedback' => string]
     */
    public function evaluate($qualifications, $resumePath)
    {
        $text = $this->extractText($resumePath);
        if (!$text) {
            return [
                'score' => 0,
                'feedback' => 'Could not read resume content.'
            ];
        }

        $textLower = strtolower($text);

        // --- 1. SKILLS (30%) ---
        $keywords = $this->extractKeywords($qualifications);
        $skillsMatched = [];
        if (!empty($keywords)) {
            foreach ($keywords as $word) {
                if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $textLower)) {
                    $skillsMatched[] = $word;
                }
            }
            $skillScore = (count($skillsMatched) / count($keywords)) * 100;
        } else {
            $skillScore = 0;
        }

        // --- 2. EXPERIENCE (50%) ---
        $reqExp = $this->extractYearsOfExperience($qualifications);
        $actExp = $this->extractYearsOfExperience($textLower); // naive scan

        $autoDisqualify = false; // Hard failure flag

        if ($reqExp > 0) {
            // Note: This prioritizes Duration over Title. 
            // Example: A "Junior Developer" with 9 years of experience will qualify 
            // for a "Senior" role requiring 5 years, because 9 >= 5.
            if ($actExp >= $reqExp) {
                $expScore = 100;
                $expMsg = "Met required years ($actExp+ years).";
            } else {
                // Strict Disqualification requested:
                $expScore = 0; // Penalize score completely in this section
                $expMsg = "Below requirement ($actExp / $reqExp years). - AUTOMATIC DISQUALIFICATION";
                $autoDisqualify = true;
            }
        } else {
            $expScore = 100; // No specific year requirement found
            $expMsg = "No specific usage of years found in JD.";
        }

        // --- 3. EDUCATION (10%) ---
        $eduKeywords = ['bachelor', 'degree', 'master', 'phd', 'doctorate', 'university', 'college', 'bs', 'ba', 'ms', 'ma', 'mba'];
        $eduFound = [];
        foreach ($eduKeywords as $ek) {
            if (strpos($textLower, $ek) !== false) {
                $eduFound[] = ucfirst($ek);
            }
        }
        $eduScore = (!empty($eduFound)) ? 100 : 0;

        // --- 4. CERTIFICATES (10%) ---
        $certKeywords = ['certificate', 'certification', 'certified', 'license', 'licensed', 'diploma', 'accreditation'];
        $certFound = [];
        foreach ($certKeywords as $ck) {
            if (strpos($textLower, $ck) !== false) {
                $certFound[] = ucfirst($ck);
            }
        }
        $certScore = (!empty($certFound)) ? 100 : 0;

        // --- WEIGHTED TOTAL ---
        // Experience 50, Skills 30, Edu 10, Cert 10
        $finalScore = ($expScore * 0.50) + ($skillScore * 0.30) + ($eduScore * 0.10) + ($certScore * 0.10);
        $finalScore = round($finalScore);

        // Qualification Logic
        if ($autoDisqualify) {
            $isDetailQualified = false;
        } else {
            $isDetailQualified = $finalScore >= 50;
        }

        // --- FEEDBACK GENERATION ---
        if ($autoDisqualify) {
            $feedback = "### Analysis Result: NOT QUALIFIED\n";
            $feedback .= "**Reason:** Candidate does not meet the strict experience requirement of $reqExp years.\n\n";
            $feedback .= "Overall Ranking: **{$finalScore}/100**\n\n";
        } elseif ($isDetailQualified) {
            $feedback = "### Analysis Result: QUALIFIED\n";
            $feedback .= "Overall Ranking: **{$finalScore}/100**\n\n";
        } else {
            $feedback = "### Analysis Result: POSSIBLY NOT QUALIFIED\n";
            $feedback .= "Overall Ranking: **{$finalScore}/100** (Threshold: 50)\n\n";
        }

        $feedback .= "### Detailed Breakdown:\n";

        // Experience
        $feedback .= "**1. Experience (50%):** " . $expMsg . "\n";

        // Skills
        $feedback .= "**2. Skills (30%):** ";
        if (!empty($skillsMatched)) {
            $feedback .= "Matched " . count($skillsMatched) . " keywords.\n";
            $feedback .= "- Top matches: " . implode(', ', array_slice($skillsMatched, 0, 10)) . "\n";
        } else {
            $feedback .= "No specific skills matched.\n";
        }

        // Education
        $feedback .= "**3. Education (10%):** ";
        if (!empty($eduFound)) {
            $feedback .= "Found keywords: " . implode(', ', array_unique($eduFound)) . "\n";
        } else {
            $feedback .= "No education keywords found.\n";
        }

        // Certificates
        $feedback .= "**4. Certificates (10%):** ";
        if (!empty($certFound)) {
            $feedback .= "Found: " . implode(', ', array_unique($certFound)) . "\n";
        } else {
            $feedback .= "No certification keywords found.\n";
        }

        $feedback .= "\n**Note:** AI analysis is keyword-based. Please review document manually.";

        return [
            'score' => (int) $finalScore,
            'is_qualified' => $isDetailQualified,
            'feedback' => $feedback
        ];
    }

    private function extractYearsOfExperience($text)
    {
        // Look for patterns like "5 years", "5+ years", "five years"
        // Return maximum found to be safe, or 0 if none
        $matches = [];
        $maxYears = 0;

        // Digit based: "5 years", "10+ years"
        if (preg_match_all('/(\d+)\+?\s*years?/i', $text, $matches)) {
            foreach ($matches[1] as $y) {
                if ($y > $maxYears && $y < 50) { // filter realistic
                    $maxYears = $y;
                }
            }
        }

        // Word based: "five years", "ten years" (basic 1-10)
        $map = [
            'one' => 1,
            'two' => 2,
            'three' => 3,
            'four' => 4,
            'five' => 5,
            'six' => 6,
            'seven' => 7,
            'eight' => 8,
            'nine' => 9,
            'ten' => 10,
            'eleven' => 11,
            'twelve' => 12,
            'thirteen' => 13,
            'fourteen' => 14,
            'fifteen' => 15,
            'sixteen' => 16,
            'seventeen' => 17,
            'eighteen' => 18,
            'nineteen' => 19,
            'twenty' => 20
        ];

        foreach ($map as $word => $num) {
            if (strpos($text, "$word years") !== false) {
                if ($num > $maxYears)
                    $maxYears = $num;
            }
        }

        return $maxYears;
    }

    private function extractText($filePath)
    {
        if (!file_exists($filePath)) {
            return '';
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        try {
            if ($extension === 'pdf') {
                return $this->extractPdf($filePath);
            } elseif ($extension === 'docx') {
                return $this->extractDocx($filePath);
            } else {
                // Fallback for txt/others
                return file_get_contents($filePath);
            }
        } catch (Exception $e) {
            return ''; // Fail silently or log
        }
    }

    private function extractPdf($filePath)
    {
        // Requires: composer require smalot/pdfparser
        if (class_exists('Smalot\PdfParser\Parser')) {
            $parser = new \Smalot\PdfParser\Parser();
            $pdf = $parser->parseFile($filePath);
            return $pdf->getText();
        }
        return '';
    }

    private function extractDocx($filePath)
    {
        $content = '';
        $zip = new ZipArchive;

        if ($zip->open($filePath) === true) {
            // Check for document.xml
            if (($index = $zip->locateName('word/document.xml')) !== false) {
                $data = $zip->getFromIndex($index);
                $zip->close();

                // Load XML
                $xml = new DOMDocument();
                $xml->loadXML($data, LIBXML_NOENT | LIBXML_XINCLUDE | LIBXML_NOERROR | LIBXML_NOWARNING);

                // Naive strip tags - preserves text content
                return strip_tags($xml->saveXML());
            }
            $zip->close();
        }
        return $content;
    }

    private function extractKeywords($text)
    {
        // Simple tokenizer: remove punctuation, split by spaces
        // Filter out common stop words (very basic list)
        $stopWords = [
            'the',
            'and',
            'for',
            'that',
            'this',
            'with',
            'have',
            'from',
            'your',
            'will',
            'must',
            'should',
            'able',
            'knowledge',
            'experience',
            'proficiency',
            'proficient',
            'understanding',
            'skills',
            'strong',
            'good',
            'excellent',
            'of',
            'in',
            'to',
            'a',
            'an',
            'be',
            'or',
            'years',
            'job',
            'work',
            'required',
            'requirements',
            'qualification',
            'qualifications',
            'candidates'
        ];

        $clean = preg_replace('/[^a-zA-Z0-9\s]/', ' ', strtolower($text));
        $words = explode(' ', $clean);

        $keywords = [];
        foreach ($words as $w) {
            $w = trim($w);
            if (strlen($w) > 1 && !in_array($w, $stopWords)) {
                $keywords[] = $w;
            }
        }

        return array_unique($keywords);
    }
}
?>