<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use TCPDF;

class PDFController extends Controller
{
    private function translate($text, $lang = 'en')
    {
        $translations = include(storage_path('app/public/translations.php'));
        return $translations[$text][$lang] ?? $text;
    }
    public function generatePDF()
    {
        $json_path = storage_path('app/public/report_data.json');
        $data = json_decode(file_get_contents($json_path), true);
        $pdf = new TCPDF($data['meta']['orientation'] ?? 'P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetTitle($this->translate($data['meta']['title'] ?? 'Report', 'ur'));
        $pdf->AddPage();
        $pdf->SetFont('freeserif', '', 12);
        $pdf->setRTL(false);
        foreach ($data['header']['items'] as $item) {
            $pdf->Write(6, $this->translate($item['value'] ?? '', 'ur'), '', 0, 'L', true, 0, false, false, 0);
        }
        if (!empty($data['hero_section']['enabled'])) {
            foreach ($data['hero_section']['items'] ?? [] as $item) {
                $pdf->Write(6, $this->translate($item['value'] ?? '', 'ur'), '', 0, 'L', true, 0, false, false, 0);
            }
        }
        $pdf->Ln(5);
        $pdf->setRTL(true);
        $pdf->SetFont('freeserif', 'B', 12);
        $table_html = '<table border="1" cellpadding="4"><tr>';
        if ($data['body']['table']['title']) {
            $pdf->SetFont('freeserif', 'B', 14);
            $pdf->Write(1, $this->translate($data['body']['table']['title'], 'ur'));
            $pdf->Ln(8);
        }
        foreach ($data['body']['table']['headers'] ?? [] as $header) {
            $table_html .= '<th>' . $this->translate($header['label'] ?? '', 'ur') . '</th>';
        }
        $table_html .= '</tr>';
        $pdf->SetFont('freeserif', '', 12);
        foreach ($data['body']['table']['rows'] ?? [] as $row) {
            $table_html .= '<tr>';
            foreach ($data['body']['table']['headers'] ?? [] as $header) {
                $key = $header['key'] ?? '';
                $table_html .= '<td>' . $this->translate($row[$key] ?? '', 'ur') . '</td>';
            }
            $table_html .= '</tr>';
        }
        $table_html .= '</table>';
        $pdf->writeHTML($table_html, true, false, false, false, '');
        $pdf->setRTL(false);
        $pdf->Ln(5);
        foreach ($data['subfooter'] ?? [] as $item) {
            if (($item['type'] ?? '') === 'text') {
                $pdf->Write(6, $this->translate($item['value'] ?? '', 'ur'), '', 0, 'C', true, 0, false, false, 0);
            }
        }
        foreach ($data['footer']['items'] ?? [] as $item) {
            if (($item['type'] ?? '') === 'text') {
                $pdf->Write(6, $this->translate($item['value'] ?? '', 'ur'), '', 0, 'C', true, 0, false, false, 0);
            }
        }
        $pdf->Output('report.pdf', 'I');
    }
    public function dynamic_translate($text, $lang = 'en')
    {
        $translations = include(storage_path('app/public/formtranslation.php'));
        return $translations[$text][$lang] ?? $text;
    }
    function dynamic_form()
    {
        $json_path = storage_path('app/public/form.json');
        $form_data = json_decode(file_get_contents($json_path), true);
        $html = '<form method="POST" action="/submit-form">';
        $html .= csrf_field();
        $title = $this->dynamic_translate($form_data['form_title'], 'ur');
        $html .= "<h1>{$title}</h1>";
        foreach ($form_data['fields'] as $field) {
            $label = $this->dynamic_translate($field['label'], 'ur');
            $html .= "<label>{$label}</label><br>";
            if ($field['type'] == 'textarea') {
                $html .= "<textarea name='{$field['name']}'></textarea><br><br>";
                continue;
            }
            if ($field['type'] == 'radio') {
                foreach ($field['options'] as $option) {
                    $translatedOption = $this->dynamic_translate($option, 'fr');
                    $html .= "<input type='radio' name='{$field['name']}' value='{$option}'> {$translatedOption}<br>";
                }
                $html .= "<br>";
            }
            $html .= "<input type='{$field['type']}' name='{$field['name']}'><br><br>";
        }
        $submitText = $this->dynamic_translate($form_data['submit_text'], 'fr');
        $html .= "<button type='submit'>{$submitText}</button>";
        $html .= "</form>";
        return $html;
    }
    public function generateFormPDF(Request $request)
    {
        $formData = $request->all();
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetTitle('Employee Form');
        $pdf->AddPage();
        $pdf->SetFont('freeserif', '', 12);
        $pdf->setRTL(true);
        $html = '<h1>Employee Form</h1><br>';
        foreach ($formData as $key => $value) {
            if ($key == '_token') continue;
            $label = $this->dynamic_translate(ucwords(str_replace('_', ' ', $key)), 'ur');
            $html .= "<b>{$label}:</b> {$value}<br><br>";
        }
        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->AddPage();
        $pdf->SetFont('freeserif', '', 12);
        $pdf->setRTL(false);
        $emp = '<h1>My Name is Abdul Islam</h1><br><p>I am working in php laravel</p>';
        $pdf->writeHTML($emp, true, false, true, false, '');
        $pdf->Ln(4);
        $summy = '<p>PHP Laravel is a free, open-source PHP web application framework known for its elegant syntax and robust set of tools following the model-view-controller (MVC) architectural pattern.
        It provides features like Eloquent ORM for database interaction, built-in authentication services, and an extensive ecosystem of official packages and extensions</p>';
        $pdf->writeHTML($summy, true, false, true, false, '');
        $skill = '<h3>Skills</h3><ul><li>Development</li><li>Software</li><li>Agile</li><ul><br>
        <p>This is my work experience. </p>';
        $pdf->setFontSize(13);
        $pdf->writeHTML($skill, false, false, false, false, '');
        $pdf->Output('Employee_Form.pdf', 'I');
    }
}
