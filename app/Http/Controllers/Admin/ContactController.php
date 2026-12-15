<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesAdminPortfolio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateContactRequest;
use App\Services\LogService;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    use ResolvesAdminPortfolio;

    public function __construct(
        protected PortfolioService $portfolioService,
        protected LogService $logService,
    ) {}

    public function index(Request $request): Response
    {
        $portfolio = $this->resolvePortfolio($request, $this->portfolioService);
        $contact = $portfolio->contacts()->first();

        return Inertia::render('Admin/Contacts/Index', [
            'contact' => $contact,
        ]);
    }

    public function update(UpdateContactRequest $request): RedirectResponse
    {
        $this->resolvePortfolio($request, $this->portfolioService);

        $this->portfolioService->editContactsSection($request->user(), $request->validated());
        $this->logService->infoLog('Portfolio', 'Updated contact information');

        return redirect()->back()->with('success', 'Contact information updated successfully.');
    }
}
