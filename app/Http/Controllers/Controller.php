<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Validator;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * Validate a form posted by the site's AJAX forms.
     *
     * On failure this responds with HTTP 422 and the same {status, message}
     * shape the front end already reads, using the first error as the message.
     * Messages are passed in explicitly because the app has no validation
     * translation files.
     */
    protected function validateForm(Request $request, array $rules, array $messages = []): array
    {
        $validator = Validator::make($request->all(), $rules, $messages + [
            'required' => 'Please fill in all required fields.',
            'string' => 'Please fill in all required fields.',
            'max' => 'One of the fields is too long.',
            'email' => 'Please enter a valid email address.',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => 422,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422));
        }

        return $validator->validated();
    }
}
