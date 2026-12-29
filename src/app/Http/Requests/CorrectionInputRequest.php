<?php

namespace App\Http\Requests;

use App\Support\ShiftTimes;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** 勤怠の修正の入力。本人の申請と管理者の直接修正で同じものを使う */
class CorrectionInputRequest extends FormRequest
{
    private const INVALID_CLOCK = '出勤時間もしくは退勤時間が不適切な値です';

    private const INVALID_BREAK = '休憩時間が勤務時間外です';

    public function authorize(): bool
    {
        $attendance = $this->route('attendance');

        return $this->user()->can('requestCorrection', $attendance) || $this->user()->can('update', $attendance);
    }

    /** 追加用の空の休憩欄は入力がなかったものとして扱う */
    protected function prepareForValidation(): void
    {
        $breaks = collect(is_array($this->input('breaks')) ? $this->input('breaks') : [])
            ->filter(fn ($break) => ! is_array($break) || filled($break['start'] ?? null) || filled($break['end'] ?? null))
            ->values()
            ->all();

        $this->merge(['breaks' => $breaks, 'ends_next_day' => $this->boolean('ends_next_day')]);
    }

    public function rules(): array
    {
        $attendance = $this->route('attendance');

        return [
            // 日付を変えられるのは管理者だけ
            'work_date' => $this->user()->isAdmin()
                ? ['sometimes', 'required', 'date_format:Y-m-d', 'before_or_equal:today', Rule::unique('attendances')
                    ->where('user_id', $attendance->user_id)
                    ->ignore($attendance)]
                : ['prohibited'],
            'clock_in' => ['required', 'date_format:H:i'],
            'clock_out' => ['required', 'date_format:H:i'],
            'ends_next_day' => ['boolean'],
            'breaks' => ['array', 'max:20'],
            'breaks.*' => ['array:start,end'],
            'breaks.*.start' => ['required', 'date_format:H:i'],
            'breaks.*.end' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['work_date', 'clock_in', 'clock_out', 'breaks', 'breaks.*'])) {
                return;
            }

            $times = $this->shiftTimes();

            if (! $times->hasValidClock()) {
                $validator->errors()->add('clock_in', self::INVALID_CLOCK);

                return;
            }

            foreach (array_keys($times->breaks) as $index) {
                if (! $times->breakIsInsideShift($index)) {
                    $validator->errors()->add("breaks.$index.start", self::INVALID_BREAK);
                }
            }

            foreach ($times->overlappingBreakIndexes() as $index) {
                $validator->errors()->add("breaks.$index.start", 'ほかの休憩と時間が重なっています');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'work_date.unique' => 'この日付の勤怠はすでにあります',
            'work_date.before_or_equal' => '今日より後の日付にはできません',
            'work_date.*' => '日付が不適切な値です',
            'clock_in.*' => self::INVALID_CLOCK,
            'clock_out.*' => self::INVALID_CLOCK,
            'breaks.*.start.*' => '休憩の開始と終了を入力してください',
            'breaks.*.end.*' => '休憩の開始と終了を入力してください',
            'reason.required' => '備考を記入してください',
            'reason.max' => '備考は255文字以内で記入してください',
        ];
    }

    public function shiftTimes(): ShiftTimes
    {
        return ShiftTimes::fromInput(
            CarbonImmutable::parse($this->input('work_date') ?? $this->route('attendance')->work_date->toDateString()),
            $this->input('clock_in'),
            $this->input('clock_out'),
            $this->boolean('ends_next_day'),
            $this->input('breaks', []),
        );
    }
}
