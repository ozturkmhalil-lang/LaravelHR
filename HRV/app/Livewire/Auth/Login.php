<?php

namespace App\Livewire\Auth;

use App\Models\Employee;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Login extends Component
{
    public $identity_no = '';
    public $password = '';
    public $isSubmitting = false;

    protected function rules(): array
    {
        return [
            'identity_no' => 'required|string|size:11',
            'password'    => 'required|string',
        ];
    }

    protected $messages = [
        'identity_no.required' => 'TC Kimlik No zorunludur.',
        'identity_no.size'     => 'TC Kimlik No 11 haneli olmalıdır.',
        'password.required'    => 'Şifre zorunludur.',
    ];

    public function login()
    {
        // ── Çift tıklama koruması ──
        if ($this->isSubmitting) {
            return;
        }

        $this->isSubmitting = true;

        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->isSubmitting = false;
            throw $e;
        }

        $key = 'login:' . Str::lower($this->identity_no) . '|' . request()->ip();

        // ── Deneme limiti ──
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            $this->addError('identity_no', "Çok fazla deneme. {$seconds} saniye sonra tekrar deneyin.");
            $this->isSubmitting = false;
            return;
        }

        $employee = Employee::where('identity_no', $this->identity_no)->first();

        // ── Kayıt / şifre kontrolü ──
        if (!$employee || !$employee->password) {
            RateLimiter::hit($key);
            $this->addError('identity_no', 'TC Kimlik No veya şifre hatalı.');
            $this->isSubmitting = false;
            return;
        }

        // ── Aktiflik kontrolü ──
        if ($employee->getRawOriginal('is_active') !== 'active') {
            $this->addError('identity_no', 'Hesabınız aktif değil. İnsan Kaynakları ile iletişime geçin.');
            $this->isSubmitting = false;
            return;
        }

        // ── Giriş ──
        if (!Auth::attempt([
            'identity_no' => $this->identity_no,
            'password'    => $this->password,
        ])) {
            RateLimiter::hit($key);
            $this->addError('identity_no', 'TC Kimlik No veya şifre hatalı.');
            $this->isSubmitting = false;
            return;
        }

        RateLimiter::clear($key);

        $employee->update(['last_login_at' => now()]);

        session()->regenerate();

        return redirect()->intended(route('index'));
    }

    public function render()
    {
        return view('livewire.auth.login')->layout('layout.auth');
    }
}
