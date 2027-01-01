<?php

namespace App\Services;

use Illuminate\Http\Request;

/** The website refused or could not be reached. Shows itself: a page when reading, a message above the form when saving. */
class SiteException extends \RuntimeException
{
    /** @param array<string, list<string>> $errors by field */
    public function __construct(string $message, public string $why = 'failed', public array $errors = [])
    {
        parent::__construct($message);
    }

    /** Nothing to log: the person sees it, and the message could quote an enquiry. */
    public function report(): bool
    {
        return true;
    }

    public function render(Request $request)
    {
        if ($request->isMethod('GET')) {
            return response()->view('website.down', ['message' => $this->getMessage(), 'missing' => $this->why === 'missing'], $this->why === 'missing' ? 404 : 502);
        }
        $back = back()->withInput()->with('bad', $this->getMessage());
        if ($this->why === 'changed') {
            $back->with('changed', true);
        }

        return $this->errors ? $back->withErrors($this->errors) : $back;
    }
}
