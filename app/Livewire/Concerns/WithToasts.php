<?php

namespace App\Livewire\Concerns;

/** Émission de toasts (TOAST_INSTRUCTION TI-01) : un seul canal, l'événement navigateur `toast`. */
trait WithToasts
{
    protected function toast(string $type, string $title, string $message = ''): void
    {
        $this->dispatch('toast', type: $type, title: $title, message: $message);
    }

    protected function success(string $title, string $message = ''): void
    {
        $this->toast('success', $title, $message);
    }

    protected function failure(string $title, string $message = ''): void
    {
        $this->toast('error', $title, $message);
    }
}
