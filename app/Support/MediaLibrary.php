<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaLibrary
{
    public static function upload(UploadedFile $file): string
    {
        $size = getimagesize($file->getRealPath());
        if (! $size || $size[0] * $size[1] > 16000000) {
            throw ValidationException::withMessages(['images' => 'Ảnh tối đa 16 triệu điểm ảnh. Hãy giảm kích thước ảnh rồi tải lại.']);
        }
        if (! extension_loaded('gd')) {
            $name = Str::uuid().'.'.$file->extension();
            $file->move(public_path('upload'), $name);

            return $name;
        }
        $source = imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $source) {
            throw ValidationException::withMessages(['images' => 'Không đọc được ảnh. Hãy xuất lại ảnh JPEG, PNG hoặc WebP.']);
        }
        $ratio = min(1, 2000 / max($size[0], $size[1]));
        $width = max(1, (int) round($size[0] * $ratio));
        $height = max(1, (int) round($size[1] * $ratio));
        $target = imagecreatetruecolor($width, $height);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);
        $name = Str::uuid().'.webp';
        try {
            if (! imagewebp($target, public_path('upload/'.$name), 84)) {
                throw new \RuntimeException('Không lưu được ảnh.');
            }
        } finally {
            imagedestroy($source);
            imagedestroy($target);
        }

        return $name;
    }
}
