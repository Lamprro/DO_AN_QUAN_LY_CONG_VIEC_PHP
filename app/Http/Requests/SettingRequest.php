<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingRequest extends FormRequest
{
    public function rules(): array
    {
        return ['language' => ['required', Rule::in(['vi', 'en'])], 'theme' => ['required', Rule::in(['system', 'light', 'dark'])],
            'notifications' => ['required', 'array:in_app,email'], 'notifications.in_app' => ['required', 'boolean'],
            'notifications.email' => ['required', 'boolean'],
            'settings' => ['prohibited'], 'permissions' => ['prohibited'], 'token' => ['prohibited'], 'working_hours' => ['prohibited'], 'user_id' => ['prohibited']];
    }
}
