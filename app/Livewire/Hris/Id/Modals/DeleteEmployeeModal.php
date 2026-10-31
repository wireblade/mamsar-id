<?php

namespace App\Livewire\Hris\Id\Modals;

use App\Models\Employee;
use App\Models\EmployeeImage;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;
use Livewire\Component;

class DeleteEmployeeModal extends Component
{
    public $openModal = false;

    public $deleteId = null;

    public $empId;

    public $fullname;

    #[On('open-delete-employee-modal')]
    public function openModal($id)
    {
        $this->openModal = true;

        $data = Employee::findOrFail($id);

        $this->deleteId = $id;

        $this->empId = $data->empinfo?->id_number;

        $this->fullname = $data->mname ? ucfirst($data->fname).' '.strtoupper(substr($data->mname, 0, 1)).'.'.' '.ucfirst($data->lname) : ucfirst($data->fname).' '.ucfirst($data->lname);
    }

    public function deleteEmployee()
    {

        abort_unless(auth()->id() === 1, 403);

        $employee = Employee::findOrFail($this->deleteId);

        $image = EmployeeImage::query()
            ->where('employee_id', $this->deleteId)->first();

        if ($image) {
            if ($image->picture_path) {
                Storage::disk('public')->delete($image->picture_path);
            }

            if ($image->signature_path) {
                Storage::disk('public')->delete($image->signature_path);
            }
        }

        $employeeStorage = 'employees/'.$employee->empinfo?->id_number;
        if (Storage::disk('public')->exists($employeeStorage)) {
            Storage::disk('public')->deleteDirectory($employeeStorage);
        }

        $employee->delete();

        $this->openModal = false;

        $this->dispatch('showAlert', type: 'success', message: 'Employee deleted successfully!');

        $this->dispatch('refreshTable');
    }

    public function render()
    {
        return view('livewire.hris.id.modals.delete-employee-modal');
    }
}
