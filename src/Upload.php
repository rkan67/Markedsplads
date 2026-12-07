<?php
declare(strict_types=1);

/** Sikker billedupload: validerer MIME (finfo), størrelse og indhold, gemmer under tilfældigt navn. */
final class Upload
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    public static function dir(): string
    {
        return ROOT . '/public/uploads';
    }

    /**
     * @return array{saved: string[], errors: string[]}
     */
    public static function handle(string $field, int $maxNew): array
    {
        $saved = [];
        $errors = [];
        if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) {
            return compact('saved', 'errors');
        }
        $maxBytes = (int)env('UPLOAD_MAX_MB', '5') * 1024 * 1024;
        $f = $_FILES[$field];
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        foreach ($f['name'] as $i => $origName) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $label = basename((string)$origName);
            if (count($saved) >= $maxNew) {
                $errors[] = "$label: for mange billeder (maks. $maxNew).";
                continue;
            }
            if ($f['error'][$i] !== UPLOAD_ERR_OK) {
                $errors[] = "$label: upload mislykkedes.";
                continue;
            }
            if ($f['size'][$i] > $maxBytes) {
                $errors[] = "$label: filen er for stor (maks. " . env('UPLOAD_MAX_MB', '5') . ' MB).';
                continue;
            }
            $tmp = $f['tmp_name'][$i];
            if (!is_uploaded_file($tmp)) {
                $errors[] = "$label: ugyldig upload.";
                continue;
            }
            $mime = $finfo->file($tmp);
            if (!isset(self::TYPES[$mime]) || @getimagesize($tmp) === false) {
                $errors[] = "$label: kun JPG, PNG, WEBP og GIF er tilladt.";
                continue;
            }
            $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
            if (!move_uploaded_file($tmp, self::dir() . '/' . $name)) {
                $errors[] = "$label: kunne ikke gemmes.";
                continue;
            }
            @chmod(self::dir() . '/' . $name, 0644);
            $saved[] = $name;
        }
        return compact('saved', 'errors');
    }

    public static function delete(string $filename): void
    {
        if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|gif)$/', $filename)) {
            @unlink(self::dir() . '/' . $filename);
        }
    }
}
