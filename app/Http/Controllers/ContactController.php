<?php

namespace App\Http\Controllers;

use App\Contact;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $data = $this->validateForm($request, [
            'name' => ['required', 'string', 'max:255'],
            // not_regex: Laravel 8's email rule accepts CR/LF, which is unpatched in 8.x.
            'email' => ['required', 'string', 'email', 'max:255', 'not_regex:/[\r\n]/'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ], [
            'email.not_regex' => 'Please enter a valid email address.',
        ]);

        try {
            $contact = new Contact();
            $contact->name = $data['name'];
            $contact->email = $data['email'];
            $contact->subject = $data['subject'];
            $contact->message = $data['message'];
            $contact->save();
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['status' => 500, 'message' => 'Message not sent, please contact our office.'], 500);
        }

        return response()->json(['status' => 200, 'message' => 'Your message has been sent successfully.']);
    }
}
