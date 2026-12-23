<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class DocumentSetting extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'document_settings';

    protected $fillable = [
        'key',
        'kop_title',
        'kop_subtitle',
        'kop_address',
        'signer_name',
        'signer_role',
        'sign_location',
        'stamp_text',
        'kop_image_path',
        'template_image_path',
        'stamp_image_path',
        'signature_image_path',
    ];

    public static function current(): self
    {
        return self::firstOrCreate(
            ['key' => 'default'],
            [
                'kop_title' => 'PANITIA PEMILIHAN DIGITAL WILAYAH BALI',
                'kop_subtitle' => 'KABUPATEN / DESA BALI',
                'kop_address' => 'Sekretariat Panitia Pemilihan Digital • Provinsi Bali',
                'signer_name' => 'Ketua Panitia Pemilihan',
                'signer_role' => 'Ketua Panitia Pemilihan',
                'sign_location' => 'Bali',
                'stamp_text' => 'PANITIA PILKADES',
            ]
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toApi(): array
    {
        return [
            'kop_title' => $this->kop_title ?? 'PANITIA PEMILIHAN DIGITAL WILAYAH BALI',
            'kop_subtitle' => $this->kop_subtitle ?? 'KABUPATEN / DESA BALI',
            'kop_address' => $this->kop_address ?? 'Sekretariat Panitia Pemilihan Digital • Provinsi Bali',
            'signer_name' => $this->signer_name ?? 'Ketua Panitia Pemilihan',
            'signer_role' => $this->signer_role ?? 'Ketua Panitia Pemilihan',
            'sign_location' => $this->sign_location ?? 'Bali',
            'stamp_text' => $this->stamp_text ?? 'PANITIA PILKADES',
            'kop_image_url' => $this->kop_image_path ? url($this->kop_image_path) : null,
            'template_image_url' => $this->template_image_path ? url($this->template_image_path) : null,
            'stamp_image_url' => $this->stamp_image_path ? url($this->stamp_image_path) : null,
            'signature_image_url' => $this->signature_image_path ? url($this->signature_image_path) : null,
        ];
    }
}
