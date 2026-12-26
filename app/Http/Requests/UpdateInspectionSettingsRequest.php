<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInspectionSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'operatorName' => ['required', 'string', 'max:100'],
            'operatorRole' => ['required', 'string', 'max:100'],
            'notifyOnFail' => ['required', 'boolean'],
            'notifySound' => ['required', 'boolean'],
            'notifyStorageLow' => ['required', 'boolean'],
            'storageWarnThreshold' => ['required', 'integer', 'min:0', 'max:100'],
            'storageTotalGb' => ['required', 'numeric', 'min:1'],
            'storageUsedGb' => ['required', 'numeric', 'min:0'],
        ];
    }
}
