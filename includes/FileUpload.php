<?php
/**
 * Dosya Upload Helper Sınıfı
 */
class FileUpload {
    
    private static $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    private static $maxSize = 5 * 1024 * 1024; // 5MB
    
    /**
     * Resim yükle ve boyutlandır
     */
    public static function uploadImage($file, $folder = 'posts', $maxWidth = 1200, $maxHeight = 1200) {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Dosya yükleme hatası'];
        }
        
        if ($file['size'] > self::$maxSize) {
            return ['success' => false, 'error' => 'Dosya çok büyük (max 5MB)'];
        }
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, self::$allowedTypes)) {
            return ['success' => false, 'error' => 'Geçersiz dosya tipi'];
        }
        
        // Benzersiz dosya adı oluştur
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '_' . time() . '.' . $extension;
        $uploadPath = __DIR__ . '/../uploads/' . $folder . '/' . $filename;
        
        // Resmi yükle ve boyutlandır
        $image = null;
        switch ($mimeType) {
            case 'image/jpeg':
                $image = imagecreatefromjpeg($file['tmp_name']);
                break;
            case 'image/png':
                $image = imagecreatefrompng($file['tmp_name']);
                break;
            case 'image/gif':
                $image = imagecreatefromgif($file['tmp_name']);
                break;
            case 'image/webp':
                $image = imagecreatefromwebp($file['tmp_name']);
                break;
        }
        
        if (!$image) {
            return ['success' => false, 'error' => 'Resim işlenemedi'];
        }
        
        // Orijinal boyutlar
        $width = imagesx($image);
        $height = imagesy($image);
        
        // Yeni boyutları hesapla (oran korunarak)
        if ($width > $maxWidth || $height > $maxHeight) {
            $ratio = min($maxWidth / $width, $maxHeight / $height);
            $newWidth = (int)($width * $ratio);
            $newHeight = (int)($height * $ratio);
            
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            
            // PNG ve GIF için şeffaflık koru
            if ($mimeType === 'image/png' || $mimeType === 'image/gif') {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
            }
            
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $resized;
        }
        
        // Dosyayı kaydet
        $saved = false;
        switch ($mimeType) {
            case 'image/jpeg':
                $saved = imagejpeg($image, $uploadPath, 90);
                break;
            case 'image/png':
                $saved = imagepng($image, $uploadPath, 8);
                break;
            case 'image/gif':
                $saved = imagegif($image, $uploadPath);
                break;
            case 'image/webp':
                $saved = imagewebp($image, $uploadPath, 90);
                break;
        }
        
        imagedestroy($image);
        
        if ($saved) {
            return [
                'success' => true,
                'filename' => $filename,
                'path' => 'uploads/' . $folder . '/' . $filename
            ];
        }
        
        return ['success' => false, 'error' => 'Dosya kaydedilemedi'];
    }
    
    /**
     * Eski dosyayı sil
     */
    public static function deleteFile($path) {
        if ($path && file_exists(__DIR__ . '/../' . $path)) {
            unlink(__DIR__ . '/../' . $path);
        }
    }
}
