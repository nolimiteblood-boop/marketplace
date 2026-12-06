<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactSubmission;
use App\Models\SiteContactSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(): View
    {
        $settings = SiteContactSetting::current();
        $submissions = ContactSubmission::query()
            ->latest('created_at')
            ->limit(50)
            ->get();

        return view('admin.contact.index', compact('settings', 'submissions'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'instructions' => ['required', 'string', 'max:2000'],
            'recipient_email' => ['required', 'email', 'max:255'],
        ]);

        SiteContactSetting::current()->update($data);

        return back()->with('success', 'Le formulaire de contact du site a été mis à jour.');
    }
}
