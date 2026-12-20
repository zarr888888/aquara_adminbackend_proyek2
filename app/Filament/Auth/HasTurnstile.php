<?php

namespace App\Filament\Auth;

use App\Support\Turnstile;
use Closure;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Form;

trait HasTurnstile
{
    public function form(Form $form): Form
    {
        if (! Turnstile::enabled('admin')) {
            return $form;
        }

        return $form->schema([
            ...$form->getComponents(),
            ViewField::make('captcha_token')
                ->label('Verifikasi keamanan')
                ->view('filament.auth.turnstile')
                ->viewData(['captchaAction' => static::TURNSTILE_ACTION])
                ->dehydrated(false)
                ->required()
                ->validationMessages(['required' => 'Selesaikan verifikasi keamanan terlebih dahulu.'])
                ->rule(fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                    $result = app(Turnstile::class)->verify($value, static::TURNSTILE_ACTION, 'admin');
                    if ($result !== 'ok') {
                        $fail(Turnstile::message($result));
                    }
                }),
        ]);
    }

    private function resetTurnstile(): void
    {
        if (Turnstile::enabled('admin')) {
            unset($this->data['captcha_token']);
            $this->dispatch('samudera-reset-turnstile')->self();
        }
    }
}