<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Presentation\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Studiobarg\Notification\Domain\Entities\NotificationTemplate;
use Studiobarg\Notification\Domain\Events\TemplateCreated;
use Studiobarg\Notification\Domain\Events\TemplateDeleted;
use Studiobarg\Notification\Domain\Events\TemplateUpdated;
use Studiobarg\Notification\Domain\Repositories\TemplateRepositoryInterface;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Presentation\Http\Requests\StoreTemplateRequest;
use Studiobarg\Notification\Presentation\Http\Requests\UpdateTemplateRequest;
use Throwable;

final class TemplateController extends Controller
{
    public function __construct(
        private readonly TemplateRepositoryInterface $templates,
    ) {}

    public function index(): View
    {
        return view('Notification::admin.templates.index', [
            'templates' => $this->templates->all(),
            'channels' => NotificationChannel::all(),
        ]);
    }

    public function create(): View
    {
        return view('Notification::admin.templates.create', [
            'channels' => NotificationChannel::all(),
        ]);
    }

    public function store(StoreTemplateRequest $request): RedirectResponse
    {
        try {
            $template = NotificationTemplate::create(
                id: (string) Str::uuid(),
                code: $request->validated('code'),
                channel: NotificationChannel::fromString($request->validated('channel')),
                bodyTemplate: $request->validated('body_template'),
                titleTemplate: $request->validated('title_template'),
                isActive: $request->boolean('is_active', true),
            );

            $this->templates->save($template);
            event(new TemplateCreated($template->getId(), $template->getCode()));
        } catch (Throwable $e) {
            return back()->withInput()->withErrors(['code' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.notifications.templates.index')
            ->with('success', 'قالب اعلان با موفقیت ایجاد شد.');
    }

    public function edit(string $id): View|RedirectResponse
    {
        $template = $this->templates->findById($id);

        if ($template === null) {
            return redirect()
                ->route('admin.notifications.templates.index')
                ->withErrors(['template' => 'قالب مورد نظر یافت نشد.']);
        }

        return view('Notification::admin.templates.edit', [
            'template' => $template,
            'channels' => NotificationChannel::all(),
        ]);
    }

    public function update(UpdateTemplateRequest $request, string $id): RedirectResponse
    {
        $template = $this->templates->findById($id);

        if ($template === null) {
            return redirect()
                ->route('admin.notifications.templates.index')
                ->withErrors(['template' => 'قالب مورد نظر یافت نشد.']);
        }

        try {
            $previousCode = $template->getCode();
            $template->rename($request->validated('code'));
            $template->changeChannel(NotificationChannel::fromString($request->validated('channel')));
            $template->updateContent(
                $request->validated('title_template'),
                $request->validated('body_template'),
            );
            $template->setActive($request->boolean('is_active'));
            $this->templates->save($template);
            event(new TemplateUpdated($template->getId(), $template->getCode(), $previousCode));
        } catch (Throwable $e) {
            return back()->withInput()->withErrors(['code' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.notifications.templates.index')
            ->with('success', 'قالب اعلان با موفقیت به‌روزرسانی شد.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $template = $this->templates->findById($id);

        if ($template === null) {
            return redirect()
                ->route('admin.notifications.templates.index')
                ->withErrors(['template' => 'قالب مورد نظر یافت نشد.']);
        }

        $code = $template->getCode();
        $this->templates->delete($id);
        event(new TemplateDeleted($id, $code));

        return redirect()
            ->route('admin.notifications.templates.index')
            ->with('success', 'قالب اعلان با موفقیت حذف شد.');
    }
}
