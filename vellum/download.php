<?php
/**
 * VELLUM — Step 4: PDF export.
 * Builds the document from the signed-in user's own record only.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/pdf_document.php';

$user = require_login();
$b = load_biodata((int)$user['id']);
$prefs = get_prefs((int)$user['id']);

if (empty($b['id'])) {
    flash('warn', 'Add your details before downloading a PDF.');
    redirect('biodata.php');
}

$pdf = vellum_pdf($b, $prefs);

$slug = preg_replace('/[^A-Za-z0-9]+/', '-', (string)$b['full_name']);
$slug = trim($slug, '-') ?: 'Bio-data';

$pdf->send('Vellum-Bio-data-' . $slug . '.pdf');
