<?php

namespace App\Http\Requests;

use App\Enums\CalendarEventStatus;
use App\Enums\CalendarEventType;
use App\Enums\CalendarVisibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CalendarEventRequest extends FormRequest
{
    public function rules(): array
    {
        $format = $this->boolean('all_day') ? 'Y-m-d' : 'Y-m-d\TH:i';

        return ['title' => ['required', 'string', 'max:200'], 'description' => ['nullable', 'string', 'max:16000'],
            'event_type' => ['required', Rule::enum(CalendarEventType::class)], 'status' => ['required', Rule::in(CalendarEventStatus::calendarValues())],
            'visibility' => ['required', Rule::enum(CalendarVisibility::class)], 'timezone' => ['required', 'timezone:all'],
            'all_day' => ['required', 'boolean'], 'is_busy' => ['required', 'boolean'],
            'starts_at' => ['required', 'date_format:'.$format, 'after_or_equal:2000-01-01', 'before:2100-01-01'], 'ends_at' => ['required', 'date_format:'.$format, 'after_or_equal:2000-01-01', 'before_or_equal:2100-01-01'],
            'project_id' => ['nullable', 'uuid'], 'task_id' => ['nullable', 'uuid'],
            'participants' => ['sometimes', 'array', 'max:20'], 'participants.*' => ['required', 'uuid', 'distinct'],
            'version' => [$this->route('event') ? 'required' : 'nullable', 'string', 'size:64'],
            'user_id' => ['prohibited'], 'workspace_id' => ['prohibited'], 'plan_id' => ['prohibited'], 'source' => ['prohibited'], 'proposed_by' => ['prohibited'], 'responded_at' => ['prohibited'],
            'integration_connection_id' => ['prohibited'], 'external_id' => ['prohibited']];
    }
}
