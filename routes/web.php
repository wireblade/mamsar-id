<?php

use App\Livewire\Attendance\AttendanceCutoffHistory;
use App\Livewire\Attendance\AttendanceDashboard;
use App\Livewire\Attendance\AttendanceProcessor;
use App\Livewire\Attendance\AttendanceRecordEditor;
use App\Livewire\Attendance\AttendanceReport;
use App\Livewire\Attendance\WeeklyAttendanceProcessor;
use App\Livewire\Attendance\WeeklyAttendanceReport;
use App\Livewire\Dashboard\Index as DashboardIndex;

// This is for the Employee management
use App\Livewire\Hris\Employee\Index as EmployeeIndex;
use App\Livewire\Hris\Employee\Create as EmployeeCreate;
use App\Livewire\Hris\Employee\Show as EmployeeShow;

// This is for the ID Management
use App\Livewire\Hris\Id\Create as IdCreate;
use App\Livewire\Hris\Id\Edit as IdEdit;
use App\Livewire\Hris\Id\Index as IdIndex;
use App\Livewire\Hris\Id\ShowId;

// This is for the Company management
use App\Livewire\Hris\Company\Show as CompanyShow;
use App\Livewire\Hris\Company\Index as CompanyIndex;

// This is for the Department management
use App\Livewire\Hris\Department\Index as DepartmentIndex;

// This is for the Position management
use App\Livewire\Hris\Position\Index as PositionIndex;

// This is for the Rover management
use App\Livewire\Rover\CreateTicket as RoverCreateTicket;
use App\Livewire\Rover\Index as RoverIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', 'login');

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('hris/dashboard', DashboardIndex::class)->name('dashboard.index');

    // This is for the employee management
    Route::get('hris/employee/', EmployeeIndex::class)->name('employee.index');
    Route::get('hris/employee/create', EmployeeCreate::class)->name('employee.create');
    Route::get('hris/employee/{id}', EmployeeShow::class)->name('employee.show');

    // This is for the company management
    Route::get('hris/company/', CompanyIndex::class)->name('company.index');
    Route::get('hris/company/{id}', CompanyShow::class)->name('company.show');

    // This is for the department management
    Route::get('hris/department/', DepartmentIndex::class)->name('department.index');

    // This is for the position management
    Route::get('hris/position/', PositionIndex::class)->name('position.index');

    // This is for the ID Management
    Route::get('hris/id', IdIndex::class)->name('id.index');
    Route::get('hris/id/add-employee', IdCreate::class)->name('id.create');
    Route::get('hris/id/{id}/edit', IdEdit::class)->name('id.edit');
    Route::get('hris/id/{id}/view', ShowId::class)->name('show.id');

    Route::get('/home', DashboardIndex::class)->name('home');
});

Route::middleware('admin.only')->group(function() {

    Route::get('attendance/regular', AttendanceProcessor::class)->name('attendance.processor');
    Route::get('attendance/regular/record-editor', AttendanceRecordEditor::class)->name('attendance.edit');
    Route::get('/attendance/weekly/', WeeklyAttendanceProcessor::class)->name('attendance.weekly.process');

});

Route::get('/attendance', AttendanceDashboard::class)->name('attendance.index');
Route::get('attendance/regular/report', AttendanceReport::class)->name('attendance.report');
Route::get('attendance/regular/cutoffs', AttendanceCutoffHistory::class)->name('attendance.cutoffs');
Route::get('/attendance/weekly/report', WeeklyAttendanceReport::class)->name('attendance.weekly.report');

Route::get('rover/', RoverIndex::class)->name('rover.index');
Route::get('rover/create-ticket/', RoverCreateTicket::class)->name('rover.create-ticket');

require __DIR__.'/settings.php';
