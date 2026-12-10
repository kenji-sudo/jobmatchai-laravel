<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;
use ZipArchive;

trait BuildsResumes
{
    /** Builds a minimal, valid DOCX in memory with one paragraph per line. */
    protected function docx(string $name, array $lines): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $body = implode('', array_map(fn ($l) => '<w:p><w:r><w:t xml:space="preserve">'.htmlspecialchars($l, ENT_XML1).'</w:t></w:r></w:p>', $lines));
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$body.'</w:body></w:document>');
        $zip->close();

        return new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);
    }

    protected function itResumeLines(): array
    {
        return [
            'Juan Dela Cruz',
            'juan.delacruz@example.com | 0917 123 4567 | 12 Sampaguita St, Quezon City',
            'Skills',
            'PHP, Laravel, MySQL, JS, Git, HTML, CSS, IT Support, troubleshooting',
            'Experience',
            'Intern, help desk at ACME Corp: technical support and networking tasks',
            'Certifications',
            'CompTIA A+',
            'Strong communication and teamwork.',
        ];
    }
}
