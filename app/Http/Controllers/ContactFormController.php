<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactFormRequest;
use App\Jobs\SendContactFormEmail;
use App\Models\ContactForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;

class ContactFormController extends Controller
{
    public const string SUCCESS_MESSAGE = 'Thanks, your message has been received.';

    public function store(StoreContactFormRequest $request): RedirectResponse
    {
        $contactForm = ContactForm::create($request->safe()->only(['email', 'subject', 'message']));

        SendContactFormEmail::dispatch($contactForm->id);

        return Redirect::to(URL::route('resume.home').'#contact')
            ->with('contact_status', self::SUCCESS_MESSAGE);
    }
}
