<?php

if (! function_exists('touch')) {
    function touch(string $path, ?int $mtime = null, ?int $atime = null): bool
    {
        if ($path === '') {
            return false;
        }

        $directory = dirname($path);

        if ($directory !== '.' && ! is_dir($directory) && ! @mkdir($directory, 0777, true) && ! is_dir($directory)) {
            return false;
        }

        if (! file_exists($path)) {
            $handle = @fopen($path, 'ab');

            if ($handle === false) {
                return false;
            }

            fclose($handle);
        }

        return true;
    }
}
