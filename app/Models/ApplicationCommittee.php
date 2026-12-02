<?php

namespace App\Models;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class ApplicationCommittee extends Model
{
    use HasFactory, LogsActivity;

    public const JAWATAN_WAJIB_PERMOHONAN = ['Pengerusi', 'Setiausaha', 'Bendahari'];

    /**
     * Medan yang dibenarkan untuk penetapan pukal (Mass Assignment).
     */
    protected $fillable = [
        'application_id',
        'nama',
        'ic_no',
        'jawatan',
        'alamat',
        'no_tel',
        'email',
        'is_applicant',
    ];

    /**
     * Penukaran jenis data automatik (Casting).
     */
    protected $casts = [
        'is_applicant' => 'boolean',
    ];

    /**
     * Tetapan Automatik untuk Spatie Activitylog
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'nama',
                'ic_no',
                'jawatan',
                'no_tel',
                'email',
                'is_applicant',
            ]) // Medan AJK yang dipantau perubahan
            ->logOnlyDirty() // Rakam hanya apabila ada perubahan data sahaja
            ->useLogName('ajk_surau') // Kategori log khusus dalam pangkalan data
            ->setDescriptionForEvent(function(string $eventName) {
                return "Maklumat AJK '{$this->nama}' ({$this->jawatan}) telah {$eventName}";
            });
    }

    /**
     * Hubungan (Relationship): Ahli Jawatankuasa milik satu Permohonan.
     */
    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * Sahkan komposisi jawatan wajib (Pengerusi, Setiausaha, Bendahari) dan keunikan No. K/P.
     */
    public static function validateCommitteeComposition(Validator $validator, array $jawatanList, array $icList): void
    {
        $counts = [];
        foreach ($jawatanList as $jawatan) {
            $key = trim((string) $jawatan);
            if ($key !== '') {
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
        }

        foreach (self::JAWATAN_WAJIB_PERMOHONAN as $jawatan) {
            $count = $counts[$jawatan] ?? 0;
            if ($count === 0) {
                $validator->errors()->add(
                    'ajk_jawatan',
                    "Maklumat jawatan {$jawatan} wajib diisi kerana salinan kad pengenalan {$jawatan} diperlukan."
                );
            } elseif ($count > 1) {
                $validator->errors()->add(
                    'ajk_jawatan',
                    "Jawatan {$jawatan} hanya boleh diisi untuk seorang Ahli Jawatankuasa sahaja."
                );
            }
        }

        if (($counts['Timbalan Pengerusi'] ?? 0) > 1) {
            $validator->errors()->add(
                'ajk_jawatan',
                'Jawatan Timbalan Pengerusi hanya boleh diisi untuk seorang Ahli Jawatankuasa sahaja.'
            );
        }

        $seenIcs = [];
        foreach ($icList as $ic) {
            $normalized = preg_replace('/\D/', '', (string) $ic);
            if ($normalized === '') {
                continue;
            }
            if (isset($seenIcs[$normalized])) {
                $validator->errors()->add(
                    'ajk_ic',
                    'No. kad pengenalan bagi setiap Ahli Jawatankuasa tidak boleh bertindih.'
                );
                break;
            }
            $seenIcs[$normalized] = true;
        }
    }
}