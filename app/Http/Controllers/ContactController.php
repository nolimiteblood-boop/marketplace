<?php

namespace App\Http\Controllers;

use App\Mail\ContactSubmissionReceived;
use App\Models\ContactSubmission;
use App\Models\SiteContactSetting;
use App\Models\User;
use App\Notifications\SiteContactSubmitted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class ContactController extends Controller
{
    public function show(): View
    {
        $settings = SiteContactSetting::current();

        return view('contact.show', compact('settings'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'website' => ['prohibited'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);
        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'subject' => $validated['subject'],
            'message' => $validated['message'],
        ];
        $settings = SiteContactSetting::current();
        $submission = ContactSubmission::query()->create([
            ...$data,
            'recipient_email' => $settings->recipient_email,
            'mail_status' => $settings->recipient_email ? 'pending' : 'not_configured',
        ]);

        User::query()
            ->where('role', 'admin')
            ->get()
            ->each(fn (User $administrator) => $administrator->notify(
                new SiteContactSubmitted($submission)
            ));

        if ($submission->recipient_email) {
            try {
                Mail::to($submission->recipient_email)->send(
                    new ContactSubmissionReceived($submission)
                );
                $submission->update([
                    'mail_status' => 'sent',
                    'email_sent_at' => now(),
                ]);
            } catch (Throwable $exception) {
                $submission->update(['mail_status' => 'failed']);
                Log::warning('A site contact notification email could not be delivered.', [
                    'contact_submission_id' => $submission->id,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        $confirmation = $submission->mail_status === 'failed'
            ? 'Votre message est enregistré dans l’espace d’administration, mais le courriel de notification n’a pas pu être envoyé.'
            : 'Votre message a bien été transmis à l’administration.';

        return redirect()
            ->route('contact.show')
            ->with('success', $confirmation);
    }
}
