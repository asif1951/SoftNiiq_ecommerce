<?php

namespace App\Http\Controllers;

use App\Models\SocialLink;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SocialLinkController extends Controller
{
    /**
     * Display a listing of the social links.
     */
    public function index()
    {
        // Get social links for the authenticated user
        $socialLinks = SocialLink::where('user_id', auth()->id())
            ->orderBy('platform')
            ->get()
            ->keyBy('platform');
        
        // If no links found, get all links (temporary - fix user_id later)
        if ($socialLinks->isEmpty()) {
            $socialLinks = SocialLink::orderBy('platform')
                ->get()
                ->keyBy('platform');
        }
        
        // Use 'SocialLinks' - NOT 'SocialLinks/Index'
        return Inertia::render('SocialLinks', [
            'socialLinks' => $socialLinks,
            'flash' => session('flash') ?? null
        ]);
    }

    /**
     * Store a newly created social link.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'platform' => 'required|string|max:50|in:facebook,twitter,instagram,youtube,linkedin,pinterest,tiktok,github,discord,whatsapp',
            'url' => 'required|url|max:255',
            'is_active' => 'boolean',
        ]);

        // Check if platform already exists for this user
        $exists = SocialLink::where('user_id', auth()->id())
            ->where('platform', $validated['platform'])
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'platform' => 'You have already added this platform.'
            ])->with('flash', [
                'error' => '❌ You have already added this platform.'
            ]);
        }

        $socialLink = SocialLink::create([
            'user_id' => auth()->id(),
            'platform' => $validated['platform'],
            'url' => $validated['url'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $platformName = ucfirst($validated['platform']);
        return redirect()->back()->with('flash', [
            'success' => "✅ {$platformName} link added successfully!"
        ]);
    }

    /**
     * Update the specified social link.
     */
    public function update(Request $request, SocialLink $socialLink)
    {
        // Check if user owns this link
        if ($socialLink->user_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'platform' => 'required|string|max:50|in:facebook,twitter,instagram,youtube,linkedin,pinterest,tiktok,github,discord,whatsapp',
            'url' => 'required|url|max:255',
            'is_active' => 'boolean',
        ]);

        // Check if platform already exists for this user (excluding current)
        $exists = SocialLink::where('user_id', auth()->id())
            ->where('platform', $validated['platform'])
            ->where('id', '!=', $socialLink->id)
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'platform' => 'You already have this platform added.'
            ])->with('flash', [
                'error' => '❌ You already have this platform added.'
            ]);
        }

        $socialLink->update([
            'platform' => $validated['platform'],
            'url' => $validated['url'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $platformName = ucfirst($validated['platform']);
        return redirect()->back()->with('flash', [
            'success' => "✅ {$platformName} link updated successfully!"
        ]);
    }

    /**
     * Remove the specified social link.
     */
    public function destroy(SocialLink $socialLink)
    {
        // Check if user owns this link
        if ($socialLink->user_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        $platformName = ucfirst($socialLink->platform);
        $socialLink->delete();

        return redirect()->back()->with('flash', [
            'success' => "🗑️ {$platformName} link deleted successfully!"
        ]);
    }

    /**
     * Toggle the active status of a social link.
     */
    public function toggle(SocialLink $socialLink)
    {
        // Check if user owns this link
        if ($socialLink->user_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        $status = $socialLink->is_active ? 'deactivated' : 'activated';
        $platformName = ucfirst($socialLink->platform);
        
        $socialLink->update([
            'is_active' => !$socialLink->is_active
        ]);

        return redirect()->back()->with('flash', [
            'success' => "🔄 {$platformName} {$status} successfully!"
        ]);
    }
}