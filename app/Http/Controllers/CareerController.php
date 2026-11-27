<?php

namespace App\Http\Controllers;

use App\Career;
use App\Services\FileContent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CareerController extends Controller
{
    public function store(Request $request, FileContent $files)
    {
        $data = $this->validateForm($request, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'not_regex:/[\r\n]/'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-.\s]{6,30}$/'],
            'position' => ['required', Rule::in(Career::POSITIONS)],
            // "mimes" checks the detected content type, not the client-supplied extension.
            'resume' => ['required', 'file', 'mimes:'.implode(',', FileContent::ALLOWED_EXTENSIONS), 'max:5120'],
            'message' => ['required', 'string', 'max:5000'],
        ], [
            'email.not_regex' => 'Please enter a valid email address.',
            'phone.regex' => 'Please enter a valid phone number.',
            'position.in' => 'Please select a position from the list.',
            'resume.required' => 'Please attach your resume.',
            'resume.file' => 'The resume could not be uploaded. Please try again.',
            'resume.uploaded' => 'The resume could not be uploaded. Please try a smaller file.',
            'resume.mimes' => 'The resume must be a PDF, Word document or image (JPG, PNG).',
            'resume.max' => 'The resume must be 5 MB or smaller.',
        ]);

        try {
            $resume = $files->store($request->file('resume'), 'careers');

            $career = new Career();
            $career->name = $data['name'];
            $career->email = $data['email'];
            $career->phone = $data['phone'];
            $career->position = $data['position'];
            $career->resume = $resume;
            $career->message = $data['message'];
            $career->save();
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['status' => 500, 'message' => 'Resume not sent, please contact our support.'], 500);
        }

        return response()->json(['status' => 200, 'message' => 'Your resume has been submitted successfully.']);
    }
}
