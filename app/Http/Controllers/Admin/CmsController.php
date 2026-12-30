<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Media;
use App\Models\OpeningHour;
use App\Models\Setting;
use App\Models\SitePage;
use App\Models\SiteSection;
use Illuminate\Http\Request;

class CmsController extends Controller
{
    public function index()
    {
        return view('admin.cms', [
            'pages' => SitePage::with('sections')->orderBy('slug')->get(),
            'hours' => OpeningHour::orderBy('weekday')->get(),
            'settings' => collect(['site.name', 'site.phone', 'site.address', 'site.instagram', 'site.whatsapp', 'site.map_embed', 'ops.busy_mode', 'ops.force_closed', 'ops.pickup_eta_min', 'charges.packaging_paise', 'tax.enabled', 'tax.rate_bps', 'tax.inclusive', 'tax.label'])
                ->mapWithKeys(fn ($k) => [$k => Setting::get($k)]),
            'media' => Media::latest()->take(60)->get(),
        ]);
    }

    public function saveSettings(Request $r)
    {
        foreach ($r->except(['_token', '_method']) as $k => $v) {
            $key = str_replace('__', '.', $k);
            Setting::put($key, is_numeric($v) ? $v + 0 : $v);
        }
        foreach (['ops.busy_mode', 'ops.force_closed', 'tax.enabled', 'tax.inclusive'] as $b) {
            if (! $r->has(str_replace('.', '__', $b))) {
                Setting::put($b, false);
            }
        }
        AuditEvent::record('settings.updated');

        return back()->with('ok', 'Settings saved');
    }

    public function saveHours(Request $r)
    {
        foreach ($r->input('hours', []) as $weekday => $h) {
            OpeningHour::updateOrCreate(['weekday' => $weekday], [
                'is_closed' => ! empty($h['closed']), 'open_time' => $h['open'] ?: null, 'close_time' => $h['close'] ?: null,
            ]);
        }

        return back()->with('ok', 'Hours updated');
    }

    public function saveSection(Request $r, SiteSection $section)
    {
        $section->update($r->only('title', 'is_visible', 'sort_order') + ['content' => $r->input('content', [])]);

        return back()->with('ok', 'Section saved');
    }

    public function storeSection(Request $r, SitePage $page)
    {
        $r->validate(['type' => 'required|max:40', 'title' => 'nullable|max:120']);
        $page->sections()->create($r->only('type', 'title') + ['content' => $r->input('content', []), 'sort_order' => $page->sections()->max('sort_order') + 1]);

        return back()->with('ok', 'Section added');
    }

    public function uploadMedia(Request $r)
    {
        $r->validate(['file' => 'required|image|max:6144', 'alt' => 'nullable|max:160']);
        $path = $r->file('file')->store('media', 'public');
        Media::create(['path' => $path, 'alt' => $r->alt, 'created_by' => $r->user()->id]);

        return back()->with('ok', 'Uploaded');
    }

    public function savePage(Request $r, SitePage $page)
    {
        $page->update($r->only('title', 'meta_title', 'meta_description', 'status'));

        return back()->with('ok', 'Page saved');
    }
}
