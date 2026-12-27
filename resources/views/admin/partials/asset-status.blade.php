@if(app()->isLocal())
    @if(!$adminAssetsReady)
        <div class="alert alert-warning" role="status">فایل‌های CSS و JS قالب Metronic در مسیر <code>{{ $adminAssetRoot }}</code> کامل نیستند. راهنمای <code>docs/admin-user.md</code> را بررسی کنید.</div>
    @elseif(!$adminRtl)
        <div class="alert alert-warning" role="status">نسخه RTL قالب موجود نیست؛ CSS معمولی بارگذاری شده است.</div>
    @endif
@endif
