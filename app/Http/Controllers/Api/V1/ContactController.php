<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\ContactSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactController extends ApiController
{
    /**
     * POST /contact — submit a contact form
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'    => 'required|string|max:100',
            'email'   => 'required|email|max:255',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:5000',
        ]);

        $validated['user_id'] = $request->user()?->id;

        $submission = ContactSubmission::create($validated);

        return $this->success([
            'id' => $submission->id,
        ], 'Your message has been sent successfully. We\'ll get back to you soon!', 201);
    }
}
