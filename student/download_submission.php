<?php
session_start();
include '../db.php';
require_once '../tcpdf/tcpdf.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login_form.php?role=student");
    exit();
}

$student_id = $_SESSION['user_id'];
$assignment_id = $_GET['assignment_id'] ?? null;
if (!$assignment_id) die("Assignment ID is required.");

// Fetch assignment details
$assignmentStmt = $pdo->prepare("SELECT assignment_name, course_id FROM assignment WHERE assignment_id=?");
$assignmentStmt->execute([$assignment_id]);
$assignment = $assignmentStmt->fetch();
if (!$assignment) die("Assignment not found.");

// Fetch course name
$courseStmt = $pdo->prepare("SELECT course_name FROM course WHERE course_id=?");
$courseStmt->execute([$assignment['course_id']]);
$course = $courseStmt->fetch();
$course_name = $course['course_name'] ?? '';

// Fetch questions and student's answers
$answersStmt = $pdo->prepare("
    SELECT aq.question_title, aq.question_description, sa.answer_text, sa.output_text, sa.output_image, sa.output_file
    FROM assignment_questions aq
    LEFT JOIN student_answers sa 
        ON aq.assignment_question_id = sa.assignment_question_id 
        AND sa.student_user_id = ?
    WHERE aq.assignment_id=?
    ORDER BY aq.assignment_question_id ASC
");
$answersStmt->execute([$student_id, $assignment_id]);
$answers = $answersStmt->fetchAll();
if (empty($answers)) die("No answers found to generate PDF.");

// Create PDF
$pdf = new \TCPDF();
$pdf->SetCreator('Smart Lab');
$pdf->SetAuthor('Smart Lab');
$pdf->SetTitle('Assignment Submission');
$pdf->SetMargins(15, 20, 15);
$pdf->SetAutoPageBreak(true, 20);

// Header
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Add footer with page numbers
class MYPDF extends \TCPDF {
    public $course_name = '';
    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 9);
        $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().' of '.$this->getAliasNbPages(), 0, 0, 'C');
    }
}

$pdf = new MYPDF();
$pdf->course_name = $course_name;
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 12);

// Header with course
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 8, 'Course: '.$course_name, 0, 1, 'L');
$pdf->Ln(5);

// Loop through questions
foreach ($answers as $idx => $ans) {
    if($idx > 0) $pdf->AddPage();

    $qText = $ans['question_description'] ?: $ans['question_title'] ?: 'Untitled Question';

    // Question Title
    $pdf->SetFont('helvetica', 'B', 13);
    $pdf->MultiCell(0, 7, 'Question '.($idx+1).': '.$qText, 0, 'L', 0, 1);
    $pdf->Ln(2);

    // Answer Text
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 6, 'Answer:', 0, 1);
    $pdf->SetFont('courier', '', 11);
    $pdf->MultiCell(0, 6, $ans['answer_text'] ?: 'No answer submitted.', 0, 'L', 0, 1);
    $pdf->Ln(2);

    // Output Text
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 6, 'Output:', 0, 1);
    $pdf->SetFont('courier', '', 11);
    $pdf->MultiCell(0, 6, $ans['output_text'] ?: 'No output text.', 0, 'L', 0, 1);
    $pdf->Ln(2);

    // Main Output Image
    if (!empty($ans['output_image']) && file_exists('../'.$ans['output_image'])) {
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 6, 'Output Image:', 0, 1);
        $pdf->Ln(1);
        $pdf->Image('../'.$ans['output_image'], '', '', 120, 0, '', '', '', false, 300, '', false, false, 0, false, false, false);
        $pdf->Ln(5);
    }

    // Uploaded Files
    if (!empty($ans['output_file'])) {
        $files = json_decode($ans['output_file'], true) ?: [];
        $files = array_filter($files);
        if(!empty($files)){
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell(0,6,'Uploaded Files:',0,1);
            $pdf->SetFont('helvetica', '', 11);

            $x = $pdf->GetX();
            $y = $pdf->GetY();
            $thumbWidth = 60;
            $spacing = 5;

            foreach($files as $file){
                $filePath = '../'.$file;
                if(file_exists($filePath)){
                    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                    if(in_array($ext, ['jpg','jpeg','png','gif','webp'])){
                        $pdf->Image($filePath, $x, $y, $thumbWidth, 0, '', '', '', false, 150, '', false, false, 0, false, false, false);
                        $x += $thumbWidth + $spacing;
                        if($x + $thumbWidth > $pdf->getPageWidth() - 20){
                            $x = $pdf->GetX();
                            $y += 60 + $spacing;
                        }
                    } else {
                        $pdf->Write(6, 'File: '.basename($file), '../'.$file, false, 'L', true);
                    }
                }
            }
            $pdf->Ln(35); // space after thumbnails
        }
    }

    $pdf->Ln(5);
}

// Output PDF
$pdf->Output('Assignment_Submission.pdf', 'I');
