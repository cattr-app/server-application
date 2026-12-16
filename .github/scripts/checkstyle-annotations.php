<?php

// Convert the PHPCS Checkstyle report into GitHub annotations. The calling
// workflow handles PHPCS exit codes; annotations must not change that policy.
if ($argc !== 2 || !is_file($argv[1])) {
    fwrite(STDERR, "Usage: checkstyle-annotations.php REPORT.xml\n");
    exit(2);
}

$report = simplexml_load_file($argv[1], 'SimpleXMLElement', LIBXML_NONET);
if ($report === false || $report->getName() !== 'checkstyle') {
    fwrite(STDERR, "Invalid Checkstyle report\n");
    exit(2);
}

function escapeData(string $value): string
{
    return str_replace(["%", "\r", "\n"], ["%25", "%0D", "%0A"], $value);
}

function escapeProperty(string $value): string
{
    return str_replace([":", ","], ["%3A", "%2C"], escapeData($value));
}

$workspace = rtrim(getenv('GITHUB_WORKSPACE') ?: getcwd(), '/') . '/';
foreach ($report->file as $file) {
    $path = (string) $file['name'];
    if (str_starts_with($path, $workspace)) {
        $path = substr($path, strlen($workspace));
    }
    foreach ($file->error as $entry) {
        $severity = (string) $entry['severity'];
        if (!in_array($severity, ['error', 'warning'], true)) {
            continue;
        }
        printf(
            "::%s file=%s,line=%d,col=%d::%s\n",
            $severity,
            escapeProperty($path),
            max(1, (int) $entry['line']),
            max(1, (int) $entry['column']),
            escapeData((string) $entry['message'])
        );
    }
}
