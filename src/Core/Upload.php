<?php

declare(strict_types=1);

/**
 * Upload seguro de imagens com validação real via getimagesize + finfo + whitelist.
 */
final class Upload
{
    private const ALLOWED_MIMES = [
        'image/png'  => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];

    /**
     * @return string|null Caminho público (ex: /media/{id}) ou null se nenhum arquivo enviado.
     */
    public static function image(array $file, string $subDir, int $maxBytes, ?PDO $pdo = null): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Erro no upload do arquivo (código ' . (int) $file['error'] . ').');
        }

        $tmp = $file['tmp_name'] ?? '';
        if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('Arquivo de upload inválido.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            $mb = round($maxBytes / (1024 * 1024), 1);
            throw new RuntimeException("Imagem excede o limite permitido de {$mb}MB.");
        }

        $imgInfo = @getimagesize($tmp);
        if ($imgInfo === false || empty($imgInfo['mime'])) {
            throw new RuntimeException('O arquivo enviado não é uma imagem válida.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($tmp);

        if (!isset(self::ALLOWED_MIMES[$imgInfo['mime']]) || $detectedMime !== $imgInfo['mime']) {
            throw new RuntimeException('Formato não permitido. Use apenas PNG, JPG ou WEBP.');
        }

        if ($pdo !== null) {
            $bytes = file_get_contents($tmp);
            if ($bytes === false) {
                throw new RuntimeException('Falha ao ler arquivo enviado.');
            }
            $id = bin2hex(random_bytes(16));
            $stmt = $pdo->prepare('INSERT INTO media_files (id, mime_type, data) VALUES (:id, :mime, :data)');
            $stmt->bindValue(':id', $id, PDO::PARAM_STR);
            $stmt->bindValue(':mime', $detectedMime, PDO::PARAM_STR);
            $stmt->bindValue(':data', $bytes, PDO::PARAM_LOB);
            $stmt->execute();
            return '/media/' . $id;
        }

        $ext = self::ALLOWED_MIMES[$detectedMime];
        $safeSubDir = preg_replace('/[^a-z0-9_-]/i', '', $subDir) ?: 'misc';
        $targetDir = __DIR__ . '/../../public/uploads/' . $safeSubDir;

        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Não foi possível criar diretório de uploads.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $targetDir . '/' . $filename;

        if (!move_uploaded_file($tmp, $destPath)) {
            throw new RuntimeException('Falha ao salvar imagem no servidor.');
        }

        return '/uploads/' . $safeSubDir . '/' . $filename;
    }
}
