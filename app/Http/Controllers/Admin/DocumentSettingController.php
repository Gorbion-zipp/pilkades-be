<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class DocumentSettingController extends Controller
{
    public function show(): JsonResponse
    {
        $setting = DocumentSetting::current();

        return response()->json([
            'settings' => $setting->toApi(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kop_title' => 'nullable|string|max:255',
            'kop_subtitle' => 'nullable|string|max:255',
            'kop_address' => 'nullable|string|max:255',
            'signer_name' => 'nullable|string|max:255',
            'signer_role' => 'nullable|string|max:255',
            'sign_location' => 'nullable|string|max:120',
            'stamp_text' => 'nullable|string|max:120',
            'kop_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'template_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:6144',
            'stamp_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'signature_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'remove_kop_image' => 'nullable|boolean',
            'remove_template_image' => 'nullable|boolean',
            'remove_stamp_image' => 'nullable|boolean',
            'remove_signature_image' => 'nullable|boolean',
        ]);

        $setting = DocumentSetting::current();

        $updates = [
            'kop_title' => $data['kop_title'] ?? $setting->kop_title,
            'kop_subtitle' => $data['kop_subtitle'] ?? $setting->kop_subtitle,
            'kop_address' => $data['kop_address'] ?? $setting->kop_address,
            'signer_name' => $data['signer_name'] ?? $setting->signer_name,
            'signer_role' => $data['signer_role'] ?? $setting->signer_role,
            'sign_location' => $data['sign_location'] ?? $setting->sign_location,
            'stamp_text' => $data['stamp_text'] ?? $setting->stamp_text,
        ];

        $fileMap = [
            'kop_image' => ['path_field' => 'kop_image_path', 'remove_field' => 'remove_kop_image', 'prefix' => 'kop'],
            'template_image' => ['path_field' => 'template_image_path', 'remove_field' => 'remove_template_image', 'prefix' => 'template'],
            'stamp_image' => ['path_field' => 'stamp_image_path', 'remove_field' => 'remove_stamp_image', 'prefix' => 'cap'],
            'signature_image' => ['path_field' => 'signature_image_path', 'remove_field' => 'remove_signature_image', 'prefix' => 'ttd'],
        ];

        $targetDir = public_path('documents');
        if (! File::isDirectory($targetDir)) {
            File::makeDirectory($targetDir, 0755, true);
        }

        foreach ($fileMap as $input => $meta) {
            $pathField = $meta['path_field'];
            $removeField = $meta['remove_field'];

            if ($request->boolean($removeField)) {
                $this->deleteFile($setting->{$pathField});
                $updates[$pathField] = null;
            }

            if ($request->hasFile($input)) {
                $this->deleteFile($setting->{$pathField});
                $file = $request->file($input);
                $fileName = $meta['prefix'].'_'.time().'_'.substr(md5(uniqid('', true)), 0, 6).'.'.$file->getClientOriginalExtension();
                $file->move($targetDir, $fileName);
                $updates[$pathField] = '/documents/'.$fileName;
            }
        }

        $setting->update($updates);

        return response()->json([
            'message' => 'Pengaturan desain surat & legalitas berhasil disimpan.',
            'settings' => $setting->fresh()->toApi(),
        ]);
    }

    private function deleteFile(?string $relativePath): void
    {
        if (! $relativePath) {
            return;
        }

        $fullPath = public_path(ltrim($relativePath, '/'));
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}
