<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Profile;
use App\Services\Onboarding;
use App\Services\Share;
use Illuminate\Http\Request;

/** QR code, business card and e-mail signature for a page. */
class ShareController extends Controller
{
    public function __construct(private Share $share) {}

    public function mine(Request $request)
    {
        $mine = Employee::with('organization', 'profile')->where('user_id', $request->user()->id)->where('status', 'active')->get();
        $employee = $mine->firstWhere('organization_id', $this->org()->id) ?? $mine->first();
        abort_unless($employee?->profile && ! $employee->organization->suspended_at, 404);

        return $this->respond($request, $employee->profile, $employee);
    }

    public function employee(Request $request, Employee $employee)
    {
        abort_unless($this->org()->isCompany() && $employee->organization_id === $this->org()->id && $employee->status !== 'offboarded' && $employee->profile, 404);

        return $this->respond($request, $employee->profile, $employee);
    }

    public function profile(Request $request, Profile $profile)
    {
        return $this->respond($request, $profile, $profile->employee);
    }

    private function respond(Request $request, Profile $profile, ?Employee $employee)
    {
        $url = url($profile->path());
        // The parameter makes scans and signature clicks visible in the statistics.
        $qr = $url.'?utm_source=qr';
        $file = 'qr-'.$profile->slug;
        if ($request->query('download') === 'svg') {
            return response($this->share->svg($qr, 1200), 200, ['Content-Type' => 'image/svg+xml', 'Content-Disposition' => "attachment; filename=\"$file.svg\""]);
        }
        if ($request->query('download') === 'png') {
            return response($this->share->png($qr), 200, ['Content-Type' => 'image/png', 'Content-Disposition' => "attachment; filename=\"$file.png\""]);
        }

        $blocks = $profile->components()->get();
        $header = $blocks->firstWhere('type', 'header')?->config ?? [];
        $contact = $blocks->firstWhere('type', 'contact')?->config ?? [];
        $company = $employee?->organization;
        $settings = $company?->companySettings();

        return view($request->query('card') === 'print' ? 'share-card' : 'share', [
            'url' => $url,
            'signatureUrl' => $url.'?utm_source=signature',
            'qrSvg' => $this->share->svg($qr),
            'downloads' => $request->url(),
            'name' => ($header['display_name'] ?? '') ?: (($header['name'] ?? '') ?: $profile->title),
            'jobTitle' => $employee?->job_title ?? ($header['description'] ?? ''),
            'email' => $contact['email'] ?? '',
            'phone' => ($contact['phone'] ?? '') ?: ($employee?->phone ?? ''),
            'company' => $company,
            // The original file, because mail programs do not all understand the WebP thumbnails.
            'photo' => $profile->published_version_id && $profile->visibility !== 'private' && ! empty($header['avatar']) ? route('media.show', $header['avatar']) : null,
            'website' => $settings['website'] ?? '',
            'address' => $settings['address'] ?? '',
            'color' => preg_match('/^#[0-9a-f]{6}$/i', (string) ($settings['color'] ?? '')) ? $settings['color'] : '#111827',
            // Visitors and mail programs can only load the logo of a public company.
            'logo' => $company && $company->isLive() && $settings['logo'] !== '' ? route('media.show', $settings['logo']) : null,
        ]);
    }
}
