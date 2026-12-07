<?php

declare(strict_types=1);

namespace TypiCMS\Modules\Core\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use TypiCMS\Modules\Core\Models\File;
use TypiCMS\Modules\Core\Services\FileUploader;

class FileFormRequest extends AbstractFormRequest
{
    /** @return array<string, list<string|In>> */
    public function rules(): array
    {
        $rules = [
            'folder_id' => ['nullable', 'integer'],
            'alt_attribute.*' => ['nullable', 'max:255'],
            'type' => ['nullable', 'string', 'max:1'],
            'title.*' => ['nullable', 'max:255'],
            'description.*' => ['nullable', 'max:255'],
            'name' => ['required', 'max:255'],
            'locale' => ['nullable', Rule::in(File::locales())],
            'focal_x' => ['nullable', 'integer', 'between:0,100'],
            'focal_y' => ['nullable', 'integer', 'between:0,100'],
            'file' => ['nullable', ...$this->fileRules()],
        ];

        if ($this->hasFile('name')) {
            $rules['name'] = $this->fileRules();
        }

        return $rules;
    }

    /**
     * `mimes` validates the sniffed content type, `extensions` validates the
     * client-supplied filename. Both are required: without `extensions` an
     * upload may pass content validation as a harmless type while keeping an
     * attacker-chosen extension that is served back as executable markup.
     *
     * @return list<string>
     */
    private function fileRules(): array
    {
        return [
            'mimes:jpeg,gif,png,bmp,tiff,pdf,eps,svg,json,rtf,txt,md,doc,xls,ppt,docx,xlsx,ppsx,pptx,sldx,dotx,xltx,potx,mp4,m4a,aac,aiff,mov,avi,mp3,wav,zip',
            'extensions:'.implode(',', FileUploader::SAFE_EXTENSIONS),
            'max:'.$this->maxFileUploadSize(),
        ];
    }

    private function maxFileUploadSize(): int
    {
        $size = config('typicms.max_file_upload_size');

        return is_numeric($size) ? (int) $size : 61440;
    }
}
