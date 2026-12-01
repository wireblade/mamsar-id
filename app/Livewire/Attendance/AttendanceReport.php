<?php

namespace App\Livewire\Attendance;

use App\Exports\AttendanceCutoffExport;
use App\Models\AttendanceCutoff;
use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class AttendanceReport extends Component
{
    use WithPagination;

    public $cutoffId;

    public string $search = '';

    public string $statusFilter = 'ALL';

    public string $exportType = 'all';

    public ?string $exportStartDate = null;

    public ?string $exportEndDate = null;

    public array $editedTimes = [];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function mount(): void
    {
        $cutoffId = request()->query('cutoff');

        if ($cutoffId) {
            $this->cutoffId = $cutoffId;

            return;
        }

        // Keep compatibility with the current temporary report flow.
        $token = session('attendance_report_token');

        if ($token) {
            $report = cache()->get('attendance_report:'.$token);

            if (is_array($report)) {
                return;
            }
        }

        $this->redirectRoute('attendance.index');
    }

    public function getCutoffProperty(): ?AttendanceCutoff
    {
        if (! $this->cutoffId) {
            return null;
        }

        // Load only the cutoff details, not all attendance records.
        return AttendanceCutoff::find($this->cutoffId);
    }

    public function getFilteredResultsProperty()
    {
        if (! $this->cutoffId) {
            return AttendanceRecord::query()
                ->whereRaw('1 = 0')
                ->paginate(200);
        }

        $search = trim($this->search);

        return AttendanceRecord::query()
            ->where('attendance_cutoff_id', $this->cutoffId)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->whereRaw(
                        'CAST(ac_no AS TEXT) ILIKE ?',
                        ['%'.$search.'%']
                    )->orWhere('employee_name', 'ILIKE', '%'.$search.'%');
                });
            })
            ->when($this->statusFilter !== 'ALL', function ($query) {
                $query->where('status', $this->statusFilter);
            })
            ->orderBy('employee_name')
            ->orderBy('attendance_date')
            ->paginate(200)
            ->through(fn ($record) => [
                'id' => $record->id,
                'ac_no' => $record->ac_no,
                'name' => $record->employee_name,
                'date' => $record->attendance_date->toDateString(),
                'is_half_day' => $record->is_half_day,
                'late_minutes_morning' => $record->late_minutes_morning,
                'late_minutes_afternoon' => $record->late_minutes_afternoon,
                'total_late_minutes' => $record->late_minutes,
                'total_minutes_worked' => $record->total_worked,
                'clock_in_1' => $record->clock_in_1
                    ? substr((string) $record->clock_in_1, 0, 5)
                    : null,
                'clock_out_1' => $record->clock_out_1
                    ? substr((string) $record->clock_out_1, 0, 5)
                    : null,
                'clock_in_2' => $record->clock_in_2
                    ? substr((string) $record->clock_in_2, 0, 5)
                    : null,
                'clock_out_2' => $record->clock_out_2
                    ? substr((string) $record->clock_out_2, 0, 5)
                    : null,
                'status' => $record->status,
            ]);
    }

    public function exportExcel()
    {
        $cutoff = $this->cutoff;

        if (! $cutoff) {
            $this->addError('export', 'Please select an attendance cutoff first.');

            return;
        }

        $this->validate([
            'exportType' => 'required|in:all,single,range',
        ]);

        $startDate = null;
        $endDate = null;

        $cutoffStart = $cutoff->start_date->toDateString();
        $cutoffEnd = $cutoff->end_date->toDateString();

        // Specific date export
        if ($this->exportType === 'single') {
            $this->validate([
                'exportStartDate' => [
                    'required',
                    'date_format:Y-m-d',
                    'after_or_equal:'.$cutoffStart,
                    'before_or_equal:'.$cutoffEnd,
                ],
            ]);

            $startDate = $this->exportStartDate;
            $endDate = $this->exportStartDate;
        }

        // Custom date range export
        if ($this->exportType === 'range') {
            $this->validate([
                'exportStartDate' => [
                    'required',
                    'date_format:Y-m-d',
                    'after_or_equal:'.$cutoffStart,
                    'before_or_equal:'.$cutoffEnd,
                ],
                'exportEndDate' => [
                    'required',
                    'date_format:Y-m-d',
                    'after_or_equal:exportStartDate',
                    'before_or_equal:'.$cutoffEnd,
                ],
            ]);

            $startDate = $this->exportStartDate;
            $endDate = $this->exportEndDate;
        }

        // Generate filename
        $filename = 'Attendance_'
            .$cutoff->company_code.'_'
            .str_replace(' ', '_', $cutoff->name);

        if ($this->exportType === 'single') {
            $filename .= '_'.$startDate;
        }

        if ($this->exportType === 'range') {
            $filename .= '_'.$startDate.'_to_'.$endDate;
        }

        $filename .= '.xlsx';

        return Excel::download(
            new AttendanceCutoffExport(
                $cutoff,
                $startDate,
                $endDate
            ),
            $filename
        );
    }

    public function editTimes(int $recordId): void
    {

        abort_unless(auth()->user()?->username === 'admin', 403);

        $record = AttendanceRecord::query()
            ->where('attendance_cutoff_id', $this->cutoffId)
            ->findOrFail($recordId);

        $this->editedTimes[$recordId] = [
            'clock_in_1' => $record->clock_in_1
                ? substr((string) $record->clock_in_1, 0, 5)
                : '',
            'clock_out_1' => $record->clock_out_1
                ? substr((string) $record->clock_out_1, 0, 5)
                : '',
            'clock_in_2' => $record->clock_in_2
                ? substr((string) $record->clock_in_2, 0, 5)
                : '',
            'clock_out_2' => $record->clock_out_2
                ? substr((string) $record->clock_out_2, 0, 5)
                : '',
        ];
    }

    public function cancelEdit(int $recordId): void
    {
        unset($this->editedTimes[$recordId]);

        $this->resetValidation('editedTimes.'.$recordId);
    }

    public function saveTimes(int $recordId): void
    {
        if (! $this->cutoffId) {
            $this->addError('save', 'Please select an attendance cutoff.');

            return;
        }

        $record = AttendanceRecord::query()
            ->where('attendance_cutoff_id', $this->cutoffId)
            ->findOrFail($recordId);

        if (! isset($this->editedTimes[$recordId])) {
            $this->addError('save', 'Please open the record for editing first.');

            return;
        }

        $this->resetValidation();

        $validator = Validator::make(
            $this->editedTimes[$recordId],
            [
                'clock_in_1' => ['nullable', 'date_format:H:i'],
                'clock_out_1' => ['nullable', 'date_format:H:i'],
                'clock_in_2' => ['nullable', 'date_format:H:i'],
                'clock_out_2' => ['nullable', 'date_format:H:i'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->addError('editedTimes.'.$recordId, $error);
            }

            return;
        }

        $times = $validator->validated();

        DB::transaction(function () use ($record, $times) {
            $date = Carbon::parse($record->attendance_date)->toDateString();

            $in1 = $this->parseEditedTime($times['clock_in_1'] ?? null, $date);
            $out1 = $this->parseEditedTime($times['clock_out_1'] ?? null, $date);
            $in2 = $this->parseEditedTime($times['clock_in_2'] ?? null, $date);
            $out2 = $this->parseEditedTime($times['clock_out_2'] ?? null, $date);

            $cutoff = AttendanceCutoff::findOrFail($this->cutoffId);

            $shift = $this->getShift(
                (string) $record->ac_no,
                $cutoff->company_code
            );

            /*
            |--------------------------------------------------------------------------
            | Determine which attendance sessions were worked
            |--------------------------------------------------------------------------
            */
            $hasAfternoonPunch = $in2 !== null || $out2 !== null;
            $isAfternoonOnly = false;

            if ($hasAfternoonPunch) {
                // Four-punch attendance: keep sessions separate.
                $morningIn = $in1;
                $morningOut = $out1;

                $afternoonIn = $in2;
                $afternoonOut = $out2;
            } else {
                // Two-punch attendance: detect afternoon-only work.
                $isAfternoonOnly = $in1 !== null
                    && $in1->format('H:i') >= $shift['morning_end'];

                if ($isAfternoonOnly) {
                    $morningIn = null;
                    $morningOut = null;

                    $afternoonIn = $in1;
                    $afternoonOut = $out1;
                } else {
                    $morningIn = $in1;
                    $morningOut = $out1;

                    $afternoonIn = $in1;
                    $afternoonOut = $out1;
                }
            }

            // Apply the morning grace-period rule for worked minutes.
            $morningInForWork = $morningIn;

            if ($morningIn) {
                $shiftStart = Carbon::parse(
                    $date.' '.$shift['morning_start']
                );

                $graceEnd = $shiftStart->copy()
                    ->addMinutes($shift['morning_grace']);

                if (
                    $morningIn->greaterThan($shiftStart) &&
                    $morningIn->lessThanOrEqualTo($graceEnd)
                ) {
                    $morningInForWork = $shiftStart;
                }
            }

            // Recalculate worked minutes.
            if (Carbon::parse($date)->isSunday()) {
                $morningWorked = null;
                $afternoonWorked = null;
                $totalWorked = null;
            } else {
                $morningWorked = $this->minutesWorked(
                    $morningInForWork,
                    $morningOut,
                    $shift['morning_start'],
                    $shift['morning_end']
                );

                $afternoonWorked = $this->minutesWorked(
                    $afternoonIn,
                    $afternoonOut,
                    $shift['afternoon_start'],
                    $shift['afternoon_end']
                );

                $totalWorked = $morningWorked + $afternoonWorked;
            }

            /*
|--------------------------------------------------------------------------
| Recalculate lateness
|--------------------------------------------------------------------------
*/

            // Sunday is an optional working day, so never count lateness.
            if (Carbon::parse($date)->isSunday()) {
                $morningLate = 0;
                $afternoonLate = 0;
            } elseif ($isAfternoonOnly) {
                // Afternoon-only attendance must not count as morning lateness.
                $morningLate = 0;

                $afternoonLate = $this->calculateLateMinutes(
                    $in1,
                    $shift['afternoon_start'],
                    $shift['afternoon_grace']
                );
            } else {
                $morningLate = $this->calculateLateMinutes(
                    $in1,
                    $shift['morning_start'],
                    $shift['morning_grace']
                );

                $afternoonLate = $hasAfternoonPunch
                    ? $this->calculateLateMinutes(
                        $in2,
                        $shift['afternoon_start'],
                        $shift['afternoon_grace']
                    )
                    : 0;
            }

            // Recalculate half-day and status.
            $hasAnyClock = $in1 !== null
                || $out1 !== null
                || $in2 !== null
                || $out2 !== null;

            $incomplete = ($in1 !== null && $out1 === null)
                || ($in1 === null && $out1 !== null)
                || ($in2 !== null && $out2 === null)
                || ($in2 === null && $out2 !== null);

            $sessionsWorked = (int) ($morningWorked > 0)
                + (int) ($afternoonWorked > 0);

            $isHalfDay = $sessionsWorked === 1;

            $isSunday = Carbon::parse($date)->isSunday();

            if ($isSunday && ! $hasAnyClock) {
                $status = 'REST DAY';
                $isHalfDay = false;
            } elseif (! $hasAnyClock) {
                $status = 'ABSENT';
                $isHalfDay = false;
            } elseif ($incomplete) {
                $status = 'INCOMPLETE';
            } elseif ($morningLate > 0 || $afternoonLate > 0) {
                $status = 'TARDY';
            } else {
                $status = 'PRESENT';
            }
            // Save the times and all recalculated values together.
            $record->update([
                'clock_in_1' => $in1?->format('H:i:s'),
                'clock_out_1' => $out1?->format('H:i:s'),
                'clock_in_2' => $in2?->format('H:i:s'),
                'clock_out_2' => $out2?->format('H:i:s'),

                'morning_worked' => $morningWorked,
                'afternoon_worked' => $afternoonWorked,
                'total_worked' => $totalWorked,

                'late_minutes_morning' => $morningLate,
                'late_minutes_afternoon' => $afternoonLate,
                'late_minutes' => $morningLate + $afternoonLate,

                'is_half_day' => $isHalfDay,
                'status' => $status,
            ]);
        });

        unset($this->editedTimes[$recordId]);

        session()->flash(
            'attendance_message',
            'Attendance times and calculations updated successfully.'
        );
    }

    private function parseEditedTime(
        mixed $value,
        string $date
    ): ?Carbon {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($date.' '.$value);
    }

    private function getShift(string $acNo, string $companyCode): array
    {
        $acNo = trim($acNo);

        // 4K Development Corporation schedule.
        if ($companyCode === '4KDC') {
            return [
                'morning_start' => '07:30',
                'morning_end' => '12:00',
                'afternoon_start' => '13:00',
                'afternoon_end' => '16:30',
                'morning_grace' => 5,
                'afternoon_grace' => 0,
            ];
        }

        // MCIC schedule exceptions.
        if (in_array($acNo, ['63', '50'], true)) {
            return [
                'morning_start' => '09:30',
                'morning_end' => '12:00',
                'afternoon_start' => '13:00',
                'afternoon_end' => '18:30',
                'morning_grace' => 5,
                'afternoon_grace' => 0,
            ];
        }

        if (in_array(
            $acNo,
            ['4', '17', '40', '42', '43', '58', '112', '87', '90', '115'],
            true
        )) {
            return [
                'morning_start' => '07:30',
                'morning_end' => '12:00',
                'afternoon_start' => '13:00',
                'afternoon_end' => '16:30',
                'morning_grace' => 5,
                'afternoon_grace' => 0,
            ];
        }

        // Default MCIC schedule.
        return [
            'morning_start' => '08:00',
            'morning_end' => '12:00',
            'afternoon_start' => '13:00',
            'afternoon_end' => '17:00',
            'morning_grace' => 5,
            'afternoon_grace' => 0,
        ];
    }

    private function minutesWorked(
        ?Carbon $clockIn,
        ?Carbon $clockOut,
        string $windowStart,
        string $windowEnd
    ): int {
        if (
            ! $clockIn ||
            ! $clockOut ||
            $clockOut->lessThanOrEqualTo($clockIn)
        ) {
            return 0;
        }

        $date = $clockIn->toDateString();

        $shiftStart = Carbon::parse($date.' '.$windowStart);
        $shiftEnd = Carbon::parse($date.' '.$windowEnd);

        $actualStart = $clockIn->greaterThan($shiftStart)
            ? $clockIn->copy()
            : $shiftStart->copy();

        $actualEnd = $clockOut->lessThan($shiftEnd)
            ? $clockOut->copy()
            : $shiftEnd->copy();

        if ($actualEnd->lessThanOrEqualTo($actualStart)) {
            return 0;
        }

        return (int) $actualStart->diffInMinutes($actualEnd);
    }

    private function calculateLateMinutes(
        ?Carbon $clockIn,
        string $shiftStart,
        int $grace
    ): int {
        if (! $clockIn) {
            return 0;
        }

        $shiftStartTime = Carbon::parse(
            $clockIn->toDateString().' '.$shiftStart
        );

        $graceEnd = $shiftStartTime->copy()->addMinutes($grace);

        if ($clockIn->lessThanOrEqualTo($graceEnd)) {
            return 0;
        }

        return max(
            0,
            (int) $shiftStartTime->diffInMinutes($clockIn)
        );
    }

    public function render()
    {
        $cutoff = $this->cutoff;

        return view(
            'livewire.attendance.attendance-report',
            [
                'filteredResults' => $this->filteredResults,
                'cutoff' => $cutoff,
                'startDate' => $cutoff?->start_date->toDateString() ?? '',
                'endDate' => $cutoff?->end_date->toDateString() ?? '',
            ]
        )->layout(
            'components.layouts.app',
            ['title' => 'Attendance Report']
        );
    }
}
