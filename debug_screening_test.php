<?php
require_once 'ScreeningService.php';

echo "<h2>Testing ScreeningService</h2>";

$service = new ScreeningService();

// Test Case 1: Exact Match
$qualifications = "PHP, MySQL, JavaScript";
$resumeContent = "I am a developer with skills in PHP, MySQL, and JavaScript.";
$tempFile = tempnam(sys_get_temp_dir(), 'test_resume');
file_put_contents($tempFile, $resumeContent);

echo "<h3>Test Case 1: High Match</h3>";
echo "Qualifications: $qualifications<br>";
echo "Resume: $resumeContent<br>";
$result = $service->evaluate($qualifications, $tempFile);
echo "Score: " . $result['score'] . "% (Expected ~100%)<br>";
echo "Feedback: " . $result['feedback'] . "<br>";
unlink($tempFile);

// Test Case 2: Partial Match
$qualifications = "Python, Django, AWS, React";
$resumeContent = "I know Python and AWS, but not the others.";
$tempFile = tempnam(sys_get_temp_dir(), 'test_resume_2');
file_put_contents($tempFile, $resumeContent);

echo "<h3>Test Case 2: Partial Match</h3>";
echo "Qualifications: $qualifications<br>";
echo "Resume: $resumeContent<br>";
$result = $service->evaluate($qualifications, $tempFile);
echo "Score: " . $result['score'] . "% (Expected ~50%)<br>";
echo "Feedback: " . $result['feedback'] . "<br>";
unlink($tempFile);

// Test Case 3: No Match
$qualifications = "Java, Spring Boot";
$resumeContent = "I am a chef.";
$tempFile = tempnam(sys_get_temp_dir(), 'test_resume_3');
file_put_contents($tempFile, $resumeContent);

echo "<h3>Test Case 3: No Match</h3>";
echo "Qualifications: $qualifications<br>";
echo "Resume: $resumeContent<br>";
$result = $service->evaluate($qualifications, $tempFile);
echo "Score: " . $result['score'] . "% (Expected 0%)<br>";
echo "Feedback: " . $result['feedback'] . "<br>";
unlink($tempFile);
?>