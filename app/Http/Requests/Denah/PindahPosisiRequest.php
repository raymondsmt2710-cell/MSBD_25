<?php

namespace App\Http\Requests\Denah;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PindahPosisiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $posisi = $this->route('posisi');
        $kelas = $posisi?->denah?->kelas;

        return $kelas !== null && Gate::allows('denah.kelola-kursi', $kelas);
    }


    public function rules(): array
    {
        return [
            'baris' => ['required', 'integer', 'min:1'],
            'kolom' => ['required', 'integer', 'min:1'],
            'sisi' => ['nullable', Rule::in(['kiri', 'kanan'])],
        ];
    }
}
