<?php

namespace App\Livewire\Concerns;

use Illuminate\Validation\ValidationException;

trait DispatchesValidationAlert
{
    /**
     * Validate Livewire inputs and dispatch a SweetAlert browser event on failure.
     */
    protected function validateWithAlert(array $rules, array $messages = [], array $attributes = []): array
    {
        try {
            return $this->validate($rules, $messages, $attributes);
        } catch (ValidationException $e) {
            $this->dispatchValidationAlert($e->validator->errors()->all());

            throw $e;
        }
    }

    /**
     * Add an error message to the bag and dispatch a SweetAlert browser event.
     */
    protected function addErrorWithAlert(string $field, string $message): void
    {
        $this->addError($field, $message);
        $this->dispatchValidationAlert([$message]);
    }

    /**
     * @param  array<int, string>  $messages
     */
    protected function dispatchValidationAlert(array $messages): void
    {
        $unique = array_values(array_unique(array_filter($messages)));

        if ($unique !== []) {
            $this->dispatch('validation-alert', messages: $unique);
        }
    }
}

