<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ChangePassword extends Component
{
    public $current_password = '';
    public $password = '';
    public $password_confirmation = '';

    protected function rules(): array
    {
        return [
            'current_password' => 'required|string',
            'password'         => [
                'required',
                'confirmed',
                'different:current_password',
                Password::min(10)->mixedCase()->numbers()->symbols(),
            ],
        ];
    }

    protected $messages = [
        'current_password.required' => 'Mevcut şifre zorunludur.',
        'password.required'         => 'Yeni şifre zorunludur.',
        'password.confirmed'        => 'Şifreler eşleşmiyor.',
        'password.different'        => 'Yeni şifre mevcut şifreden farklı olmalıdır.',
    ];

    public function changePassword()
    {
        $this->validate();

        $employee = auth()->user();

        if (!Hash::check($this->current_password, $employee->password)) {
            $this->addError('current_password', 'Mevcut şifre hatalı.');
            return;
        }

        $employee->update([
            'password' => $this->password,
        ]);

        $this->reset(['current_password', 'password', 'password_confirmation']);

        session()->flash('status', 'Şifreniz başarıyla değiştirildi.');
    }

    public function render()
    {
        return view('livewire.auth.change-password')->layout('layout.auth');
    }
}
