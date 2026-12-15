<?php

declare(strict_types=1);
namespace App\Filament\Support;

use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

final class StudioFormErrors
{
    public static function translate(ValidationException $e): ValidationException
    {
        Notification::make()->title('Content was not saved')->body($e->validator->errors()->first())->danger()->send();
        $messages = [];
        foreach ($e->errors() as $key=>$errors) $messages['data.'.$key] = $errors;
        return ValidationException::withMessages($messages);
    }
}
