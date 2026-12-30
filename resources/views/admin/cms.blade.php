@extends('layouts.admin')
@section('title','Website CMS')
@section('content')
<div class="pos-grid" style="height:auto;grid-template-columns:1fr 1fr">
<div>
  <div class="card"><h3>Site settings</h3>
    <form method="post" action="/admin/cms/settings">@csrf
      @foreach(['site.name'=>'Site name','site.phone'=>'Phone','site.address'=>'Address','site.whatsapp'=>'WhatsApp','site.instagram'=>'Instagram URL','site.map_embed'=>'Map embed HTML','ops.pickup_eta_min'=>'Pickup ETA (min)','charges.packaging_paise'=>'Packaging (paise)','tax.rate_bps'=>'Tax rate (bps, e.g. 500=5%)','tax.label'=>'Tax label'] as $k=>$l)
      <label class="lbl">{{ $l }}</label><input class="f" name="{{ str_replace('.','__',$k) }}" value="{{ is_array($settings[$k])?'':$settings[$k] }}">
      @endforeach
      <label style="display:flex;gap:8px;margin-top:10px"><input type="checkbox" name="ops__busy_mode" value="1" {{ $settings['ops.busy_mode']?'checked':'' }}> Busy mode</label>
      <label style="display:flex;gap:8px"><input type="checkbox" name="ops__force_closed" value="1" {{ $settings['ops.force_closed']?'checked':'' }}> Force closed</label>
      <label style="display:flex;gap:8px"><input type="checkbox" name="tax__enabled" value="1" {{ $settings['tax.enabled']?'checked':'' }}> Tax enabled</label>
      <label style="display:flex;gap:8px"><input type="checkbox" name="tax__inclusive" value="1" {{ $settings['tax.inclusive']?'checked':'' }}> Tax inclusive</label>
      <button class="btn btn-primary btn-sm" style="margin-top:14px">Save settings</button>
    </form>
  </div>
  <div class="card" style="margin-top:16px"><h3>Opening hours</h3>
    <form method="post" action="/admin/cms/hours">@csrf
    @foreach(range(0,6) as $d)
      @php $h=$hours->firstWhere('weekday',$d); @endphp
      <div style="display:flex;gap:8px;align-items:center;padding:6px 0;border-bottom:1px solid var(--line)">
        <b style="width:40px">{{ ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][$d] }}</b>
        <label style="font-size:.8rem"><input type="checkbox" name="hours[{{ $d }}][closed]" {{ $h?->is_closed?'checked':'' }}> Closed</label>
        <input class="f" type="time" name="hours[{{ $d }}][open]" value="{{ $h?->open_time }}" style="max-width:110px;padding:6px">
        <input class="f" type="time" name="hours[{{ $d }}][close]" value="{{ $h?->close_time }}" style="max-width:110px;padding:6px">
      </div>
    @endforeach
    <button class="btn btn-primary btn-sm" style="margin-top:12px">Save hours</button></form>
  </div>
  <div class="card" style="margin-top:16px"><h3>Media</h3>
    <form method="post" action="/admin/cms/media" enctype="multipart/form-data" style="display:flex;gap:8px;margin:10px 0">@csrf
      <input class="f" type="file" name="file" accept="image/*" required><input class="f" name="alt" placeholder="Alt text"><button class="btn btn-primary btn-sm">Upload</button>
    </form>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(80px,1fr));gap:8px">
      @foreach($media as $m)<img src="{{ asset('storage/'.$m->path) }}" alt="{{ $m->alt }}" style="border-radius:8px;aspect-ratio:1;object-fit:cover">@endforeach
    </div>
  </div>
</div>
<div>
  @foreach($pages as $p)
  <div class="card" style="margin-bottom:14px">
    <form method="post" action="/admin/cms/pages/{{ $p->id }}">@csrf
      <div style="display:flex;gap:8px;align-items:center"><b>/{{ $p->slug }}</b>
        <input class="f" name="title" value="{{ $p->title }}" style="max-width:180px;padding:6px">
        <select class="f" name="status" style="max-width:110px;padding:6px"><option value="published" {{ $p->status==='published'?'selected':'' }}>published</option><option value="draft" {{ $p->status==='draft'?'selected':'' }}>draft</option></select>
        <button class="add-btn">Save</button></div>
      <input class="f" name="meta_title" value="{{ $p->meta_title }}" placeholder="SEO title" style="margin-top:8px;padding:6px">
      <input class="f" name="meta_description" value="{{ $p->meta_description }}" placeholder="SEO description" style="margin-top:6px;padding:6px">
    </form>
    @foreach($p->sections as $s)
    <form method="post" action="/admin/cms/sections/{{ $s->id }}" style="border-top:1px solid var(--line);margin-top:10px;padding-top:8px">@csrf
      <div style="display:flex;gap:8px;align-items:center">
        <input class="f" name="title" value="{{ $s->title }}" style="max-width:160px;padding:6px">
        <small>{{ $s->key }} ({{ $s->type }})</small>
        <input class="f" name="sort_order" type="number" value="{{ $s->sort_order }}" style="max-width:70px;padding:6px">
        <label style="font-size:.8rem"><input type="checkbox" name="is_visible" value="1" {{ $s->is_visible?'checked':'' }}> visible</label>
        <button class="add-btn">Save</button></div>
      <textarea class="f" name="content[body]" style="margin-top:6px;padding:6px" rows="2">{{ $s->content['body'] ?? '' }}</textarea>
    </form>
    @endforeach
    <form method="post" action="/admin/cms/pages/{{ $p->id }}/sections" style="display:flex;gap:8px;margin-top:10px">@csrf
      <select class="f" name="type" style="max-width:120px;padding:6px"><option value="content">Content</option><option value="story">Story</option><option value="cta">CTA</option></select>
      <input class="f" name="title" placeholder="Section title" style="padding:6px">
      <button class="add-btn">+ Section</button>
    </form>
  </div>
  @endforeach
</div>
@endsection
