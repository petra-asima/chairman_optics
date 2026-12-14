<?php
/** The caller supplies a validated file and an application-controlled destination. */
function store_uploaded_file(string $temporaryPath, string $directory, string $filename): bool
{
    $directory = rtrim($directory, '/\\');
    if (!is_dir($directory) && !@mkdir($directory, 0755) && !is_dir($directory)) {
        return false;
    }
    return @move_uploaded_file($temporaryPath, $directory . DIRECTORY_SEPARATOR . $filename);
}
